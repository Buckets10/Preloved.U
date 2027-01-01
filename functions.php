<?php
/**
 * functions.php
 * Helper kecil untuk VIEW (tampilan). Tidak ada logika data di sini.
 */

function e(string $teks): string
{
    return htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}

function formatRupiah(float $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
<<<<<<< HEAD
 * URL rapi halaman daftar barang. Contoh:
 *   urlHalaman('semua')                               => /
 *   urlHalaman('buku', ['urut' => 'termurah'])        => /kategori/buku?urut=termurah
 *   urlHalaman('semua', ['q' => 'meja', 'kondisi' => ['Bagus']]) => /?q=meja&kondisi[]=Bagus
 * Parameter kosong atau bernilai bawaan (urut=relevan, hal=1) tidak ditulis.
 */
function urlHalaman(string $kategori, array $p = []): string
=======
 * URL rapi untuk filter: "/" , "/kategori/buku", "/kategori/buku?q=meja".
 * (Dulu: index.php?kategori=buku&q=meja.) Memakai path root-relatif supaya aman di halaman bersarang.
 */
function urlFilter(string $kategori, string $q): string
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
{
    $path = ($kategori !== 'semua') ? 'kategori/' . rawurlencode($kategori) : '';
    $href = function_exists('base_url') ? base_url($path) : '/' . $path;
    if ($path === '') {
        $href = rtrim($href, '/') . '/';
    }

<<<<<<< HEAD
    $qs = [];
    foreach (['q', 'min', 'max'] as $k) {
        if (isset($p[$k]) && $p[$k] !== '' && $p[$k] !== null) {
            $qs[] = $k . '=' . rawurlencode((string) $p[$k]);
        }
    }
    foreach ((array) ($p['kondisi'] ?? []) as $k) {
        $qs[] = 'kondisi[]=' . rawurlencode((string) $k);
    }
    foreach (['ada', 'nego'] as $k) {
        if (!empty($p[$k])) {
            $qs[] = $k . '=1';
        }
    }
    if (!empty($p['urut']) && $p['urut'] !== 'relevan') {
        $qs[] = 'urut=' . rawurlencode((string) $p['urut']);
    }
    if (!empty($p['hal']) && (int) $p['hal'] > 1) {
        $qs[] = 'hal=' . (int) $p['hal'];
    }

    return $href . ($qs ? '?' . implode('&', $qs) : '');
}

/** Kompatibel dengan versi lama: filter kategori + kata kunci. */
function urlFilter(string $kategori, string $q): string
{
    return urlHalaman($kategori, ['q' => $q]);
}

/** URL halaman detail: /barang/5-meja-belajar-lipat */
function urlProduk(Barang $b): string
{
    return url('barang/' . $b->getId() . '-' . $b->getSlug());
}

/** Rupiah ringkas untuk label: "Rp50.000". */
function rupiah(float $angka): string
{
    return 'Rp' . number_format($angka, 0, ',', '.');
}

/**
 * Data barang untuk JavaScript (pencarian cepat, keranjang, favorit): foto jadi URL valid,
 * ditambah url detail. Aman ditanam di <script type="application/json">.
 */
function dataBarangJs(array $barang): string
{
    $data = array_map(function (Barang $b): array {
        $a = $b->toArray();
        $a['foto'] = aset_url($a['foto']);
        $a['url']  = urlProduk($b);
        $a['penjual_nama'] = $b->getPenjualNama();
        return $a;
    }, $barang);

    return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
=======
    return $href . ($q !== '' ? '?' . http_build_query(['q' => $q]) : '');
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
}

function pesanKosong(string $kategori, string $q): string
{
    if ($kategori === 'favorit' && $q === '') {
<<<<<<< HEAD
        return 'Belum ada barang favorit. Klik ikon hati pada barang untuk menyimpannya.';
=======
        return 'Belum ada barang favorit. Klik ♡ pada barang untuk menyimpannya.';
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    }

    return 'Barang tidak ditemukan. Coba kata kunci atau kategori lain.';
}
<<<<<<< HEAD

/** Ikon SVG inline (gaya garis, ikut warna teks). Dekoratif: aria-hidden. */
function ikon(string $nama, int $ukuran = 20): string
{
    static $path = [
        'cart'    => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.4 11.2a2 2 0 0 0 2 1.6h8.2a2 2 0 0 0 2-1.5L21.5 7H6"/>',
        'heart'   => '<path d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.6 4.8 6.6 4.8c1.9 0 3.5 1 5.4 3.2 1.9-2.2 3.5-3.2 5.4-3.2 3 0 5 3 3.8 6.4-1.7 4.7-9.2 9.3-9.2 9.3z"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
        'menu'    => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'trash'   => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2l1-12M9 7V4h6v3"/>',
        'share'   => '<circle cx="6" cy="12" r="2.4"/><circle cx="17.5" cy="6" r="2.4"/><circle cx="17.5" cy="18" r="2.4"/><path d="m8.1 10.9 7.3-3.7M8.1 13.1l7.3 3.7"/>',
        'chat'    => '<path d="M21 12a8 8 0 0 1-11.7 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
        'check'   => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'shield'  => '<path d="M12 3 5 6v5.5c0 4.4 3 8 7 9.5 4-1.5 7-5.1 7-9.5V6l-7-3z"/><path d="m9 12 2.2 2.2L15 10"/>',
        'tag'     => '<path d="M3 12V4h8l10 10-8 8L3 12z"/><circle cx="7.5" cy="8.5" r="1.2"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4.2-6 8-6s7 2 8 6"/>',
        'message' => '<path d="M21 12a8 8 0 0 1-11.7 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 11.5h7M8.5 14.5h4"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/><path d="M9 8h6M9 12h6"/>',
        'star'    => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/>',
        'bag'     => '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
        'book'    => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>',
        'plug'    => '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0V8zM12 17v4"/>',
        'chair'   => '<path d="M7 11V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v6M5 11h14v4H5zM7 15v6M17 15v6"/>',
        'store'   => '<path d="M4 9.5 5.5 4h13L20 9.5M4 9.5V20h16V9.5M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0M10 20v-5h4v5"/>',
    ];

    return '<svg class="ikon" width="' . $ukuran . '" height="' . $ukuran . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . ($path[$nama] ?? '') . '</svg>';
}

/** Nomor WA disamarkan untuk tampilan publik: 6281234438020 -> +62 8123••••020 */
function maskaWa(string $wa): string
{
    $digit = preg_replace('/\D+/', '', $wa);
    if (strlen($digit) < 9) {
        return 'Nomor tidak tersedia';
    }
    return '+' . substr($digit, 0, 2) . ' ' . substr($digit, 2, 4) . '••••' . substr($digit, -3);
}

/** Ikon untuk kode kategori (buku, elektronik, perabot; lainnya = tas belanja). */
function ikonKategori(string $kode, int $ukuran = 20): string
{
    return ikon(['buku' => 'book', 'elektronik' => 'plug', 'perabot' => 'chair'][$kode] ?? 'bag', $ukuran);
}
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
