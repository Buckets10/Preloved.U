<?php
/**
 * Uji otomatis API Barang: /api/barang (CRUD + JWT + validasi).
 *
 * Jalankan server dulu:   php -S localhost:8000 router.php
 * Lalu:                   php tests/barang_api_test.php [http://localhost:8000]
 */
$base  = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$lulus = 0;
$gagal = 0;

function kirim(string $method, string $url, ?array $json = null, array $headers = []): array
{
    $h = ['Accept: application/json'];
    if ($json !== null) {
        $h[] = 'Content-Type: application/json';
    }
    $ctx = stream_context_create(['http' => [
        'method' => $method, 'header' => implode("\r\n", array_merge($h, $headers)),
        'content' => $json !== null ? json_encode($json) : '', 'ignore_errors' => true, 'timeout' => 10,
    ]]);
    $isi = @file_get_contents($url, false, $ctx);
    if ($isi === false) {
        fwrite(STDERR, "Tidak bisa terhubung ke $url. Jalankan: php -S localhost:8000 router.php\n");
        exit(2);
    }
    preg_match('#^HTTP/\S+\s+(\d{3})#', $http_response_header[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), json_decode($isi, true)];
}

function cek(string $nama, bool $kondisi, string $info = ''): void
{
    global $lulus, $gagal;
    $kondisi ? $lulus++ : $gagal++;
    echo ($kondisi ? '  [PASS] ' : '  [FAIL] ') . $nama . ($info !== '' ? "  -> $info" : '') . "\n";
}

$valid = ['nama' => 'Uji Barang', 'merk' => 'Tanpa merk', 'ukuran' => '10 cm', 'kondisi' => 'Bagus', 'harga' => 12500,
          'kategori' => 'buku', 'status' => 'tersedia', 'wa' => '0812 3456 7890', 'deskripsi' => 'dibuat oleh tes.'];

echo "\n== Proteksi JWT ==\n";
[$s] = kirim('GET', "$base/api/barang");
cek('GET /api/barang tanpa token -> 401', $s === 401, "status $s");
[$s, $b] = kirim('POST', "$base/api/login", ['email' => 'user@example.com', 'password' => 'password']);
$auth = ['Authorization: Bearer ' . ($b['access_token'] ?? '')];
cek('Login -> 200 + token', $s === 200 && !empty($b['access_token']));

echo "\n== READ ==\n";
[$s, $b] = kirim('GET', "$base/api/barang", null, $auth);
cek('GET /api/barang + token -> 200, data berupa daftar', $s === 200 && is_array($b['data'] ?? null), 'status ' . $s . ', ' . count($b['data'] ?? []) . ' barang');
$awal = count($b['data'] ?? []);
$p = $b['data'][0] ?? [];
cek('Tiap barang punya nama, harga (angka), kategori, status, wa, foto_url', isset($p['nama'], $p['kategori'], $p['status'], $p['wa']) && is_int($p['harga'] ?? null) && array_key_exists('foto_url', $p));

echo "\n== CREATE ==\n";
[$s, $b] = kirim('POST', "$base/api/barang", $valid, $auth);
$id = $b['data']['id'] ?? 0;
cek('POST valid -> 201 + data baru', $s === 201 && $id > 0 && ($b['data']['nama'] ?? '') === 'Uji Barang', "status $s, id $id");
cek('Nomor WA dinormalisasi: 0812 3456 7890 -> 6281234567890', ($b['data']['wa'] ?? '') === '6281234567890', $b['data']['wa'] ?? '');
[$s, $b] = kirim('GET', "$base/api/barang", null, $auth);
cek('Barang baru muncul di GET /api/barang', count($b['data'] ?? []) === $awal + 1);

echo "\n== Validasi (422) ==\n";
$kasus = [
    'data kosong'            => [[], ['nama', 'merk', 'ukuran', 'kondisi', 'harga', 'kategori', 'status', 'wa', 'deskripsi']],
    'harga negatif'          => [['harga' => -1] + $valid, ['harga']],
    'harga bukan angka'      => [['harga' => 'murah'] + $valid, ['harga']],
    'harga pecahan'          => [['harga' => 100.5] + $valid, ['harga']],
    'kategori tidak dikenal' => [['kategori' => 'mobil'] + $valid, ['kategori']],
    'status tidak dikenal'   => [['status' => 'habis'] + $valid, ['status']],
    'WA salah format'        => [['wa' => '12345'] + $valid, ['wa']],
    'nama > 100 karakter'    => [['nama' => str_repeat('a', 101)] + $valid, ['nama']],
    'nama berupa array'      => [['nama' => ['x']] + $valid, ['nama']],
];
foreach ($kasus as $nama => [$data, $diharapkan]) {
    [$s, $b] = kirim('POST', "$base/api/barang", $data, $auth);
    $kunci = array_keys($b['errors'] ?? []);
    cek("POST $nama -> 422 dengan error di: " . implode(', ', $diharapkan), $s === 422 && !array_diff($diharapkan, $kunci), "status $s");
}

