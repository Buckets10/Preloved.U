<?php
namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Request;
use App\Http\ValidationException;
use App\Support\Waktu;

/**
 * UlasanController: rating pembeli -> penjual.
 *
 *   POST /api/pesanan/{id}/ulasan   (pembeli, JWT)  { bintang: 1..5, komentar? }  -> 201
 *        Hanya untuk pesanan milik pembeli yang berstatus "selesai", dan hanya satu ulasan per pesanan
 *        (rating berasal dari transaksi nyata, bukan dari siapa saja).
 *   GET  /api/penjual/{id}/ulasan   (publik)  rata-rata, sebaran bintang, dan ulasan terbaru
 */
class UlasanController
{
    public function store(Request $request, $id)
    {
        $saya = (int) $request->auth()['sub'];

        $stmt = Connection::get()->prepare('SELECT * FROM pesanan WHERE id = ? AND pembeli_id = ?');
        $stmt->execute([(int) $id, $saya]);
        $p = $stmt->fetch();
        if (!$p) {
            throw new \App\Models\ModelNotFoundException('Pesanan tidak ditemukan.');
        }
        if ($p['status'] !== 'selesai') {
            throw new ValidationException(['bintang' => ['Rating hanya bisa diberikan setelah pesanan selesai.']]);
        }

        $bintang = $request->bintang;
        if (!is_numeric($bintang) || (int) $bintang != $bintang || $bintang < 1 || $bintang > 5) {
            throw new ValidationException(['bintang' => ['Bintang harus bilangan bulat 1 sampai 5.']]);
        }
        $komentar = is_string($request->komentar) ? trim($request->komentar) : '';
        if ((function_exists('mb_strlen') ? mb_strlen($komentar, 'UTF-8') : strlen($komentar)) > 500) {
            throw new ValidationException(['komentar' => ['Komentar maksimal 500 karakter.']]);
        }

        $ada = Connection::get()->prepare('SELECT 1 FROM ulasan WHERE pesanan_id = ?');
        $ada->execute([(int) $id]);
        if ($ada->fetchColumn()) {
            throw new ValidationException(['bintang' => ['Pesanan ini sudah kamu ulas.']]);
        }

        $sekarang = Waktu::sekarang();
        Connection::get()->prepare('INSERT INTO ulasan (pesanan_id, pembeli_id, penjual_id, bintang, komentar, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([(int) $id, $saya, (int) $p['penjual_id'], (int) $bintang, $komentar, $sekarang]);

        return response()->json(['message' => 'Terima kasih atas ulasanmu.', 'data' => [
            'pesanan_id' => (int) $id, 'bintang' => (int) $bintang, 'komentar' => $komentar, 'created_at' => Waktu::iso($sekarang),
        ]], 201);
    }

    /** Publik: ringkasan rating satu penjual. */
    public function ringkasan($id)
    {
        $pdo = Connection::get();
        $u   = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'penjual'");
        $u->execute([(int) $id]);
        $penjual = $u->fetch();
        if (!$penjual) {
            throw new \App\Models\ModelNotFoundException('Penjual tidak ditemukan.');
        }

        return response()->json(['data' => self::ringkasanPenjual((int) $id, true) + ['penjual' => ['id' => (int) $penjual['id'], 'name' => $penjual['name']]]]);
    }

    /** Dipakai juga oleh halaman toko dan dasbor: rata-rata, jumlah, sebaran, dan (opsional) ulasan terbaru. */
    public static function ringkasanPenjual(int $penjualId, bool $denganUlasan = false): array
    {
        $pdo  = Connection::get();
        $stmt = $pdo->prepare('SELECT bintang, COUNT(*) AS n FROM ulasan WHERE penjual_id = ? GROUP BY bintang');
        $stmt->execute([$penjualId]);

        $sebaran = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
        foreach ($stmt->fetchAll() as $r) {
            $sebaran[(int) $r['bintang']] = (int) $r['n'];
        }
        $jumlah = array_sum($sebaran);
        $total  = 0;
        foreach ($sebaran as $b => $n) {
            $total += $b * $n;
        }

        $hasil = [
            'rata_rata' => $jumlah > 0 ? round($total / $jumlah, 2) : null,
            'jumlah'    => $jumlah,
            'sebaran'   => $sebaran,
        ];

        if ($denganUlasan) {
            $q = $pdo->prepare('SELECT l.bintang, l.komentar, l.created_at, u.name FROM ulasan l LEFT JOIN users u ON u.id = l.pembeli_id WHERE l.penjual_id = ? ORDER BY l.id DESC LIMIT 20');
            $q->execute([$penjualId]);
            $hasil['ulasan'] = array_map(function (array $r): array {
                return [
                    'bintang'    => (int) $r['bintang'],
                    'komentar'   => $r['komentar'],
                    'pembeli'    => self::samarkanNama((string) $r['name']),
                    'created_at' => Waktu::iso($r['created_at']),
                ];
            }, $q->fetchAll());
        }
        return $hasil;
    }

    /** "Budi Santoso" -> "Budi S." (nama pembeli tidak ditampilkan penuh di publik). */
    private static function samarkanNama(string $nama): string
    {
        $bagian = preg_split('/\s+/', trim($nama)) ?: [];
        $depan  = $bagian[0] ?? 'Pembeli';
        return count($bagian) > 1 ? $depan . ' ' . strtoupper(substr($bagian[count($bagian) - 1], 0, 1)) . '.' : $depan;
    }
}
