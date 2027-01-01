<?php
/**
 * Uji otomatis Configure CORS (preflight + header pada request asli).
 *
 * Jalankan server dulu:   php -S localhost:8000 router.php
 * Lalu di terminal lain:  php tests/cors_test.php [http://localhost:8000] [http://localhost:3000]
 *                                                  ^ alamat API          ^ origin frontend yang harus diizinkan
 *
 * Skrip meniru apa yang dilakukan browser: mengirim header "Origin", dan untuk request yang butuh
 * izin lebih dulu (header Authorization / body JSON) mengirim OPTIONS (preflight) terlebih dahulu.
 */
$base   = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$origin = rtrim($argv[2] ?? 'http://localhost:3000', '/');
$asing  = 'http://evil.example';
$lulus = 0;
$gagal = 0;

/** @return array [status, body(array|null), headers(array nama-huruf-kecil => nilai)] */
function kirim(string $method, string $url, ?array $json = null, array $headers = []): array
{
    $h = ['Accept: application/json'];
    if ($json !== null) {
        $h[] = 'Content-Type: application/json';
    }
    $ctx = stream_context_create(['http' => [
        'method'        => $method,
        'header'        => implode("\r\n", array_merge($h, $headers)),
        'content'       => $json !== null ? json_encode($json) : '',
        'ignore_errors' => true,
        'timeout'       => 10,
    ]]);
    $isi = @file_get_contents($url, false, $ctx);
    if ($isi === false) {
        fwrite(STDERR, "Tidak bisa terhubung ke $url. Jalankan: php -S localhost:8000 router.php\n");
        exit(2);
    }
    $status = 0;
    $peta = [];
    foreach ($http_response_header ?? [] as $baris) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $baris, $m)) {
            $status = (int) $m[1];
        } elseif (strpos($baris, ':') !== false) {
            [$k, $v] = explode(':', $baris, 2);
            $peta[strtolower(trim($k))] = trim($v);
        }
    }
    return [$status, json_decode($isi, true), $peta];
}

function cek(string $nama, bool $kondisi, string $info = ''): void
{
    global $lulus, $gagal;
    $kondisi ? $lulus++ : $gagal++;
    echo ($kondisi ? '  [PASS] ' : '  [FAIL] ') . $nama . ($info !== '' ? "  -> $info" : '') . "\n";
}

function judul(string $t): void
{
    echo "\n== $t ==\n";
}

$acao = 'access-control-allow-origin';
<<<<<<< HEAD
// Barang contoh untuk uji CRUD (endpoint /api/barang khusus penjual, akun contoh user@example.com).
$contoh = [
    'nama' => 'Uji Barang', 'merk' => 'Tanpa merk', 'ukuran' => '30 cm', 'kondisi' => 'Bagus',
    'harga' => 10000, 'kategori' => 'buku', 'status' => 'tersedia', 'wa' => '628123456789', 'deskripsi' => 'Dibuat oleh tes otomatis.',
];

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
$minta = fn (string $metode, string $hdr = 'authorization,content-type') => [
    'Origin: ' . $GLOBALS['origin'],
    'Access-Control-Request-Method: ' . $metode,
    'Access-Control-Request-Headers: ' . $hdr,
];

