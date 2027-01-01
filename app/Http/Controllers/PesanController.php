<?php
namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Request;
use App\Http\ValidationException;
use App\Models\Barang;
use App\Support\Waktu;

/**
 * PesanController: direct message (DM) pembeli <-> penjual. Semua endpoint dilindungi JWT.
 * Satu percakapan = satu barang + satu pembeli. Hanya pembeli yang memulai percakapan; penjual membalas.
 *
 *   GET  /api/percakapan[?barang_id=]          daftar percakapan milik user (pembeli maupun penjual)
 *   POST /api/percakapan                        { barang_id, pesan }  mulai/lanjutkan percakapan (201)
 *   GET  /api/percakapan/{id}[?setelah=<id>]    isi percakapan; pesan lawan otomatis ditandai dibaca
 *   POST /api/percakapan/{id}/pesan             { pesan }  kirim pesan (201)
 *   GET  /api/pesan/belum-dibaca                jumlah pesan belum dibaca (untuk lencana)
 *
 * Bukan peserta percakapan = 404 (keberadaan percakapan tidak dibocorkan).
 */
class PesanController
{
    private const MAKS_PANJANG = 1000;
    private const MAKS_PER_MENIT = 20;

    public function index(Request $request)
    {
        $saya = $this->idSaya($request);
        $sql  = 'SELECT p.*, b.nama AS b_nama, b.harga AS b_harga, b.status AS b_status, b.foto AS b_foto, '
              . 'u.name AS lawan_nama, '
              . '(SELECT COUNT(*) FROM pesan x WHERE x.percakapan_id = p.id AND x.pengirim_id <> :saya1 AND x.dibaca_at IS NULL) AS belum_dibaca '
              . 'FROM percakapan p LEFT JOIN barang b ON b.id = p.barang_id '
              . 'LEFT JOIN users u ON u.id = (CASE WHEN p.pembeli_id = :saya2 THEN p.penjual_id ELSE p.pembeli_id END) '
              . 'WHERE (p.pembeli_id = :saya3 OR p.penjual_id = :saya4)';
        $param = [':saya1' => $saya, ':saya2' => $saya, ':saya3' => $saya, ':saya4' => $saya];

        $filter = (int) $request->input('barang_id', 0);
        if ($filter > 0) {
            $sql .= ' AND p.barang_id = :barang';
            $param[':barang'] = $filter;
        }

        $stmt = Connection::get()->prepare($sql . ' ORDER BY p.updated_at DESC, p.id DESC');
        $stmt->execute($param);

        $data = [];
        foreach ($stmt->fetchAll() as $r) {
            $terakhir = $this->pesanTerakhir((int) $r['id']);
            $data[] = [
                'id'            => (int) $r['id'],
                'barang'        => $this->ringkasBarang($r),
                'lawan'         => ['id' => (int) ($r['pembeli_id'] == $saya ? $r['penjual_id'] : $r['pembeli_id']), 'name' => (string) ($r['lawan_nama'] ?? 'Pengguna')],
                'peran'         => (int) $r['pembeli_id'] === $saya ? 'pembeli' : 'penjual',
                'pesan_terakhir' => $terakhir,
                'belum_dibaca'  => (int) $r['belum_dibaca'],
                'diperbarui'    => Waktu::iso($r['updated_at']),
            ];
        }

        return response()->json(['data' => $data]);
    }

