<?php
/**
 * app/helpers.php
 * Fungsi bantu global (mirip helper Laravel: view(), redirect(), response(), old(), url()).
 */

use App\Http\Response;

function base_path(string $path = ''): string
{
    return dirname(__DIR__) . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

/** Folder tempat project berada di URL, mis. "/Preloved.U" atau "" (kalau di root). */
function base_url(string $path = ''): string
{
    // php -S dengan router.php: document root = folder project. Untuk URL berekstensi (mis. /storage/x.png)
    // PHP mengisi SCRIPT_NAME dengan path request itu sendiri, jadi jangan dipakai untuk menghitung folder.
    if (PHP_SAPI === 'cli-server') {
        return $path !== '' ? '/' . ltrim($path, '/') : '';
    }

    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim($dir, '/');
    return $dir . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function url(string $path = ''): string
{
    return base_url($path);
}

<<<<<<< HEAD
/** URL publik file di storage, mis. storage_url('barang/ab12.jpg') => /Preloved.U/storage/barang/ab12.jpg */
=======
/** URL publik file di storage, mis. storage_url('programs/ab12.jpg') => /Preloved.U/storage/programs/ab12.jpg */
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
function storage_url(string $path): string
{
    return \App\Support\Storage::url($path);
}

function config(string $key, $default = null)
{
    static $cache = [];
    $bagian = explode('.', $key);
    $file   = array_shift($bagian);

    if (!isset($cache[$file])) {
        $lokasi = base_path("config/{$file}.php");
        $cache[$file] = is_file($lokasi) ? require $lokasi : [];
    }

    $nilai = $cache[$file];
    foreach ($bagian as $b) {
        if (!is_array($nilai) || !array_key_exists($b, $nilai)) {
            return $default;
        }
        $nilai = $nilai[$b];
    }
    return $nilai;
}

/** Request yang sedang diproses (satu instance per permintaan). */
function request(): \App\Http\Request
{
    static $request = null;
    return $request ??= \App\Http\Request::capture();
}

function response(): Response
{
    return new Response();
}

function redirect(string $path): Response
{
    return (new Response())->redirect(preg_match('#^https?://#', $path) ? $path : url($path));
}

<<<<<<< HEAD
=======
/** Render resources/views/<nama>.php (titik = sub-folder) di dalam layout. */
function view(string $nama, array $data = []): Response
{
    $render = function (string $file, array $vars): string {
        extract($vars, EXTR_SKIP);
        ob_start();
        require $file;
        return ob_get_clean();
    };

    $file = base_path('resources/views/' . str_replace('.', '/', $nama) . '.php');
    $isi  = $render($file, $data);
    $html = $render(base_path('resources/views/layouts/app.php'), $data + ['isi' => $isi]);

    return (new Response())->html($html);
}

>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
/* ---------- flash session: pesan sukses, error validasi, input lama ---------- */

function flash(string $kunci, $nilai = null)
{
    if ($nilai !== null) {
        $_SESSION['_flash_baru'][$kunci] = $nilai;
        return null;
    }
    return $_SESSION['_flash'][$kunci] ?? null;
}

function errors(): array
{
    return flash('errors') ?? [];
}

function old(string $kunci, string $bawaan = ''): string
{
    $lama = flash('old') ?? [];
    return isset($lama[$kunci]) && is_string($lama[$kunci]) ? $lama[$kunci] : $bawaan;
}

function csrf_token(): string
{
    if (empty($_SESSION['_token'])) {
        $_SESSION['_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="' . e(strtoupper($method)) . '">';
}

/* ---------- SEO: URL absolut, aset gambar, dan <head> ---------- */

/** Apakah $path sudah URL penuh / absolut (http:, data:, //cdn, /path)? */
function url_absolut(string $path): bool
{
    return (bool) preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|/)#i', $path);
}

/**
 * URL absolut situs (untuk canonical, sitemap.xml, Open Graph). Isi APP_URL di production.
 * site_url('/') => "https://contoh.com/", site_url('kategori/buku') => "https://contoh.com/kategori/buku"
 */
function site_url(string $path = ''): string
{
    $dasar = (string) config('seo.site_url', '');

    if ($dasar === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
              || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        $host  = preg_replace('/[^a-z0-9.\-:\[\]]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $dasar = ($https ? 'https' : 'http') . '://' . ($host !== '' ? $host : 'localhost') . base_url('');
    }

    return rtrim($dasar, '/') . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

/** Path aset relatif (mis. "img/buku 1.jpg") -> URL yang aman dipakai di halaman bersarang seperti /kategori/buku. */
function aset_url(string $path): string
{
    $path = trim($path);
    if ($path === '' || url_absolut($path)) {
        return $path;
    }
    return url(implode('/', array_map('rawurlencode', explode('/', $path))));
}

/** URL aset statis + ?v=<waktu ubah file>: browser boleh menyimpan lama (cache) tapi tetap memuat ulang saat file berubah. */
function aset_versi(string $path): string
{
    $file = base_path($path);
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Seperti aset_url(), tetapi URL penuh (https://domain/...), untuk sitemap, Open Graph, dan JSON-LD. */
function aset_absolut(string $path): string
{
    $path = trim($path);
    if ($path === '' || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $path)) {
        return $path;
    }
    if ($path[0] === '/') {
        return site_url($path);
    }
    return site_url(implode('/', array_map('rawurlencode', explode('/', $path))));
}

/** [lebar, tinggi] gambar lokal (untuk atribut width/height agar layout tidak bergeser), atau null. */
function gambar_ukuran(string $path): ?array
{
    static $cache = [];

    $path = trim($path);
    if ($path === '' || url_absolut($path) || strpos($path, '..') !== false) {
        return null;
    }
    if (!array_key_exists($path, $cache)) {
        $file  = base_path($path);
        $info  = is_file($file) ? @getimagesize($file) : false;
        $cache[$path] = ($info && $info[0] > 0 && $info[1] > 0) ? [(int) $info[0], (int) $info[1]] : null;
    }
    return $cache[$path];
}

function potong_teks(string $teks, int $maks): string
{
    $teks = trim((string) preg_replace('/\s+/u', ' ', $teks));
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($teks, 0, $maks, '…', 'UTF-8');
    }
    return strlen($teks) > $maks ? substr($teks, 0, $maks - 1) . '…' : $teks;
}

/**
 * Menghasilkan tag <head> SEO: title, meta description, robots, canonical, Open Graph, Twitter Card, JSON-LD.
 * $seo: judul, deskripsi, canonical (URL penuh), robots, gambar (URL penuh), tipe, jsonld (array of array).
 */
function seo_head(array $seo): string
{
    $nama      = (string) config('seo.nama', 'Preloved.U');
    $judul     = (string) ($seo['judul'] ?? $nama);
    $deskripsi = potong_teks((string) ($seo['deskripsi'] ?? ''), 160);
    $robots    = (string) ($seo['robots'] ?? 'index,follow');
    $canonical = (string) ($seo['canonical'] ?? '');
    $gambar    = (string) ($seo['gambar'] ?? '');
    $tipe      = (string) ($seo['tipe'] ?? 'website');

    $h   = [];
    $h[] = '<title>' . e($judul) . '</title>';
    $h[] = '<meta name="description" content="' . e($deskripsi) . '">';
    $h[] = '<meta name="robots" content="' . e($robots) . '">';
    if ($canonical !== '') {
        $h[] = '<link rel="canonical" href="' . e($canonical) . '">';
    }
<<<<<<< HEAD
    $h[] = '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 24 24%22%3E%3Crect width=%2224%22 height=%2224%22 rx=%225%22 fill=%22%231B2A4A%22/%3E%3Cg fill=%22none%22 stroke=%22white%22 stroke-width=%221.8%22 stroke-linecap=%22round%22 stroke-linejoin=%22round%22%3E%3Cpath d=%22M7 9h10l-.8 9H7.8L7 9z%22/%3E%3Cpath d=%22M9.5 9V8a2.5 2.5 0 0 1 5 0v1%22/%3E%3C/g%3E%3C/svg%3E">';
=======
    $h[] = '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 100 100\'%3E%3Ctext y=\'.9em\' font-size=\'90\'%3E🛍️%3C/text%3E%3C/svg%3E">';
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

    // Open Graph + Twitter Card (pratinjau saat link dibagikan)
    $h[] = '<meta property="og:site_name" content="' . e($nama) . '">';
    $h[] = '<meta property="og:locale" content="' . e((string) config('seo.locale', 'id_ID')) . '">';
    $h[] = '<meta property="og:type" content="' . e($tipe) . '">';
    $h[] = '<meta property="og:title" content="' . e($judul) . '">';
    $h[] = '<meta property="og:description" content="' . e($deskripsi) . '">';
    if ($canonical !== '') {
        $h[] = '<meta property="og:url" content="' . e($canonical) . '">';
    }
    if ($gambar !== '') {
        $h[] = '<meta property="og:image" content="' . e($gambar) . '">';
    }
    $h[] = '<meta name="twitter:card" content="' . ($gambar !== '' ? 'summary_large_image' : 'summary') . '">';
    $h[] = '<meta name="twitter:title" content="' . e($judul) . '">';
    $h[] = '<meta name="twitter:description" content="' . e($deskripsi) . '">';
    if ($gambar !== '') {
        $h[] = '<meta name="twitter:image" content="' . e($gambar) . '">';
    }

    foreach ((array) ($seo['jsonld'] ?? []) as $data) {
        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
        if ($json !== false) {
            $h[] = '<script type="application/ld+json">' . $json . '</script>';
        }
    }

    return '  ' . implode("\n  ", $h) . "\n";
}