judul('Preflight (OPTIONS) dari origin frontend: ' . $origin);
foreach (['GET', 'POST', 'PUT', 'DELETE'] as $metode) {
<<<<<<< HEAD
    [$s, , $h] = kirim('OPTIONS', "$base/api/barang", null, $minta($metode));
    cek("Preflight untuk $metode /api/barang -> 204", $s === 204, "status $s");
    cek("  Allow-Origin = $origin", ($h[$acao] ?? '') === $origin, $h[$acao] ?? '(tidak ada)');
    cek("  Allow-Methods memuat $metode", stripos($h['access-control-allow-methods'] ?? '', $metode) !== false, $h['access-control-allow-methods'] ?? '');
}
[$s, , $h] = kirim('OPTIONS', "$base/api/barang/1", null, $minta('PUT'));
cek('Preflight PUT /api/barang/{id} -> 204', $s === 204, "status $s");
=======
    [$s, , $h] = kirim('OPTIONS', "$base/api/programs", null, $minta($metode));
    cek("Preflight untuk $metode /api/programs -> 204", $s === 204, "status $s");
    cek("  Allow-Origin = $origin", ($h[$acao] ?? '') === $origin, $h[$acao] ?? '(tidak ada)');
    cek("  Allow-Methods memuat $metode", stripos($h['access-control-allow-methods'] ?? '', $metode) !== false, $h['access-control-allow-methods'] ?? '');
}
[$s, , $h] = kirim('OPTIONS', "$base/api/programs/1", null, $minta('PUT'));
cek('Preflight PUT /api/programs/{id} -> 204', $s === 204, "status $s");
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
cek('Allow-Headers memuat Authorization (untuk JWT)', stripos($h['access-control-allow-headers'] ?? '', 'authorization') !== false, $h['access-control-allow-headers'] ?? '');
cek('Allow-Headers memuat Content-Type (body JSON)', stripos($h['access-control-allow-headers'] ?? '', 'content-type') !== false);
cek('Max-Age tersedia (hasil preflight di-cache browser)', ($h['access-control-max-age'] ?? '') !== '', $h['access-control-max-age'] ?? '');
cek('Vary: Origin ada', stripos($h['vary'] ?? '', 'origin') !== false);
cek('Preflight tidak butuh token (tidak kena 401 JWT)', $s !== 401);
[$s, , $h] = kirim('OPTIONS', "$base/api/login", null, $minta('POST'));
cek('Preflight POST /api/login -> 204', $s === 204 && ($h[$acao] ?? '') === $origin, "status $s");

judul('Origin yang tidak terdaftar ditolak');
<<<<<<< HEAD
[$s, $b, $h] = kirim('OPTIONS', "$base/api/barang", null, ['Origin: ' . $asing, 'Access-Control-Request-Method: GET']);
cek('Preflight dari origin asing -> 403', $s === 403, "status $s");
cek('  tanpa header Allow-Origin', !isset($h[$acao]));
[$s, , $h] = kirim('GET', "$base/api/barang", null, ['Origin: ' . $asing]);
=======
[$s, $b, $h] = kirim('OPTIONS', "$base/api/programs", null, ['Origin: ' . $asing, 'Access-Control-Request-Method: GET']);
cek('Preflight dari origin asing -> 403', $s === 403, "status $s");
cek('  tanpa header Allow-Origin', !isset($h[$acao]));
[$s, , $h] = kirim('GET', "$base/api/programs", null, ['Origin: ' . $asing]);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
cek('Request dari origin asing tidak diberi Allow-Origin (browser akan memblokir)', !isset($h[$acao]), "status $s");

judul('Request asli membawa header CORS');
[$s, $b, $h] = kirim('POST', "$base/api/login", ['email' => 'user@example.com', 'password' => 'password'], ['Origin: ' . $origin]);
cek('POST /api/login dari origin frontend -> 200 + Allow-Origin', $s === 200 && ($h[$acao] ?? '') === $origin, "status $s");
$token = $b['access_token'] ?? '';
$auth = ['Origin: ' . $origin, 'Authorization: Bearer ' . $token];

<<<<<<< HEAD
[$s, , $h] = kirim('GET', "$base/api/barang", null, ['Origin: ' . $origin]);
cek('GET tanpa token -> 401 TETAP membawa Allow-Origin (frontend bisa membaca 401, bukan "CORS error")', $s === 401 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, $b, $h] = kirim('GET', "$base/api/barang", null, $auth);
cek('GET /api/barang + token -> 200 + data + Allow-Origin', $s === 200 && is_array($b['data'] ?? null) && ($h[$acao] ?? '') === $origin, "status $s, " . count($b['data'] ?? []) . ' barang');
cek('Vary: Origin pada response asli', stripos($h['vary'] ?? '', 'origin') !== false);

