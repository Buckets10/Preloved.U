<?php
namespace App\Http\Controllers;

use App\Database\Connection;
use App\Http\Request;
use App\Http\ValidationException;
use App\Services\NegosiasiService;
use App\Support\Waktu;

/**
 * PesananController: pesanan pembeli ke penjual. Dilindungi JWT.
 *
 *   POST  /api/pesanan               (pembeli)  { items: [{ barang_id, qty }], catatan? }  -> 201, satu pesanan per penjual
 *   GET   /api/pesanan               (pembeli)  pesanan milikku
 *   GET   /api/penjual/pesanan       (penjual)  pesanan masuk [?status=menunggu]
 *   PATCH /api/pesanan/{id}/status   (pembeli/penjual) { status }
 *
 * Status: menunggu -> dikonfirmasi -> selesai   |   dibatalkan (dari menunggu/dikonfirmasi)
 *   penjual: dikonfirmasi (stok dikurangi/dipesan), selesai, dibatalkan      pembeli: dibatalkan
 * Saat dikonfirmasi stok barang berkurang; stok 0 -> status barang "terjual". Dibatalkan setelah dikonfirmasi
 * mengembalikan stok. Harga disalin ke pesanan_item (harga di pesanan tidak berubah walau barang diubah).
 */
class PesananController
{
    private const MAKS_ITEM = 20;

    private const ALUR = [
        'menunggu'    => ['penjual' => ['dikonfirmasi', 'dibatalkan'], 'pembeli' => ['dibatalkan']],
        'dikonfirmasi' => ['penjual' => ['selesai', 'dibatalkan'],     'pembeli' => ['dibatalkan']],
    ];

