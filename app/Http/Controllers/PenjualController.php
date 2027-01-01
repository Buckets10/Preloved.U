<?php
namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Request;
use App\Http\ValidationException;
use App\Models\Barang;
use App\Services\DasborPenjual;
use App\Support\Waktu;

/**
 * PenjualController: area penjual (JWT + peran "penjual").
 *
 *   GET    /api/penjual/dasbor?periode=7|30|90|365|semua   metrik penjualan
 *   GET    /api/penjual/barang                             barang milikku + statistik per barang
 *   GET    /api/penjual/pengeluaran                        biaya yang kucatat
 *   POST   /api/penjual/pengeluaran                        { jenis, jumlah, catatan?, tanggal? }
 *   DELETE /api/penjual/pengeluaran/{id}
 * (Pesanan masuk: GET /api/penjual/pesanan di PesananController. Tambah/ubah/hapus barang: /api/barang.)
 */
class PenjualController
{
    public const JENIS = ['modal', 'promosi', 'ongkir', 'lainnya'];

    public function dasbor(Request $request)
    {
        $periode = is_string($request->periode) ? $request->periode : '30';
        $saya    = (int) $request->auth()['sub'];

        return response()->json(['data' => (new DasborPenjual(Connection::get(), $saya))->hitung($periode)]);
    }

    public function barang(Request $request)
    {
        $saya = (int) $request->auth()['sub'];
        $sql = "SELECT b.*, "
             . "(SELECT COUNT(*) FROM percakapan c WHERE c.barang_id = b.id) AS jumlah_percakapan, "
             . "(SELECT COALESCE(SUM(i.qty), 0) FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id WHERE i.barang_id = b.id AND p.status = 'selesai') AS terjual_qty, "
             . "(SELECT COALESCE(SUM(i.qty * i.harga), 0) FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id WHERE i.barang_id = b.id AND p.status = 'selesai') AS pendapatan, "
             . "(SELECT COUNT(*) FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id WHERE i.barang_id = b.id AND p.status IN ('menunggu', 'dikonfirmasi')) AS pesanan_aktif "
             . "FROM barang b WHERE b.user_id = ? ORDER BY b.id DESC";
        $stmt = Connection::get()->prepare($sql);
        $stmt->execute([$saya]);

        $data = [];
        foreach ($stmt->fetchAll() as $r) {
            $statistik = [
                'jumlah_percakapan' => (int) $r['jumlah_percakapan'],
                'terjual_qty'       => (int) $r['terjual_qty'],
                'pendapatan'        => (int) $r['pendapatan'],
                'pesanan_aktif'     => (int) $r['pesanan_aktif'],
            ];
            unset($r['jumlah_percakapan'], $r['terjual_qty'], $r['pendapatan'], $r['pesanan_aktif']);
            $data[] = (new Barang($r))->toArray() + ['statistik' => $statistik];
        }

        return response()->json(['data' => $data]);
    }

    public function pengeluaran(Request $request)
    {
        $saya = (int) $request->auth()['sub'];
        $stmt = Connection::get()->prepare('SELECT id, jenis, jumlah, catatan, tanggal FROM pengeluaran WHERE penjual_id = ? ORDER BY tanggal DESC, id DESC LIMIT 200');
        $stmt->execute([$saya]);

        return response()->json(['data' => array_map(function (array $r): array {
            return ['id' => (int) $r['id'], 'jenis' => $r['jenis'], 'jumlah' => (int) $r['jumlah'], 'catatan' => $r['catatan'], 'tanggal' => $r['tanggal']];
        }, $stmt->fetchAll())]);
    }

    public function catatPengeluaran(Request $request)
    {
        $saya  = (int) $request->auth()['sub'];
        $error = [];

        $jenis = is_string($request->jenis) ? strtolower(trim($request->jenis)) : '';
        if (!in_array($jenis, self::JENIS, true)) {
            $error['jenis'][] = 'Jenis harus salah satu dari: ' . implode(', ', self::JENIS) . '.';
        }

        $jumlah = $request->jumlah;
        if (!is_numeric($jumlah) || (int) $jumlah != $jumlah || $jumlah < 1 || $jumlah > 1000000000) {
            $error['jumlah'][] = 'Jumlah harus bilangan bulat rupiah antara 1 dan 1.000.000.000.';
        }

        $tanggal = is_string($request->tanggal) && $request->tanggal !== '' ? $request->tanggal : gmdate('Y-m-d');
        $d = \DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal) {
            $error['tanggal'][] = 'Tanggal harus berformat YYYY-MM-DD.';
        } elseif ($tanggal > gmdate('Y-m-d', time() + 86400)) {
            $error['tanggal'][] = 'Tanggal tidak boleh di masa depan.';
        }

        $catatan = is_string($request->catatan) ? trim($request->catatan) : '';
        if (strlen($catatan) > 200) {
            $error['catatan'][] = 'Catatan maksimal 200 karakter.';
        }

        if ($error) {
            throw new ValidationException($error);
        }

        $pdo = Connection::get();
        $pdo->prepare('INSERT INTO pengeluaran (penjual_id, jenis, jumlah, catatan, tanggal, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$saya, $jenis, (int) $jumlah, $catatan, $tanggal, Waktu::sekarang()]);

        return response()->json(['message' => 'Pengeluaran dicatat.', 'data' => [
            'id' => (int) $pdo->lastInsertId(), 'jenis' => $jenis, 'jumlah' => (int) $jumlah, 'catatan' => $catatan, 'tanggal' => $tanggal,
        ]], 201);
    }

    public function hapusPengeluaran(Request $request, $id)
    {
        $stmt = Connection::get()->prepare('DELETE FROM pengeluaran WHERE id = ? AND penjual_id = ?');
        $stmt->execute([(int) $id, (int) $request->auth()['sub']]);

        if ($stmt->rowCount() === 0) {
            throw new \App\Models\ModelNotFoundException('Pengeluaran tidak ditemukan.');
        }
        return response()->json(['message' => 'Pengeluaran dihapus.']);
    }
}