[$s, $b, $h] = kirim('POST', "$base/api/barang", $contoh, $auth);
$id = $b['data']['id'] ?? 0;
cek('POST /api/barang -> 201 + Allow-Origin', $s === 201 && ($h[$acao] ?? '') === $origin, "status $s, id $id");

[$s, , $h] = kirim('PUT', "$base/api/barang/$id", ['nama' => 'Uji CORS (edit)'] + $contoh, $auth);
cek('PUT /api/barang/{id} -> 200 + Allow-Origin', $s === 200 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('POST', "$base/api/barang", ['nama' => ''], $auth);
cek('POST data tidak valid -> 422 + Allow-Origin', $s === 422 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('GET', "$base/api/barang/99999999", null, $auth);
cek('GET id tidak ada -> 404 + Allow-Origin', $s === 404 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('DELETE', "$base/api/barang/$id", null, $auth);
cek('DELETE /api/barang/{id} -> 200 + Allow-Origin', $s === 200 && ($h[$acao] ?? '') === $origin, "status $s");

judul('Bukan request lintas origin');
[$s, , $h] = kirim('GET', "$base/api/barang", null, ['Authorization: Bearer ' . $token]);
cek('Tanpa header Origin (Postman/curl) -> berjalan normal, tanpa header CORS', $s === 200 && !isset($h[$acao]), "status $s");
[$s, , $h] = kirim('GET', "$base/keranjang", null, ['Origin: ' . $origin]);
cek('Halaman web /keranjang (bukan /api) tidak diberi header CORS', !isset($h[$acao]), "status $s");
=======
[$s, , $h] = kirim('GET', "$base/api/programs", null, ['Origin: ' . $origin]);
cek('GET tanpa token -> 401 TETAP membawa Allow-Origin (frontend bisa membaca 401, bukan "CORS error")', $s === 401 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, $b, $h] = kirim('GET', "$base/api/programs", null, $auth);
cek('GET /api/programs + token -> 200 + data + Allow-Origin', $s === 200 && is_array($b['data'] ?? null) && ($h[$acao] ?? '') === $origin, "status $s, " . count($b['data'] ?? []) . ' program');
cek('Vary: Origin pada response asli', stripos($h['vary'] ?? '', 'origin') !== false);

[$s, $b, $h] = kirim('POST', "$base/api/programs", ['nama' => 'Uji CORS', 'deskripsi' => 'dibuat tes CORS'], $auth);
$id = $b['data']['id'] ?? 0;
cek('POST /api/programs -> 201 + Allow-Origin', $s === 201 && ($h[$acao] ?? '') === $origin, "status $s, id $id");

[$s, , $h] = kirim('PUT', "$base/api/programs/$id", ['nama' => 'Uji CORS (edit)', 'deskripsi' => 'diubah'], $auth);
cek('PUT /api/programs/{id} -> 200 + Allow-Origin', $s === 200 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('POST', "$base/api/programs", ['nama' => ''], $auth);
cek('POST data tidak valid -> 422 + Allow-Origin', $s === 422 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('GET', "$base/api/programs/99999999", null, $auth);
cek('GET id tidak ada -> 404 + Allow-Origin', $s === 404 && ($h[$acao] ?? '') === $origin, "status $s");

[$s, , $h] = kirim('DELETE', "$base/api/programs/$id", null, $auth);
cek('DELETE /api/programs/{id} -> 200 + Allow-Origin', $s === 200 && ($h[$acao] ?? '') === $origin, "status $s");

judul('Bukan request lintas origin');
[$s, , $h] = kirim('GET', "$base/api/programs", null, ['Authorization: Bearer ' . $token]);
cek('Tanpa header Origin (Postman/curl) -> berjalan normal, tanpa header CORS', $s === 200 && !isset($h[$acao]), "status $s");
[$s, , $h] = kirim('GET', "$base/programs", null, ['Origin: ' . $origin]);
cek('Halaman web /programs (bukan /api) tidak diberi header CORS', !isset($h[$acao]), "status $s");
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
