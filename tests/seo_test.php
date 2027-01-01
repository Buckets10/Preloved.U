<?php
/**
 * Uji otomatis checklist SEO & frontend Week 14.
 *
 * Jalankan server dulu:
 *   php -S localhost:8000 router.php
 * Lalu:
 *   php tests/seo_test.php
 */
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$lulus = 0;
$gagal = 0;

function kirim(string $url): array
{
    $ctx = stream_context_create(['http' => [
        'method' => 'GET',
        'ignore_errors' => true,
        'timeout' => 10,
    ]]);
    $isi = @file_get_contents($url, false, $ctx);
    if ($isi === false) {
        fwrite(STDERR, "Tidak bisa terhubung ke {$url}. Jalankan: php -S localhost:8000 router.php\n");
        exit(2);
    }

    $status = 0;
    foreach ($http_response_header ?? [] as $baris) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $baris, $m)) {
            $status = (int) $m[1];
        }
    }

    return [$status, $isi];
}

function cek(string $nama, bool $kondisi, string $info = ''): void
{
    global $lulus, $gagal;
    $kondisi ? $lulus++ : $gagal++;
    echo ($kondisi ? '  [PASS] ' : '  [FAIL] ') . $nama
       . ($info !== '' ? " -> {$info}" : '') . "\n";
}

function ada(string $html, string $pola): bool
{
    return preg_match($pola, $html) === 1;
}

echo "== SEO & Frontend Week 14 ==\n";

[$status, $home] = kirim($base . '/');
cek('Beranda menjawab 200', $status === 200, "status {$status}");
cek('Title beranda tersedia', ada($home, '#<title>[^<]+</title>#i'));
cek('Meta description tersedia', ada($home, '#<meta\s+name="description"\s+content="[^"]+"#i'));
cek('Canonical beranda tersedia', ada($home, '#<link\s+rel="canonical"\s+href="' . preg_quote($base, '#') . '/"#i'));
cek('Open Graph tersedia', ada($home, '#<meta\s+property="og:title"\s+content="[^"]+"#i'));
cek('JSON-LD tersedia', ada($home, '#<script\s+type="application/ld\+json"#i'));
cek('Satu H1 pada beranda', substr_count(strtolower($home), '<h1') === 1);
cek('Semantic HTML utama tersedia', ada($home, '#<header[\s>]#i') && ada($home, '#<main[\s>]#i')
    && ada($home, '#<section[\s>]#i') && ada($home, '#<article[\s>]#i') && ada($home, '#<footer[\s>]#i'));
cek('Foto utama memakai WebP', ada($home, '#src="[^"]+\.webp"#i'));
cek('Foto utama punya width dan height', ada($home, '#<img[^>]+width="\d+"[^>]+height="\d+"#i'));
cek('Foto utama punya decoding async', ada($home, '#<img[^>]+decoding="async"#i'));
cek('Foto kandidat LCP punya fetchpriority', ada($home, '#<img[^>]+fetchpriority="high"#i'));

[$status, $kategori] = kirim($base . '/kategori/buku');
cek('Kategori buku menjawab 200', $status === 200, "status {$status}");
cek('Title kategori buku unik', ada($kategori, '#<title>Jual Buku Bekas Kuliah Murah — Preloved\.U</title>#i'));
cek('Canonical kategori buku tersedia', ada($kategori, '#<link\s+rel="canonical"\s+href="' . preg_quote($base, '#') . '/kategori/buku"#i'));
cek('H1 kategori buku tersedia', ada($kategori, '#<h1>Buku Bekas Kuliah</h1>#i'));

[$status, $cari] = kirim($base . '/?q=meja');
cek('Hasil pencarian menjawab 200', $status === 200, "status {$status}");
cek('Hasil pencarian memakai noindex', ada($cari, '#<meta\s+name="robots"\s+content="noindex,follow"#i'));
cek('Hasil pencarian canonical ke beranda', ada($cari, '#<link\s+rel="canonical"\s+href="' . preg_quote($base, '#') . '/"#i'));

[$status, $favorit] = kirim($base . '/kategori/favorit');
cek('Halaman favorit menjawab 200', $status === 200, "status {$status}");
cek('Halaman favorit memakai noindex', ada($favorit, '#<meta\s+name="robots"\s+content="noindex,follow"#i'));

[$status, $robots] = kirim($base . '/robots.txt');
cek('robots.txt menjawab 200', $status === 200, "status {$status}");
cek('robots.txt memuat sitemap', ada($robots, '#^Sitemap:\s+' . preg_quote($base, '#') . '/sitemap\.xml#m'));
cek('robots.txt memblokir API', ada($robots, '#^Disallow:\s+/api/#m'));

[$status, $sitemap] = kirim($base . '/sitemap.xml');
cek('sitemap.xml menjawab 200', $status === 200, "status {$status}");
cek('sitemap memakai XML yang valid', ada($sitemap, '#<\?xml\s+version="1\.0"#i')
    && ada($sitemap, '#<urlset\b[^>]*xmlns="http://www\.sitemaps\.org/schemas/sitemap/0\.9"#i'));
cek('sitemap memuat beranda dan kategori', ada($sitemap, '#<loc>' . preg_quote($base, '#') . '/</loc>#i')
    && ada($sitemap, '#<loc>' . preg_quote($base, '#') . '/kategori/buku</loc>#i'));
cek('sitemap memuat image sitemap', ada($sitemap, '#<image:image>#i'));

echo "\nHasil: {$lulus} lulus, {$gagal} gagal\n";
exit($gagal === 0 ? 0 : 1);