echo "\n== UPDATE ==\n";
$ubah = ['nama' => 'Uji Barang (edit)', 'harga' => 20000, 'status' => 'terjual', 'kategori' => 'perabot'] + $valid;
[$s, $b] = kirim('PUT', "$base/api/barang/$id", $ubah, $auth);
cek('PUT -> 200 + data berubah', $s === 200 && ($b['data']['harga'] ?? 0) === 20000 && ($b['data']['status'] ?? '') === 'terjual', "status $s");
[$s, $b] = kirim('GET', "$base/api/barang/$id", null, $auth);
cek('GET /api/barang/{id} mengembalikan data terbaru', $s === 200 && ($b['data']['nama'] ?? '') === 'Uji Barang (edit)' && ($b['data']['kategori'] ?? '') === 'perabot');
[$s] = kirim('PUT', "$base/api/barang/$id", ['nama' => ''] + $valid, $auth);
cek('PUT data tidak valid -> 422', $s === 422, "status $s");
[$s] = kirim('PUT', "$base/api/barang/99999999", $valid, $auth);
cek('PUT id tidak ada -> 404', $s === 404, "status $s");

echo "\n== DELETE ==\n";
[$s] = kirim('DELETE', "$base/api/barang/$id", null, $auth);
cek('DELETE -> 200', $s === 200, "status $s");
[$s] = kirim('GET', "$base/api/barang/$id", null, $auth);
cek('GET setelah dihapus -> 404', $s === 404, "status $s");
[$s] = kirim('DELETE', "$base/api/barang/$id", null, $auth);
cek('DELETE ulang -> 404', $s === 404, "status $s");
[$s, $b] = kirim('GET', "$base/api/barang", null, $auth);
cek('Jumlah barang kembali seperti semula', count($b['data'] ?? []) === $awal);

<<<<<<< HEAD
=======
echo "\n== PAGINASI & FILTER ==\n";
[$s, $b] = kirim('GET', "$base/api/barang?page=1&per_page=2", null, $auth);
$meta = $b['meta'] ?? [];
cek('GET /api/barang?page=&per_page= -> 200 + meta paginasi', $s === 200 && isset($meta['page'], $meta['per_page'], $meta['total'], $meta['total_pages']), 'meta ' . json_encode($meta));
cek('per_page=2 dihormati', count($b['data'] ?? []) <= 2 && ($meta['per_page'] ?? 0) === 2);
[$s, $b] = kirim('GET', "$base/api/barang?kategori=buku", null, $auth);
$semuaBuku = array_every($b['data'] ?? [], fn ($x) => ($x['kategori'] ?? '') === 'buku');
cek('filter kategori=buku hanya buku', $s === 200 && $semuaBuku, 'status ' . $s . ', ' . count($b['data'] ?? []) . ' buku');
[$s, $b] = kirim('GET', "$base/api/barang?kategori=ngasal", null, $auth);
cek('kategori tidak valid diabaikan (tetap 200)', $s === 200 && is_array($b['data'] ?? null), "status $s");
[$s, $b] = kirim('POST', "$base/api/barang", ['nama' => 'Kunci Paginasi 123'] + $valid, $auth);
$idCari = $b['data']['id'] ?? 0;
[$s, $b] = kirim('GET', "$base/api/barang?q=Kunci+Paginasi", null, $auth);
cek('pencarian q= di kolom nama', $s === 200 && count($b['data'] ?? []) >= 1, 'ditemukan ' . count($b['data'] ?? []));
[$s] = kirim('DELETE', "$base/api/barang/$idCari", null, $auth);
cek('barang uji pencarian dibersihkan', $s === 200, "status $s");
[$s] = kirim('GET', "$base/api/barang?per_page=100", null, $auth);
cek('per_page di-cap maksimum (100 -> tetap 200)', $s === 200, "status $s");

function array_every(array $items, callable $fn): bool
{
    foreach ($items as $item) {
        if (!$fn($item)) {
            return false;
        }
    }
    return true;
}

>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