    public function store(Request $request)
    {
        $saya  = (int) $request->auth()['sub'];
        $items = $request->items;
        if (!is_array($items) || count($items) === 0) {
            throw new ValidationException(['items' => ['Pilih minimal satu barang.']]);
        }
        if (count($items) > self::MAKS_ITEM) {
            throw new ValidationException(['items' => ['Maksimal ' . self::MAKS_ITEM . ' barang per pesanan.']]);
        }

        $catatan = is_string($request->catatan) ? trim($request->catatan) : '';
        if (strlen($catatan) > 300) {
            throw new ValidationException(['catatan' => ['Catatan maksimal 300 karakter.']]);
        }

        // Gabungkan barang yang sama, lalu cek satu per satu terhadap data di database.
        // Item dengan negosiasi_id dibayar dengan HARGA KESEPAKATAN dari server (klien tidak pernah mengirim harga).
        $jumlah = [];
        $nego   = [];   // barang_id => negosiasi_id
        $layananNego = new NegosiasiService(Connection::get());
        foreach ($items as $it) {
            $idBarang = (int) (is_array($it) ? ($it['barang_id'] ?? 0) : 0);
            $qty      = (int) (is_array($it) ? ($it['qty'] ?? 1) : 1);
            if ($idBarang <= 0 || $qty < 1) {
                throw new ValidationException(['items' => ['Data barang atau jumlah tidak valid.']]);
            }
            $jumlah[$idBarang] = ($jumlah[$idBarang] ?? 0) + $qty;

            $idNego = (int) (is_array($it) ? ($it['negosiasi_id'] ?? 0) : 0);
            if ($idNego > 0) {
                if (isset($nego[$idBarang]) || $jumlah[$idBarang] !== 1) {
                    throw new ValidationException(['items' => ['Harga kesepakatan berlaku untuk 1 unit. Pisahkan pembelian dengan harga biasa.']]);
                }
                $nego[$idBarang] = $idNego;
            } elseif (isset($nego[$idBarang])) {
                throw new ValidationException(['items' => ['Satu barang hanya boleh satu harga dalam satu pesanan.']]);
            }
        }

        $pdo   = Connection::get();
        $grup  = [];   // penjual_id => [[barang, qty], ...]
        foreach ($jumlah as $idBarang => $qty) {
            $stmt = $pdo->prepare('SELECT id, nama, harga, status, stok, user_id FROM barang WHERE id = ?');
            $stmt->execute([$idBarang]);
            $b = $stmt->fetch();

            if (!$b) {
                throw new ValidationException(['items' => ['Barang #' . $idBarang . ' tidak ditemukan.']]);
            }
            if ((int) $b['user_id'] <= 0) {
                throw new ValidationException(['items' => ['"' . $b['nama'] . '" belum punya penjual terdaftar. Hubungi penjual lewat WhatsApp.']]);
            }
            if ((int) $b['user_id'] === $saya) {
                throw new ValidationException(['items' => ['"' . $b['nama'] . '" adalah barangmu sendiri.']]);
            }
            if ($b['status'] === 'terjual' || (int) $b['stok'] < 1) {
                throw new ValidationException(['items' => ['"' . $b['nama'] . '" sudah terjual.']]);
            }
            if ($qty > (int) $b['stok']) {
                throw new ValidationException(['items' => ['Stok "' . $b['nama'] . '" tinggal ' . (int) $b['stok'] . '.']]);
            }
            // Harga satuan: kesepakatan (divalidasi server) atau harga barang saat ini.
            $b['harga_bayar'] = isset($nego[$idBarang])
                ? $layananNego->hargaUntukCheckout($saya, $nego[$idBarang], $idBarang)
                : (int) $b['harga'];
            $grup[(int) $b['user_id']][] = [$b, $qty];
        }

        $dibuat = [];
        $pdo->beginTransaction();
        try {
            $sekarang = Waktu::sekarang();
            foreach ($grup as $penjual => $baris) {
                $total = 0;
                foreach ($baris as [$b, $qty]) {
                    $total += (int) $b['harga_bayar'] * $qty;
                }
                $pdo->prepare('INSERT INTO pesanan (pembeli_id, penjual_id, status, total, catatan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$saya, $penjual, 'menunggu', $total, $catatan, $sekarang, $sekarang]);
                $idPesanan = (int) $pdo->lastInsertId();

                foreach ($baris as [$b, $qty]) {
                    $pdo->prepare('INSERT INTO pesanan_item (pesanan_id, barang_id, nama, harga, qty) VALUES (?, ?, ?, ?, ?)')
                        ->execute([$idPesanan, (int) $b['id'], $b['nama'], (int) $b['harga_bayar'], $qty]);
                    if (isset($nego[(int) $b['id']]) && !$layananNego->tandaiDipakai($nego[(int) $b['id']], $idPesanan)) {
                        throw new ValidationException(['items' => ['Kesepakatan harga ini baru saja dipakai atau tidak berlaku lagi.']]);   // mencegah dipakai dua pesanan bersamaan
                    }
                }
                $dibuat[] = $idPesanan;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return response()->json(['message' => 'Pesanan dibuat.', 'data' => $this->muat('p.id IN (' . implode(',', array_map('intval', $dibuat)) . ')', [], $saya)], 201);
    }

    public function index(Request $request)
    {
        $saya = (int) $request->auth()['sub'];
        return response()->json(['data' => $this->muat('p.pembeli_id = ?', [$saya], $saya)]);
    }

    public function penjual(Request $request)
    {
        $saya   = (int) $request->auth()['sub'];
        $status = is_string($request->status) ? $request->status : '';
        $where  = 'p.penjual_id = ?';
        $param  = [$saya];
        if (in_array($status, ['menunggu', 'dikonfirmasi', 'selesai', 'dibatalkan'], true)) {
            $where .= ' AND p.status = ?';
            $param[] = $status;
        }
        return response()->json(['data' => $this->muat($where, $param, $saya)]);
    }

    public function ubahStatus(Request $request, $id)
    {
        $saya  = (int) $request->auth()['sub'];
        $peran = (string) ($request->auth()['role'] ?? '');
        $baru  = is_string($request->status) ? strtolower(trim($request->status)) : '';
        $pdo   = Connection::get();

        $stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = ? AND (pembeli_id = ? OR penjual_id = ?)');
        $stmt->execute([(int) $id, $saya, $saya]);
        $p = $stmt->fetch();
        if (!$p) {
            throw new \App\Models\ModelNotFoundException('Pesanan tidak ditemukan.');
        }

        // Peran dalam pesanan ini ditentukan dari kepemilikan, bukan hanya dari klaim token.
        $peranDiPesanan = (int) $p['penjual_id'] === $saya ? 'penjual' : 'pembeli';
        $boleh = self::ALUR[$p['status']][$peranDiPesanan] ?? [];
        if (!in_array($baru, $boleh, true)) {
            throw new ValidationException(['status' => [
                'Status tidak bisa diubah dari "' . $p['status'] . '" ke "' . $baru . '" oleh ' . $peranDiPesanan . '.',
            ]]);
        }

        $items = $pdo->prepare('SELECT barang_id, nama, qty FROM pesanan_item WHERE pesanan_id = ?');
        $items->execute([(int) $id]);
        $items = $items->fetchAll();

        $pdo->beginTransaction();
        try {
            if ($baru === 'dikonfirmasi') {
                foreach ($items as $it) {
                    $kurang = $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id = ? AND stok >= ?');
                    $kurang->execute([(int) $it['qty'], (int) $it['barang_id'], (int) $it['qty']]);
                    if ($kurang->rowCount() === 0) {
                        throw new ValidationException(['status' => ['Stok "' . $it['nama'] . '" tidak cukup lagi, pesanan tidak bisa dikonfirmasi.']]);
                    }
                    $pdo->prepare("UPDATE barang SET status = 'terjual' WHERE id = ? AND stok <= 0")->execute([(int) $it['barang_id']]);
                }
            }

            if ($baru === 'dibatalkan') {
                (new NegosiasiService($pdo))->lepasDariPesanan((int) $id);   // kesepakatan boleh dipakai lagi bila masih berlaku
            }

            if ($baru === 'dibatalkan' && $p['status'] === 'dikonfirmasi') {
                foreach ($items as $it) {   // kembalikan stok yang tadi dipesan
                    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id = ?')->execute([(int) $it['qty'], (int) $it['barang_id']]);
                    $pdo->prepare("UPDATE barang SET status = 'tersedia' WHERE id = ? AND status = 'terjual' AND stok > 0")->execute([(int) $it['barang_id']]);
                }
            }

            $sekarang = Waktu::sekarang();
            $pdo->prepare('UPDATE pesanan SET status = ?, updated_at = ?, selesai_at = ? WHERE id = ?')
                ->execute([$baru, $sekarang, $baru === 'selesai' ? $sekarang : $p['selesai_at'], (int) $id]);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $data = $this->muat('p.id = ?', [(int) $id], $saya);
        return response()->json(['message' => 'Status diperbarui.', 'data' => $data[0] ?? null]);
    }

    /* ------------------------------------------------------------------ */

    /** Pesanan + item + ulasan (satu query per bagian, bukan per baris pesanan). */
    private function muat(string $where, array $param, int $saya): array
    {
        $pdo  = Connection::get();
        $stmt = $pdo->prepare(
            'SELECT p.*, ub.name AS pembeli_nama, up.name AS penjual_nama '
            . 'FROM pesanan p LEFT JOIN users ub ON ub.id = p.pembeli_id LEFT JOIN users up ON up.id = p.penjual_id '
            . "WHERE $where ORDER BY p.id DESC LIMIT 200"
        );
        $stmt->execute($param);
        $baris = $stmt->fetchAll();
        if (!$baris) {
            return [];
        }

        $ids   = array_map('intval', array_column($baris, 'id'));
        $daftar = implode(',', $ids);

        $item = [];
        foreach ($pdo->query("SELECT pesanan_id, barang_id, nama, harga, qty FROM pesanan_item WHERE pesanan_id IN ($daftar) ORDER BY id")->fetchAll() as $r) {
            $item[(int) $r['pesanan_id']][] = ['barang_id' => (int) $r['barang_id'], 'nama' => $r['nama'], 'harga' => (int) $r['harga'], 'qty' => (int) $r['qty']];
        }
        $ulasan = [];
        foreach ($pdo->query("SELECT pesanan_id, bintang, komentar, created_at FROM ulasan WHERE pesanan_id IN ($daftar)")->fetchAll() as $r) {
            $ulasan[(int) $r['pesanan_id']] = ['bintang' => (int) $r['bintang'], 'komentar' => $r['komentar'], 'created_at' => Waktu::iso($r['created_at'])];
        }

        return array_map(function (array $r) use ($item, $ulasan, $saya): array {
            $id = (int) $r['id'];
            return [
                'id'         => $id,
                'status'     => $r['status'],
                'total'      => (int) $r['total'],
                'catatan'    => $r['catatan'],
                'created_at' => Waktu::iso($r['created_at']),
                'updated_at' => Waktu::iso($r['updated_at']),
                'selesai_at' => Waktu::iso($r['selesai_at']),
                'pembeli'    => ['id' => (int) $r['pembeli_id'], 'name' => (string) $r['pembeli_nama']],
                'penjual'    => ['id' => (int) $r['penjual_id'], 'name' => (string) $r['penjual_nama']],
                'items'      => $item[$id] ?? [],
                'ulasan'     => $ulasan[$id] ?? null,
                'bisa_diulas' => (int) $r['pembeli_id'] === $saya && $r['status'] === 'selesai' && !isset($ulasan[$id]),
            ];
        }, $baris);
    }
}
