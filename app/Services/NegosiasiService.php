<?php
namespace App\Services;

use App\Http\ValidationException;
use App\Models\ModelNotFoundException;
use App\Support\Waktu;
use PDO;

/**
 * NegosiasiService: mesin status negosiasi harga dua arah. SEMUA aturan ada di sini (server), bukan di tampilan.
 *
 *   pembeli  mulai(harga)  ──►  menunggu_penjual
 *   penjual  tawar(harga)  ──►  menunggu_pembeli      (tawaran balik, harus > tawaran pembeli dan <= harga awal)
 *   pembeli  tawar(harga)  ──►  menunggu_penjual      (harga baru, harus < tawaran balik)
 *   pihak yang GILIRAN merespons: terima ► disepakati | tolak ► ditolak
 *   siapa pun yang terlibat: hentikan ► berakhir       (selama masih berjalan)
 *   waktu habis ► kedaluwarsa (tawaran 48 jam, kesepakatan 24 jam untuk checkout) · barang terjual/dihapus ► berakhir
 *
 * Aturan inti:
 *  - Harga barang TIDAK berubah. Harga kesepakatan (harga_final) hanya terisi saat pihak yang giliran menerima
 *    tawaran terakhir lawan, dan nilainya selalu dihitung server dari tawaran terakhir (klien hanya boleh
 *    mengonfirmasi angka yang ia lihat; bila berbeda ditolak).
 *  - Tidak ada persetujuan sepihak: yang membuat tawaran terakhir tidak bisa menerimanya sendiri.
 *  - Setiap perubahan memakai UPDATE bersyarat (status lama harus sama) agar dua klik/aksi bersamaan tidak dobel.
 *  - Bukan peserta = 404. Harga untuk checkout hanya dari kesepakatan milik pembeli itu, untuk barang itu,
 *    belum dipakai, dan belum kedaluwarsa (lihat hargaUntukCheckout()).
 */
class NegosiasiService
{
    public const TTL_TAWARAN = 172800;    // 48 jam menunggu respons
    public const TTL_SEPAKAT = 86400;     // 24 jam untuk checkout setelah sepakat
    public const MAKS_TAWARAN = 10;       // batas jumlah tawaran/tawaran balik dalam satu negosiasi
    public const AKTIF = ['menunggu_penjual', 'menunggu_pembeli'];

    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Label status menurut sudut pandang pelihat (pembeli/penjual). */
    public static function label(string $status, string $pelihat): string
    {
        switch ($status) {
            case 'menunggu_penjual': return 'Menunggu Respons Penjual';
            case 'menunggu_pembeli': return $pelihat === 'pembeli' ? 'Tawaran Balik Diajukan' : 'Menunggu Respons Pembeli';
            case 'disepakati':       return 'Kesepakatan Tercapai';
            case 'ditolak':          return 'Ditolak';
            case 'berakhir':         return 'Negosiasi Berakhir';
            case 'kedaluwarsa':      return 'Kedaluwarsa';
        }
        return $status;
    }

    /* ===================== AKSI ===================== */

