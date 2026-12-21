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
 * URL rapi untuk filter: "/" , "/kategori/buku", "/kategori/buku?q=meja".
 * (Dulu: index.php?kategori=buku&q=meja.) Memakai path root-relatif supaya aman di halaman bersarang.
 */
function urlFilter(string $kategori, string $q): string
{
    $path = ($kategori !== 'semua') ? 'kategori/' . rawurlencode($kategori) : '';
    $href = function_exists('base_url') ? base_url($path) : '/' . $path;
    if ($path === '') {
        $href = rtrim($href, '/') . '/';
    }

    return $href . ($q !== '' ? '?' . http_build_query(['q' => $q]) : '');
}

function pesanKosong(string $kategori, string $q): string
{
    if ($kategori === 'favorit' && $q === '') {
        return 'Belum ada barang favorit. Klik ♡ pada barang untuk menyimpannya.';
    }

    return 'Barang tidak ditemukan. Coba kata kunci atau kategori lain.';
}
