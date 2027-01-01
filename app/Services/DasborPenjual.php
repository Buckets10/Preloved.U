<?php
namespace App\Services;

use App\Http\Controllers\UlasanController;
use App\Support\Waktu;
use PDO;

/**
 * DasborPenjual: menghitung metrik kinerja penjual dari data pesanan, percakapan, dan pengeluaran.
 * Semua angka dihitung ulang dari database setiap kali diminta (tidak ada angka karangan).
 *
 * Definisi (dalam periode yang dipilih, kecuali dinyatakan lain):
 *   Pendapatan            jumlah total pesanan berstatus "selesai" (menurut waktu selesai)
 *   Laba bersih           pendapatan - seluruh pengeluaran yang dicatat penjual (tanggal pengeluaran dalam periode)
 *   Ukuran transaksi rata-rata   pendapatan / jumlah pesanan selesai
 *   Tingkat konversi      prospek yang membeli / prospek. Prospek = pembeli unik yang memulai chat atau membuat pesanan
 *   CAC                   pengeluaran berjenis "promosi" / pelanggan baru (pembeli yang pesanan selesai pertamanya jatuh di periode ini)
 *   CLV                   pendapatan rata-rata per pelanggan sejak awal (riwayat nyata, bukan prediksi); butuh >= 1 pelanggan
 *   Churn                 pelanggan yang terakhir membeli > 90 hari lalu / seluruh pelanggan; butuh riwayat > 90 hari
 */
class DasborPenjual
{
    public const PERIODE = ['7' => 7, '30' => 30, '90' => 90, '365' => 365, 'semua' => 0];
    public const HARI_CHURN = 90;

    private $pdo;
    private $penjual;

    public function __construct(PDO $pdo, int $penjualId)
    {
        $this->pdo     = $pdo;
        $this->penjual = $penjualId;
    }

    public function hitung(string $periode): array
    {
        if (!isset(self::PERIODE[$periode])) {
            $periode = '30';
        }
        $hari = self::PERIODE[$periode];
        $dari = $hari > 0 ? Waktu::hariLalu($hari) : null;

        $selesai    = $this->pesananSelesai($dari, null);
        $pendapatan = array_sum(array_column($selesai, 'total'));
        $jumlah     = count($selesai);

        // --- pelanggan & prospek ---
        $pelangganPeriode = array_values(array_unique(array_column($selesai, 'pembeli_id')));
        $riwayat          = $this->riwayatPelanggan();
        $prospek          = $this->prospek($dari);
        $prospekBeli      = count(array_intersect($prospek, $pelangganPeriode));
        $konversi         = count($prospek) > 0 ? round($prospekBeli / count($prospek) * 100, 1) : null;

        $baru = 0;
        foreach ($riwayat as $r) {
            if ($dari === null || $r['pertama'] >= $dari) {
                $baru++;
            }
        }

        // --- pengeluaran & laba ---
        $perJenis = $this->pengeluaran($dari, null);
        $totalKeluar = array_sum($perJenis);
        $promosi     = (int) ($perJenis['promosi'] ?? 0);

        // --- CLV & churn (seluruh riwayat) ---
        $pelangganAll   = count($riwayat);
        $pendapatanAll  = array_sum(array_column($riwayat, 'total'));
        $pesananAll     = array_sum(array_column($riwayat, 'n'));
        $batasChurn     = Waktu::hariLalu(self::HARI_CHURN);
        $tidakAktif     = 0;
        $pertamaGlobal  = null;
        foreach ($riwayat as $r) {
            if ($r['terakhir'] < $batasChurn) {
                $tidakAktif++;
            }
            if ($pertamaGlobal === null || $r['pertama'] < $pertamaGlobal) {
                $pertamaGlobal = $r['pertama'];
            }
        }
        $cukupChurn = $pertamaGlobal !== null && $pertamaGlobal < $batasChurn;

        // --- pembanding dengan periode sebelumnya ---
        $banding = null;
        if ($hari > 0) {
            $dariLalu  = Waktu::hariLalu($hari * 2);
            $lalu      = $this->pesananSelesai($dariLalu, $dari);
            $pendLalu  = array_sum(array_column($lalu, 'total'));
            $banding   = [
                'pendapatan_lalu' => $pendLalu,
                'pendapatan_delta_persen' => $pendLalu > 0 ? round(($pendapatan - $pendLalu) / $pendLalu * 100, 1) : null,
                'pesanan_lalu'    => count($lalu),
            ];
        }

        $barang = $this->ringkasBarang();

        return [
            'periode' => $periode,
            'dari'    => Waktu::iso($dari),
            'sampai'  => Waktu::iso(Waktu::sekarang()),
            'metrik'  => [
                'pendapatan'      => (int) $pendapatan,
                'laba_bersih'     => (int) ($pendapatan - $totalKeluar),
                'total_pengeluaran' => (int) $totalKeluar,
                'pesanan_selesai' => $jumlah,
                'ukuran_transaksi_rata' => $jumlah > 0 ? (int) round($pendapatan / $jumlah) : null,
                'tingkat_konversi' => $konversi,
                'cac'             => $baru > 0 ? (int) round($promosi / $baru) : null,
                'clv'             => $pelangganAll > 0 ? (int) round($pendapatanAll / $pelangganAll) : null,
                'churn'           => ($pelangganAll > 0 && $cukupChurn) ? round($tidakAktif / $pelangganAll * 100, 1) : null,
            ],
            'rincian' => [
                'prospek'            => count($prospek),
                'prospek_membeli'    => $prospekBeli,
                'pelanggan_periode'  => count($pelangganPeriode),
                'pelanggan_baru'     => $baru,
                'pelanggan_total'    => $pelangganAll,
                'pelanggan_berulang' => count(array_filter($riwayat, function ($r) { return $r['n'] > 1; })),
                'pelanggan_tidak_aktif' => $tidakAktif,
                'frekuensi_beli'     => $pelangganAll > 0 ? round($pesananAll / $pelangganAll, 2) : null,
                'biaya_promosi'      => $promosi,
                'pengeluaran_per_jenis' => $perJenis,
                'riwayat_cukup_untuk_churn' => $cukupChurn,
                'hari_churn'         => self::HARI_CHURN,
            ],
            'perbandingan' => $banding,
            'perhatian' => [
                'pesanan_menunggu'   => $this->hitungSatu("SELECT COUNT(*) FROM pesanan WHERE penjual_id = ? AND status = 'menunggu'", [$this->penjual]),
                'negosiasi_menunggu' => $this->hitungSatu("SELECT COUNT(*) FROM negosiasi WHERE penjual_id = ? AND status = 'menunggu_penjual' AND expires_at > ?", [$this->penjual, Waktu::sekarang()]),
                'pesan_belum_dibaca' => $this->hitungSatu(
                    'SELECT COUNT(*) FROM pesan x JOIN percakapan p ON p.id = x.percakapan_id WHERE p.penjual_id = ? AND x.pengirim_id <> ? AND x.dibaca_at IS NULL',
                    [$this->penjual, $this->penjual]
                ),
            ],
            'barang'  => $barang,
            'rating'  => UlasanController::ringkasanPenjual($this->penjual),
            'seri'    => $this->seri($selesai, $periode, $dari),
            'terlaris' => $this->terlaris($dari),
        ];
    }