    public function store(Request $request)
    {
        $saya = $this->idSaya($request);
        if (($request->auth()['role'] ?? '') !== 'pembeli') {
            return response()->json(['message' => 'Hanya akun pembeli yang bisa memulai percakapan.'], 403);
        }

        $isi    = $this->bersihkanPesan($request->pesan);
        $barang = Barang::find((int) $request->barang_id);

        if ($barang === null) {
            throw new ValidationException(['barang_id' => ['Barang tidak ditemukan.']]);
        }
        $penjual = (int) $barang->user_id;
        if ($penjual <= 0) {
            throw new ValidationException(['barang_id' => ['Penjual barang ini belum bisa dihubungi lewat pesan.']]);
        }
        if ($penjual === $saya) {
            throw new ValidationException(['barang_id' => ['Ini barangmu sendiri.']]);
        }

        $pdo = Connection::get();
        $ada = $pdo->prepare('SELECT id FROM percakapan WHERE barang_id = ? AND pembeli_id = ?');
        $ada->execute([(int) $barang->id, $saya]);
        $id = (int) $ada->fetchColumn();

        if ($id === 0) {
            if ($barang->status === 'terjual') {
                throw new ValidationException(['barang_id' => ['Barang ini sudah terjual.']]);
            }
            $sekarang = Waktu::sekarang();
            $pdo->prepare('INSERT INTO percakapan (barang_id, pembeli_id, penjual_id, created_at, updated_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([(int) $barang->id, $saya, $penjual, $sekarang, $sekarang]);
            $id = (int) $pdo->lastInsertId();
        }

        if ($tolak = $this->batasiKecepatan($saya)) {
            return $tolak;
        }
        $pesan = $this->simpanPesan($id, $saya, $isi);

        return response()->json(['data' => ['percakapan_id' => $id, 'pesan' => $pesan]], 201);
    }

    public function show(Request $request, $id)
    {
        $saya = $this->idSaya($request);
        $p    = $this->percakapanSaya((int) $id, $saya);
        $pdo  = Connection::get();

        // Pesan dari lawan bicara yang sedang dibuka ditandai sudah dibaca.
        $pdo->prepare('UPDATE pesan SET dibaca_at = ? WHERE percakapan_id = ? AND pengirim_id <> ? AND dibaca_at IS NULL')
            ->execute([Waktu::sekarang(), (int) $id, $saya]);

        $setelah = (int) $request->input('setelah', 0);
        $stmt = $pdo->prepare('SELECT * FROM pesan WHERE percakapan_id = ? AND id > ? ORDER BY id ASC LIMIT 500');
        $stmt->execute([(int) $id, $setelah]);

        $lawanId = (int) ($p['pembeli_id'] == $saya ? $p['penjual_id'] : $p['pembeli_id']);
        $lawan   = $pdo->prepare('SELECT id, name FROM users WHERE id = ?');
        $lawan->execute([$lawanId]);
        $l = $lawan->fetch() ?: ['id' => $lawanId, 'name' => 'Pengguna'];

        return response()->json(['data' => [
            'id'      => (int) $p['id'],
            'saya_id' => $saya,
            'peran'   => (int) $p['pembeli_id'] === $saya ? 'pembeli' : 'penjual',
            'barang'  => $this->ringkasBarang($p),
            'lawan'   => ['id' => (int) $l['id'], 'name' => (string) $l['name']],
            'pesan'   => array_map([$this, 'bentukPesan'], $stmt->fetchAll()),
        ]]);
    }

    public function kirim(Request $request, $id)
    {
        $saya = $this->idSaya($request);
        $this->percakapanSaya((int) $id, $saya);

        $isi = $this->bersihkanPesan($request->pesan);
        if ($tolak = $this->batasiKecepatan($saya)) {
            return $tolak;
        }

        return response()->json(['data' => $this->simpanPesan((int) $id, $saya, $isi)], 201);
    }

    public function belumDibaca(Request $request)
    {
        $saya = $this->idSaya($request);
        $stmt = Connection::get()->prepare(
            'SELECT COUNT(*) FROM pesan x JOIN percakapan p ON p.id = x.percakapan_id '
            . 'WHERE (p.pembeli_id = ? OR p.penjual_id = ?) AND x.pengirim_id <> ? AND x.dibaca_at IS NULL'
        );
        $stmt->execute([$saya, $saya, $saya]);

        return response()->json(['jumlah' => (int) $stmt->fetchColumn()]);
    }

    /* ------------------------------------------------------------------ */

    private function idSaya(Request $request): int
    {
        return (int) ($request->auth()['sub'] ?? 0);
    }

    /** Baris percakapan + data barang bila $saya peserta; selain itu 404. */
    private function percakapanSaya(int $id, int $saya): array
    {
        $stmt = Connection::get()->prepare(
            'SELECT p.*, b.nama AS b_nama, b.harga AS b_harga, b.status AS b_status, b.foto AS b_foto '
            . 'FROM percakapan p LEFT JOIN barang b ON b.id = p.barang_id '
            . 'WHERE p.id = ? AND (p.pembeli_id = ? OR p.penjual_id = ?)'
        );
        $stmt->execute([$id, $saya, $saya]);
        $baris = $stmt->fetch();

        if (!$baris) {
            throw new \App\Models\ModelNotFoundException('Percakapan tidak ditemukan.');
        }
        return $baris;
    }

    private function ringkasBarang(array $r): ?array
    {
        if ($r['b_nama'] === null) {
            return null;   // barang sudah dihapus penjual
        }
        $foto = (new Barang(['foto' => $r['b_foto']]))->toArray()['foto_url'];
        return [
            'id'       => (int) $r['barang_id'],
            'nama'     => (string) $r['b_nama'],
            'harga'    => (int) $r['b_harga'],
            'status'   => (string) $r['b_status'],
            'foto_url' => $foto,
        ];
    }

    private function pesanTerakhir(int $percakapanId): ?array
    {
        $stmt = Connection::get()->prepare('SELECT * FROM pesan WHERE percakapan_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$percakapanId]);
        $r = $stmt->fetch();
        return $r ? $this->bentukPesan($r) : null;
    }

    private function bentukPesan(array $r): array
    {
        return [
            'id'          => (int) $r['id'],
            'pengirim_id' => (int) $r['pengirim_id'],
            'isi'         => (string) $r['isi'],
            'created_at'  => Waktu::iso($r['created_at']),
            'dibaca'      => $r['dibaca_at'] !== null,
        ];
    }

    private function simpanPesan(int $percakapanId, int $pengirim, string $isi): array
    {
        $pdo      = Connection::get();
        $sekarang = Waktu::sekarang();
        $pdo->prepare('INSERT INTO pesan (percakapan_id, pengirim_id, isi, created_at) VALUES (?, ?, ?, ?)')
            ->execute([$percakapanId, $pengirim, $isi, $sekarang]);
        $idPesan = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE percakapan SET updated_at = ? WHERE id = ?')->execute([$sekarang, $percakapanId]);

        return [
            'id' => $idPesan, 'pengirim_id' => $pengirim, 'isi' => $isi,
            'created_at' => Waktu::iso($sekarang), 'dibaca' => false,
        ];
    }

    /** Trim, buang karakter kontrol, wajib 1..1000 karakter. Isi disimpan apa adanya; tampilan memakai textContent. */
    private function bersihkanPesan($mentah): string
    {
        $isi = is_string($mentah) ? trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $mentah)) : '';
        $panjang = function_exists('mb_strlen') ? mb_strlen($isi, 'UTF-8') : strlen($isi);

        if ($isi === '') {
            throw new ValidationException(['pesan' => ['Pesan tidak boleh kosong.']]);
        }
        if ($panjang > self::MAKS_PANJANG) {
            throw new ValidationException(['pesan' => ['Pesan maksimal ' . self::MAKS_PANJANG . ' karakter.']]);
        }
        return $isi;
    }

    /** 429 bila pengirim mengirim >= 20 pesan dalam 1 menit terakhir; null bila boleh lanjut. */
    private function batasiKecepatan(int $pengirim): ?\App\Http\Response
    {
        $stmt = Connection::get()->prepare('SELECT COUNT(*) FROM pesan WHERE pengirim_id = ? AND created_at >= ?');
        $stmt->execute([$pengirim, gmdate('Y-m-d H:i:s', time() - 60)]);

        if ((int) $stmt->fetchColumn() >= self::MAKS_PER_MENIT) {
            return response()->json(['message' => 'Terlalu cepat. Coba lagi sebentar lagi.'], 429);
        }
        return null;
    }
}