    /** Pembeli mengajukan penawaran pertama untuk barang berstatus "nego". */
    public function mulai(int $pembeli, int $barangId, $harga): array
    {
        $harga = $this->hargaValid($harga);

        $stmt = $this->pdo->prepare('SELECT id, nama, harga, status, stok, user_id FROM barang WHERE id = ?');
        $stmt->execute([$barangId]);
        $b = $stmt->fetch();

        if (!$b) {
            throw new ValidationException(['barang_id' => ['Barang tidak ditemukan.']]);
        }
        if ((int) $b['user_id'] <= 0) {
            throw new ValidationException(['barang_id' => ['Barang ini belum punya penjual terdaftar, tidak bisa dinegosiasikan.']]);
        }
        if ((int) $b['user_id'] === $pembeli) {
            throw new ValidationException(['barang_id' => ['Ini barangmu sendiri.']]);
        }
        if ($b['status'] === 'terjual' || (int) $b['stok'] < 1) {
            throw new ValidationException(['barang_id' => ['Barang ini sudah terjual.']]);
        }
        if ($b['status'] !== 'nego') {
            throw new ValidationException(['barang_id' => ['Barang ini tidak menerima nego.']]);
        }
        if ($harga >= (int) $b['harga']) {
            throw new ValidationException(['harga' => ['Penawaran harus lebih rendah dari harga awal Rp' . number_format((int) $b['harga'], 0, ',', '.') . '.']]);
        }

        // Satu pembeli hanya boleh punya satu negosiasi berjalan (atau kesepakatan yang belum dipakai) per barang.
        $ada = $this->pdo->prepare('SELECT * FROM negosiasi WHERE barang_id = ? AND pembeli_id = ? AND status IN (\'menunggu_penjual\', \'menunggu_pembeli\', \'disepakati\')');
        $ada->execute([$barangId, $pembeli]);
        foreach ($ada->fetchAll() as $lama) {
            $lama = $this->segarkan($lama);
            if ($this->berjalan($lama)) {
                throw new ValidationException(['negosiasi' => ['Kamu masih punya negosiasi yang berjalan untuk barang ini (#' . $lama['id'] . ').']]);
            }
        }

        $sekarang = Waktu::sekarang();
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare('INSERT INTO negosiasi (barang_id, pembeli_id, penjual_id, harga_awal, harga_terakhir, status, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$barangId, $pembeli, (int) $b['user_id'], (int) $b['harga'], $harga, 'menunggu_penjual', $this->setelah(self::TTL_TAWARAN), $sekarang, $sekarang]);
            $id = (int) $this->pdo->lastInsertId();
            $idRiwayat = $this->catat($id, $pembeli, 'pembeli', 'tawar', $harga);
            $this->pdo->prepare('UPDATE negosiasi SET dilihat_pembeli = ? WHERE id = ?')->execute([$idRiwayat, $id]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->ambil($pembeli, $id);
    }

    /** Pihak yang GILIRAN mengajukan harga: penjual = tawaran balik, pembeli = harga baru. */
    public function tawar(int $user, int $id, $harga): array
    {
        [$n, $peran] = $this->muatUntuk($user, $id);
        $this->wajibBerjalan($n);
        $this->wajibGiliran($n, $peran);
        $harga = $this->hargaValid($harga);

        $putaran = $this->pdo->prepare('SELECT COUNT(*) FROM negosiasi_riwayat WHERE negosiasi_id = ? AND aksi IN (\'tawar\', \'tawar_balik\')');
        $putaran->execute([$id]);
        if ((int) $putaran->fetchColumn() >= self::MAKS_TAWARAN) {
            throw new ValidationException(['harga' => ['Batas ' . self::MAKS_TAWARAN . ' tawaran tercapai. Terima, tolak, atau hentikan negosiasi.']]);
        }

        $terakhir = (int) $n['harga_terakhir'];
        if ($peran === 'penjual') {
            if ($harga <= $terakhir) {
                throw new ValidationException(['harga' => ['Tawaran balik harus lebih tinggi dari penawaran pembeli (Rp' . number_format($terakhir, 0, ',', '.') . ').']]);
            }
            if ($harga > (int) $n['harga_awal']) {
                throw new ValidationException(['harga' => ['Tawaran balik tidak boleh melebihi harga awal (Rp' . number_format((int) $n['harga_awal'], 0, ',', '.') . ').']]);
            }
            $baru = 'menunggu_pembeli';
            $aksi = 'tawar_balik';
        } else {
            if ($harga >= $terakhir) {
                throw new ValidationException(['harga' => ['Harga baru harus lebih rendah dari tawaran balik penjual (Rp' . number_format($terakhir, 0, ',', '.') . '). Atau terima tawaran itu.']]);
            }
            $baru = 'menunggu_penjual';
            $aksi = 'tawar';
        }

        $this->ubahStatus($n, $baru, ['harga_terakhir' => $harga, 'expires_at' => $this->setelah(self::TTL_TAWARAN)], $user, $peran, $aksi, $harga);
        return $this->ambil($user, $id);
    }

    /** Menerima tawaran TERAKHIR lawan. $hargaKonfirmasi = angka yang dilihat penerima (harus sama dengan tawaran terakhir). */
    public function terima(int $user, int $id, $hargaKonfirmasi = null): array
    {
        [$n, $peran] = $this->muatUntuk($user, $id);
        $this->wajibBerjalan($n);
        $this->wajibGiliran($n, $peran);

        if ($hargaKonfirmasi !== null && $hargaKonfirmasi !== '' && (int) $hargaKonfirmasi !== (int) $n['harga_terakhir']) {
            throw new ValidationException(['harga' => ['Tawaran sudah berubah menjadi Rp' . number_format((int) $n['harga_terakhir'], 0, ',', '.') . '. Periksa lagi sebelum menerima.']]);
        }

        $harga = (int) $n['harga_terakhir'];
        $this->ubahStatus($n, 'disepakati', ['harga_final' => $harga, 'berlaku_sampai' => $this->setelah(self::TTL_SEPAKAT)], $user, $peran, 'terima', $harga);
        return $this->ambil($user, $id);
    }

    public function tolak(int $user, int $id): array
    {
        [$n, $peran] = $this->muatUntuk($user, $id);
        $this->wajibBerjalan($n);
        $this->wajibGiliran($n, $peran);

        $this->ubahStatus($n, 'ditolak', [], $user, $peran, 'tolak', (int) $n['harga_terakhir']);
        return $this->ambil($user, $id);
    }

    /** Salah satu pihak menghentikan negosiasi (juga membatalkan kesepakatan yang belum dipakai checkout). */
    public function hentikan(int $user, int $id): array
    {
        [$n, $peran] = $this->muatUntuk($user, $id);
        if (!$this->berjalan($n)) {
            throw new ValidationException(['negosiasi' => ['Negosiasi ini sudah selesai (' . self::label($n['status'], $peran) . ').']]);
        }

        $this->ubahStatus($n, 'berakhir', [], $user, $peran, 'hentikan', null);
        return $this->ambil($user, $id);
    }

    /* ===================== BACA ===================== */

    /** Detail + riwayat. Membuka detail = menandai semua kejadian lawan sebagai sudah dilihat. */
    public function ambil(int $user, int $id): array
    {
        [$n, $peran] = $this->muatUntuk($user, $id);

        $r = $this->pdo->prepare('SELECT r.*, u.name FROM negosiasi_riwayat r LEFT JOIN users u ON u.id = r.pelaku_id WHERE r.negosiasi_id = ? ORDER BY r.id');
        $r->execute([$id]);
        $riwayat = $r->fetchAll();

        $terakhirId = $riwayat ? (int) end($riwayat)['id'] : 0;
        $kolom = $peran === 'pembeli' ? 'dilihat_pembeli' : 'dilihat_penjual';
        if ($terakhirId > (int) $n[$kolom]) {
            $this->pdo->prepare("UPDATE negosiasi SET $kolom = ? WHERE id = ?")->execute([$terakhirId, $id]);
        }

        return $this->bentuk($n, $peran, $riwayat, 0);
    }

    /** Daftar negosiasi milik user (pembeli maupun penjual), terbaru dulu. */
    public function daftar(int $user, ?int $barangId = null): array
    {
        $sql = 'SELECT * FROM negosiasi WHERE (pembeli_id = ? OR penjual_id = ?)';
        $param = [$user, $user];
        if ($barangId) {
            $sql .= ' AND barang_id = ?';
            $param[] = $barangId;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY updated_at DESC, id DESC LIMIT 100');
        $stmt->execute($param);

        $hasil = [];
        foreach ($stmt->fetchAll() as $n) {
            $n = $this->segarkan($n);
            $peran = (int) $n['pembeli_id'] === $user ? 'pembeli' : 'penjual';
            $r = $this->pdo->prepare('SELECT r.*, u.name FROM negosiasi_riwayat r LEFT JOIN users u ON u.id = r.pelaku_id WHERE r.negosiasi_id = ? ORDER BY r.id DESC LIMIT 1');
            $r->execute([(int) $n['id']]);
            $terakhir = $r->fetch();
            $hasil[] = $this->bentuk($n, $peran, $terakhir ? [$terakhir] : [], $this->hitungBelumDilihat($n, $peran, $user));
        }
        return $hasil;
    }

    /** Untuk lencana: berapa negosiasi punya kejadian baru, dan berapa yang menunggu respons user. */
    public function belumDibaca(int $user): array
    {
        $this->daftar($user);   // sekaligus menyapu yang kedaluwarsa

        $stmt = $this->pdo->prepare('SELECT * FROM negosiasi WHERE pembeli_id = ? OR penjual_id = ?');
        $stmt->execute([$user, $user]);

        $baru = 0;
        $menunggu = 0;
        foreach ($stmt->fetchAll() as $n) {
            $peran = (int) $n['pembeli_id'] === $user ? 'pembeli' : 'penjual';
            if ($this->hitungBelumDilihat($n, $peran, $user) > 0) {
                $baru++;
            }
            if ($n['status'] === ($peran === 'penjual' ? 'menunggu_penjual' : 'menunggu_pembeli')) {
                $menunggu++;
            }
        }
        return ['jumlah' => $baru, 'menunggu_saya' => $menunggu];
    }

    /* ===================== CHECKOUT ===================== */

    /**
     * Harga satuan yang SAH untuk checkout (tidak mengubah apa pun). Klien tidak pernah menentukan harga:
     * hanya id kesepakatan yang dikirim, harganya selalu dari server.
     */
    public function hargaUntukCheckout(int $pembeli, int $negosiasiId, int $barangId): int
    {
        $stmt = $this->pdo->prepare('SELECT * FROM negosiasi WHERE id = ?');
        $stmt->execute([$negosiasiId]);
        $n = $stmt->fetch();

        if (!$n || (int) $n['pembeli_id'] !== $pembeli || (int) $n['barang_id'] !== $barangId) {
            throw new ValidationException(['items' => ['Kesepakatan harga tidak ditemukan untuk barang ini.']]);
        }
        $n = $this->segarkan($n);
        if ($n['dipakai_pesanan_id'] !== null) {
            throw new ValidationException(['items' => ['Kesepakatan harga ini sudah dipakai untuk pesanan #' . $n['dipakai_pesanan_id'] . '.']]);
        }
        if ($n['status'] !== 'disepakati' || $n['harga_final'] === null) {
            throw new ValidationException(['items' => ['Harga negosiasi belum disepakati atau sudah tidak berlaku (' . self::label($n['status'], 'pembeli') . ').']]);
        }
        return (int) $n['harga_final'];
    }

    /** Tandai kesepakatan sudah dipakai oleh pesanan (hanya sekali). false bila sudah dipakai/tidak berlaku. */
    public function tandaiDipakai(int $negosiasiId, int $pesananId): bool
    {
        $stmt = $this->pdo->prepare("UPDATE negosiasi SET dipakai_pesanan_id = ?, updated_at = ? WHERE id = ? AND status = 'disepakati' AND dipakai_pesanan_id IS NULL");
        $stmt->execute([$pesananId, Waktu::sekarang(), $negosiasiId]);
        return $stmt->rowCount() === 1;
    }

    /** Pesanan dibatalkan -> kesepakatan boleh dipakai lagi selama masih dalam batas waktu. */
    public function lepasDariPesanan(int $pesananId): void
    {
        $this->pdo->prepare('UPDATE negosiasi SET dipakai_pesanan_id = NULL WHERE dipakai_pesanan_id = ?')->execute([$pesananId]);
    }

    /* ===================== INTERNAL ===================== */

    private function hargaValid($harga): int
    {
        if (!is_numeric($harga) || (int) $harga != $harga || $harga < 1 || $harga > 1000000000) {
            throw new ValidationException(['harga' => ['Harga harus bilangan bulat rupiah antara 1 dan 1.000.000.000.']]);
        }
        return (int) $harga;
    }

    private function setelah(int $detik): string
    {
        return gmdate('Y-m-d H:i:s', time() + $detik);
    }

    /** Masih berjalan = sedang saling menawar, atau sudah sepakat tetapi belum dipakai checkout. */
    private function berjalan(array $n): bool
    {
        return in_array($n['status'], self::AKTIF, true) || ($n['status'] === 'disepakati' && $n['dipakai_pesanan_id'] === null);
    }

    private function wajibBerjalan(array $n): void
    {
        if (!in_array($n['status'], self::AKTIF, true)) {
            throw new ValidationException(['negosiasi' => ['Negosiasi ini sudah selesai (' . self::label($n['status'], 'pembeli') . ') dan tidak bisa diubah.']]);
        }
    }

    /** Hanya pihak yang diminta merespons yang boleh menawar/menerima/menolak: tidak ada persetujuan sepihak. */
    private function wajibGiliran(array $n, string $peran): void
    {
        $giliran = $n['status'] === 'menunggu_penjual' ? 'penjual' : 'pembeli';
        if ($peran !== $giliran) {
            throw new ValidationException(['negosiasi' => ['Sekarang giliran ' . $giliran . ' untuk merespons. Kamu tidak bisa menyetujui tawaranmu sendiri.']]);
        }
    }

    /** Baris negosiasi + peran user di dalamnya; bukan peserta = 404. Sekaligus menerapkan kedaluwarsa. */
    private function muatUntuk(int $user, int $id): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM negosiasi WHERE id = ? AND (pembeli_id = ? OR penjual_id = ?)');
        $stmt->execute([$id, $user, $user]);
        $n = $stmt->fetch();
        if (!$n) {
            throw new ModelNotFoundException('Negosiasi tidak ditemukan.');
        }
        $n = $this->segarkan($n);
        return [$n, (int) $n['pembeli_id'] === $user ? 'pembeli' : 'penjual'];
    }

    /** Terapkan kedaluwarsa (waktu habis) dan barang tidak tersedia. Mengembalikan baris terbaru. */
    private function segarkan(array $n): array
    {
        if (!$this->berjalan($n)) {
            return $n;
        }

        $sekarang = Waktu::sekarang();
        $status = null;
        $aksi = null;
        $stmt = $this->pdo->prepare('SELECT status, stok FROM barang WHERE id = ?');
        $stmt->execute([(int) $n['barang_id']]);
        $b = $stmt->fetch();

        if (in_array($n['status'], self::AKTIF, true) && $n['expires_at'] <= $sekarang) {
            [$status, $aksi] = ['kedaluwarsa', 'kedaluwarsa'];
        } elseif ($n['status'] === 'disepakati' && $n['berlaku_sampai'] !== null && $n['berlaku_sampai'] <= $sekarang) {
            [$status, $aksi] = ['kedaluwarsa', 'kedaluwarsa'];
        } elseif (!$b || $b['status'] === 'terjual' || (int) $b['stok'] < 1) {
            [$status, $aksi] = ['berakhir', 'barang_habis'];
        }

        if ($status !== null) {
            $up = $this->pdo->prepare('UPDATE negosiasi SET status = ?, updated_at = ? WHERE id = ? AND status = ?');
            $up->execute([$status, $sekarang, (int) $n['id'], $n['status']]);
            if ($up->rowCount() === 1) {
                $this->catat((int) $n['id'], null, 'sistem', $aksi, null);
            }
            $n['status'] = $status;
        }
        return $n;
    }

    /** UPDATE bersyarat (status lama harus masih sama) + catat riwayat; satu transaksi. */
    private function ubahStatus(array $n, string $statusBaru, array $kolom, int $pelaku, string $peran, string $aksi, ?int $harga): void
    {
        $set = ['status = ?', 'updated_at = ?'];
        $param = [$statusBaru, Waktu::sekarang()];
        foreach ($kolom as $k => $v) {
            $set[] = "$k = ?";
            $param[] = $v;
        }
        $param[] = (int) $n['id'];
        $param[] = $n['status'];

        $this->pdo->beginTransaction();
        try {
            $up = $this->pdo->prepare('UPDATE negosiasi SET ' . implode(', ', $set) . ' WHERE id = ? AND status = ?');
            $up->execute($param);
            if ($up->rowCount() !== 1) {
                throw new ValidationException(['negosiasi' => ['Negosiasi baru saja berubah. Muat ulang lalu coba lagi.']]);
            }
            $idRiwayat = $this->catat((int) $n['id'], $pelaku, $peran, $aksi, $harga);
            $kolomLihat = $peran === 'pembeli' ? 'dilihat_pembeli' : 'dilihat_penjual';
            $this->pdo->prepare("UPDATE negosiasi SET $kolomLihat = ? WHERE id = ?")->execute([$idRiwayat, (int) $n['id']]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function catat(int $negosiasiId, ?int $pelaku, string $peran, string $aksi, ?int $harga): int
    {
        $this->pdo->prepare('INSERT INTO negosiasi_riwayat (negosiasi_id, pelaku_id, peran, aksi, harga, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$negosiasiId, $pelaku, $peran, $aksi, $harga, Waktu::sekarang()]);
        return (int) $this->pdo->lastInsertId();
    }

    private function hitungBelumDilihat(array $n, string $peran, int $user): int
    {
        $kolom = $peran === 'pembeli' ? 'dilihat_pembeli' : 'dilihat_penjual';
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM negosiasi_riwayat WHERE negosiasi_id = ? AND id > ? AND (pelaku_id IS NULL OR pelaku_id <> ?)');
        $stmt->execute([(int) $n['id'], (int) $n[$kolom], $user]);
        return (int) $stmt->fetchColumn();
    }

    /** Bentuk JSON. "bisa" dihitung server: tampilan hanya menampilkan tombol yang memang diizinkan. */
    private function bentuk(array $n, string $peran, array $riwayat, int $belumDilihat): array
    {
        $b = $this->pdo->prepare('SELECT id, nama, harga, status, foto FROM barang WHERE id = ?');
        $b->execute([(int) $n['barang_id']]);
        $barang = $b->fetch();
        $fotoUrl = null;
        if ($barang) {
            $fotoUrl = (new \App\Models\Barang(['foto' => $barang['foto']]))->toArray()['foto_url'];
        }

        $lawanId = $peran === 'pembeli' ? (int) $n['penjual_id'] : (int) $n['pembeli_id'];
        $u = $this->pdo->prepare('SELECT id, name FROM users WHERE id = ?');
        $u->execute([$lawanId]);
        $lawan = $u->fetch() ?: ['id' => $lawanId, 'name' => 'Pengguna'];

        $status = $n['status'];
        $aktif = in_array($status, self::AKTIF, true);
        $giliran = $aktif ? ($status === 'menunggu_penjual' ? 'penjual' : 'pembeli') : null;
        $giliranSaya = $giliran === $peran;
        $sepakatBelumDipakai = $status === 'disepakati' && $n['dipakai_pesanan_id'] === null;

        return [
            'id'             => (int) $n['id'],
            'status'         => $status,
            'label'          => self::label($status, $peran),
            'peran'          => $peran,
            'giliran'        => $giliran,
            'aktif'          => $aktif,
            'barang'         => $barang ? ['id' => (int) $barang['id'], 'nama' => $barang['nama'], 'harga' => (int) $barang['harga'], 'status' => $barang['status'], 'foto_url' => $fotoUrl] : null,
            'barang_id'      => (int) $n['barang_id'],
            'lawan'          => ['id' => (int) $lawan['id'], 'name' => $lawan['name']],
            'harga_awal'     => (int) $n['harga_awal'],
            'harga_terakhir' => (int) $n['harga_terakhir'],
            'harga_final'    => $n['harga_final'] !== null ? (int) $n['harga_final'] : null,
            'berlaku_sampai' => Waktu::iso($status === 'disepakati' ? $n['berlaku_sampai'] : $n['expires_at']),
            'dipakai'        => $n['dipakai_pesanan_id'] !== null,
            'belum_dibaca'   => $belumDilihat,
            'diperbarui'     => Waktu::iso($n['updated_at']),
            'bisa'           => [
                'tawar'    => $giliranSaya,
                'terima'   => $giliranSaya,
                'tolak'    => $giliranSaya,
                'hentikan' => $aktif || $sepakatBelumDipakai,
                'beli'     => $peran === 'pembeli' && $sepakatBelumDipakai,
                'ulang'    => $peran === 'pembeli' && !$aktif && !$sepakatBelumDipakai && $barang && $barang['status'] === 'nego',
            ],
            'riwayat'        => array_map(function (array $r): array {
                return [
                    'id'         => (int) $r['id'],
                    'pelaku'     => ['id' => $r['pelaku_id'] !== null ? (int) $r['pelaku_id'] : null, 'name' => $r['name'] ?? null, 'peran' => $r['peran']],
                    'aksi'       => $r['aksi'],
                    'harga'      => $r['harga'] !== null ? (int) $r['harga'] : null,
                    'created_at' => Waktu::iso($r['created_at']),
                ];
            }, $riwayat),
        ];
    }
}