    /* ------------------------------------------------------------------ */

    private function hitungSatu(string $sql, array $param): int
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($param);
        return (int) $stmt->fetchColumn();
    }

    /** Pesanan selesai dengan waktu selesai di [$dari, $sampai). null = tanpa batas. */
    private function pesananSelesai(?string $dari, ?string $sampai): array
    {
        $sql   = "SELECT id, pembeli_id, total, selesai_at FROM pesanan WHERE penjual_id = ? AND status = 'selesai'";
        $param = [$this->penjual];
        if ($dari !== null)   { $sql .= ' AND selesai_at >= ?'; $param[] = $dari; }
        if ($sampai !== null) { $sql .= ' AND selesai_at < ?';  $param[] = $sampai; }

        $stmt = $this->pdo->prepare($sql . ' ORDER BY selesai_at');
        $stmt->execute($param);
        return $stmt->fetchAll();
    }

    /** Per pelanggan: jumlah pesanan, total belanja, pembelian pertama dan terakhir (seluruh riwayat). */
    private function riwayatPelanggan(): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT pembeli_id, COUNT(*) AS n, SUM(total) AS total, MIN(selesai_at) AS pertama, MAX(selesai_at) AS terakhir "
            . "FROM pesanan WHERE penjual_id = ? AND status = 'selesai' GROUP BY pembeli_id"
        );
        $stmt->execute([$this->penjual]);
        return array_map(function (array $r): array {
            return ['n' => (int) $r['n'], 'total' => (int) $r['total'], 'pertama' => (string) $r['pertama'], 'terakhir' => (string) $r['terakhir']];
        }, $stmt->fetchAll());
    }

    /** Pembeli unik yang memulai percakapan atau membuat pesanan pada periode. */
    private function prospek(?string $dari): array
    {
        $where = $dari !== null ? ' AND created_at >= ?' : '';
        $param = $dari !== null ? [$this->penjual, $dari] : [$this->penjual];

        $a = $this->pdo->prepare('SELECT DISTINCT pembeli_id FROM percakapan WHERE penjual_id = ?' . $where);
        $a->execute($param);
        $b = $this->pdo->prepare('SELECT DISTINCT pembeli_id FROM pesanan WHERE penjual_id = ?' . $where);
        $b->execute($param);

        return array_values(array_unique(array_merge($a->fetchAll(PDO::FETCH_COLUMN), $b->fetchAll(PDO::FETCH_COLUMN))));
    }

    /** jenis => total rupiah, untuk pengeluaran bertanggal di [$dari, $sampai). */
    private function pengeluaran(?string $dari, ?string $sampai): array
    {
        $sql   = 'SELECT jenis, SUM(jumlah) AS total FROM pengeluaran WHERE penjual_id = ?';
        $param = [$this->penjual];
        if ($dari !== null) { $sql .= ' AND tanggal >= ?'; $param[] = substr($dari, 0, 10); }
        if ($sampai !== null) { $sql .= ' AND tanggal < ?'; $param[] = substr($sampai, 0, 10); }

        $stmt = $this->pdo->prepare($sql . ' GROUP BY jenis');
        $stmt->execute($param);

        $hasil = ['modal' => 0, 'promosi' => 0, 'ongkir' => 0, 'lainnya' => 0];
        foreach ($stmt->fetchAll() as $r) {
            $hasil[$r['jenis']] = (int) $r['total'];
        }
        return $hasil;
    }

    private function ringkasBarang(): array
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) AS total, SUM(CASE WHEN status <> 'terjual' AND stok > 0 THEN 1 ELSE 0 END) AS aktif, SUM(CASE WHEN status = 'terjual' OR stok <= 0 THEN 1 ELSE 0 END) AS habis FROM barang WHERE user_id = ?");
        $stmt->execute([$this->penjual]);
        $r = $stmt->fetch();
        return ['total' => (int) $r['total'], 'aktif' => (int) $r['aktif'], 'habis' => (int) $r['habis']];
    }

    private function terlaris(?string $dari): array
    {
        $sql = "SELECT i.nama, SUM(i.qty) AS qty, SUM(i.qty * i.harga) AS pendapatan FROM pesanan_item i JOIN pesanan p ON p.id = i.pesanan_id "
             . "WHERE p.penjual_id = ? AND p.status = 'selesai'" . ($dari !== null ? ' AND p.selesai_at >= ?' : '')
             . ' GROUP BY i.barang_id, i.nama ORDER BY pendapatan DESC LIMIT 5';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($dari !== null ? [$this->penjual, $dari] : [$this->penjual]);

        return array_map(function (array $r): array {
            return ['nama' => $r['nama'], 'qty' => (int) $r['qty'], 'pendapatan' => (int) $r['pendapatan']];
        }, $stmt->fetchAll());
    }

    /** Pendapatan per hari (7/30 hari), per minggu (90 hari), atau per bulan (365 hari / semua). Titik kosong diisi 0. */
    private function seri(array $selesai, string $periode, ?string $dari): array
    {
        $mode = in_array($periode, ['7', '30'], true) ? 'hari' : ($periode === '90' ? 'minggu' : 'bulan');

        $kunciDari = function (string $waktu) use ($mode): string {
            $t = strtotime($waktu . ' UTC');
            if ($mode === 'hari')   { return gmdate('Y-m-d', $t); }
            if ($mode === 'minggu') { return gmdate('Y-m-d', strtotime('monday this week', $t)); }
            return gmdate('Y-m', $t);
        };

        $mulai = $dari !== null ? strtotime($dari . ' UTC') : (isset($selesai[0]) ? strtotime($selesai[0]['selesai_at'] . ' UTC') : time());
        if ($periode === 'semua' && ($time = time()) - $mulai > 730 * 86400) {
            $mulai = $time - 730 * 86400;   // batasi 24 bulan terakhir
        }

        $titik = [];
        $kursor = $mulai;
        $akhir  = time();
        $langkah = $mode === 'hari' ? 86400 : ($mode === 'minggu' ? 7 * 86400 : 0);
        for ($n = 0; $kursor <= $akhir && $n < 400; $n++) {
            $kunci = $kunciDari(gmdate('Y-m-d H:i:s', $kursor));
            $titik[$kunci] = ['kunci' => $kunci, 'nilai' => 0, 'pesanan' => 0];
            $kursor = $mode === 'bulan' ? strtotime('first day of next month 00:00:00 UTC', $kursor) : $kursor + $langkah;
        }
        $kunci = $kunciDari(gmdate('Y-m-d H:i:s', $akhir));
        $titik[$kunci] = $titik[$kunci] ?? ['kunci' => $kunci, 'nilai' => 0, 'pesanan' => 0];

        foreach ($selesai as $r) {
            $k = $kunciDari($r['selesai_at']);
            if (isset($titik[$k])) {
                $titik[$k]['nilai']  += (int) $r['total'];
                $titik[$k]['pesanan'] += 1;
            }
        }
        ksort($titik);

        return ['mode' => $mode, 'titik' => array_values($titik)];
    }
}
