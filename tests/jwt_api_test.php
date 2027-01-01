<?php
/**
<<<<<<< HEAD
 * Uji otomatis Task 01-03 (JWT Login, Protect API Barang, Test JWT Authentication).
=======
 * Uji otomatis Task 01-03 (JWT Login, Protect Program API, Test JWT Authentication).
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
 *
 * Jalankan server dulu:   php -S localhost:8000 router.php
 * Lalu di terminal lain:  php tests/jwt_api_test.php [http://localhost:8000]
 *
 * Skrip ini setara dengan koleksi Postman di docs/ (tanpa perlu Postman).
 */
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$lulus = 0;
$gagal = 0;

/** Kirim request HTTP. @return array [status, body(array|null), headers(array)] */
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
    foreach ($http_response_header ?? [] as $baris) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $baris, $m)) {
            $status = (int) $m[1];
        }
    }
    return [$status, json_decode($isi, true), $http_response_header ?? []];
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

/** Buat JWT HS256 sendiri (untuk menguji token palsu / kedaluwarsa). */
function buatJwt(array $payload, string $secret, string $alg = 'HS256'): string
{
    $b = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $h = $b(json_encode(['typ' => 'JWT', 'alg' => $alg]));
    $p = $b(json_encode($payload));
    return "$h.$p." . ($alg === 'none' ? '' : $b(hash_hmac('sha256', "$h.$p", $secret, true)));
}

/* ------------------------------------------------------------------ */
judul('TASK 01 - Implement JWT Login (POST /api/login)');

[$s, $j] = kirim('POST', "$base/api/login", ['email' => 'user@example.com', 'password' => 'password']);
cek('Email benar + password benar -> 200', $s === 200, "status $s");
cek('Response punya access_token & token_type "bearer"', isset($j['access_token'], $j['token_type']) && $j['token_type'] === 'bearer');
$token = $j['access_token'] ?? '';
cek('JWT berhasil diperoleh (3 bagian, diawali eyJ)', count(explode('.', $token)) === 3 && strpos($token, 'eyJ') === 0, substr($token, 0, 24) . '...');

[$s, $j] = kirim('POST', "$base/api/login", ['email' => 'user@example.com', 'password' => 'salah']);
cek('Password salah -> 401, tanpa token', $s === 401 && !isset($j['access_token']), "status $s");

[$s, $j] = kirim('POST', "$base/api/login", ['email' => 'tidakada@example.com', 'password' => 'password']);
cek('User tidak ditemukan -> 401, tanpa token', $s === 401 && !isset($j['access_token']), "status $s");

[$s, $j] = kirim('POST', "$base/api/login", ['email' => '', 'password' => '']);
cek('Input kosong -> 422 + error email & password', $s === 422 && isset($j['errors']['email'], $j['errors']['password']), "status $s");

[$s, $j] = kirim('POST', "$base/api/login", ['email' => 'bukan-email', 'password' => 'x']);
cek('Format email salah -> 422', $s === 422 && isset($j['errors']['email']), "status $s");

[$s, , $hdr] = kirim('GET', "$base/api/login");
cek('GET /api/login -> 405 (hanya POST)', $s === 405, "status $s");

/* ------------------------------------------------------------------ */
<<<<<<< HEAD
judul('TASK 02 - Protect API Barang (JWT middleware)');

// Barang contoh untuk uji CRUD (endpoint /api/barang khusus penjual, akun contoh user@example.com).
$contoh = [
    'nama' => 'Uji Barang', 'merk' => 'Tanpa merk', 'ukuran' => '30 cm', 'kondisi' => 'Bagus',
    'harga' => 10000, 'kategori' => 'buku', 'status' => 'tersedia', 'wa' => '628123456789', 'deskripsi' => 'Dibuat oleh tes otomatis.',
];

$auth = ["Authorization: Bearer $token"];
foreach ([
    ['GET',    'api/barang',   null],
    ['POST',   'api/barang',   $contoh],
    ['GET',    'api/barang/1', null],
    ['PUT',    'api/barang/1', $contoh],
    ['DELETE', 'api/barang/1', null],
=======
judul('REGISTER - Akun halaman utama dipakai oleh frontend');

$emailBaru = 'register-' . time() . '@example.com';
[$s, $j] = kirim('POST', "$base/api/register", [
    'name' => 'Mahasiswa Baru', 'email' => $emailBaru, 'password' => 'password123',
]);
cek('Registrasi akun baru -> 201', $s === 201, "status $s");
cek('Registrasi mengembalikan data user tanpa password', isset($j['user']['name'], $j['user']['email']) && !isset($j['user']['password']));

[$s, $j] = kirim('POST', "$base/api/login", ['email' => $emailBaru, 'password' => 'password123']);
cek('Akun hasil registrasi dapat login -> 200', $s === 200 && isset($j['access_token']), "status $s");

[$s, $j] = kirim('POST', "$base/api/register", [
    'name' => 'Duplikat', 'email' => $emailBaru, 'password' => 'password123',
]);
cek('Email duplikat ditolak -> 409', $s === 409 && isset($j['message']), "status $s");

/* ------------------------------------------------------------------ */
judul('TASK 02 - Protect Program API (JWT middleware)');

$auth = ["Authorization: Bearer $token"];
foreach ([
    ['GET',    'api/programs',   null],
    ['POST',   'api/programs',   ['nama' => 'X', 'deskripsi' => 'Y']],
    ['GET',    'api/programs/1', null],
    ['PUT',    'api/programs/1', ['nama' => 'X', 'deskripsi' => 'Y']],
    ['DELETE', 'api/programs/1', null],
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
] as [$m, $u, $b]) {
    [$s, $j] = kirim($m, "$base/$u", $b);
    cek("$m /$u tanpa token -> 401", $s === 401 && ($j['message'] ?? '') === 'Unauthorized', "status $s");
}

<<<<<<< HEAD
[$s, $j] = kirim('GET', "$base/api/barang", null, ['Authorization: Bearer invalidtoken']);
cek('Token invalid -> 401 "Token invalid"', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

[$s, $j] = kirim('GET', "$base/api/barang", null, ['Authorization: Basic dXNlcjpwYXNz']);
cek('Skema Authorization bukan Bearer -> 401', $s === 401, "status $s");

[$s, $j] = kirim('GET', "$base/api/barang", null, ['Authorization: Bearer ' . substr($token, 0, -3) . 'xxx']);
cek('Signature diubah -> 401 "Token invalid"', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

$secretLain = buatJwt(['sub' => 1, 'exp' => time() + 600], 'secret-yang-salah');
[$s, $j] = kirim('GET', "$base/api/barang", null, ["Authorization: Bearer $secretLain"]);
cek('Token ditandatangani secret lain -> 401', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

$none = buatJwt(['sub' => 1, 'exp' => time() + 600], '', 'none');
[$s, $j] = kirim('GET', "$base/api/barang", null, ["Authorization: Bearer $none"]);
=======
[$s, $j] = kirim('GET', "$base/api/programs", null, ['Authorization: Bearer invalidtoken']);
cek('Token invalid -> 401 "Token invalid"', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

[$s, $j] = kirim('GET', "$base/api/programs", null, ['Authorization: Basic dXNlcjpwYXNz']);
cek('Skema Authorization bukan Bearer -> 401', $s === 401, "status $s");

[$s, $j] = kirim('GET', "$base/api/programs", null, ['Authorization: Bearer ' . substr($token, 0, -3) . 'xxx']);
cek('Signature diubah -> 401 "Token invalid"', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

$secretLain = buatJwt(['sub' => 1, 'exp' => time() + 600], 'secret-yang-salah');
[$s, $j] = kirim('GET', "$base/api/programs", null, ["Authorization: Bearer $secretLain"]);
cek('Token ditandatangani secret lain -> 401', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");

$none = buatJwt(['sub' => 1, 'exp' => time() + 600], '', 'none');
[$s, $j] = kirim('GET', "$base/api/programs", null, ["Authorization: Bearer $none"]);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
cek('Token alg "none" -> 401', $s === 401, "status $s");

$secret = getenv('JWT_SECRET') ?: 'preloved-u-dev-secret-ganti-di-produksi-0123456789';
$kedaluwarsa = buatJwt(['sub' => 1, 'iat' => time() - 7200, 'exp' => time() - 3600], $secret);
<<<<<<< HEAD
[$s, $j] = kirim('GET', "$base/api/barang", null, ["Authorization: Bearer $kedaluwarsa"]);
cek('Token kedaluwarsa -> 401 "Token expired"', $s === 401 && ($j['message'] ?? '') === 'Token expired', "status $s");

[$s, $j] = kirim('GET', "$base/api/barang", null, $auth);
cek('Token valid -> 200 + data array', $s === 200 && is_array($j['data'] ?? null), "status $s");

[$s, $j] = kirim('POST', "$base/api/barang", ['nama' => 'Uji JWT'] + $contoh, $auth);
cek('POST dengan token valid -> 201', $s === 201 && isset($j['data']['id']), "status $s");
$id = $j['data']['id'] ?? 0;

[$s, $j] = kirim('GET', "$base/api/barang/$id", null, $auth);
cek("GET /api/barang/$id dengan token valid -> 200", $s === 200, "status $s");

[$s, $j] = kirim('PUT', "$base/api/barang/$id", ['nama' => 'Uji JWT 2'] + $contoh, $auth);
cek("PUT /api/barang/$id dengan token valid -> 200", $s === 200 && ($j['data']['nama'] ?? '') === 'Uji JWT 2', "status $s");

[$s, $j] = kirim('POST', "$base/api/barang", ['nama' => ''] + $contoh, $auth);
cek('Validasi tetap jalan dengan token valid -> 422', $s === 422, "status $s");

[$s, $j] = kirim('DELETE', "$base/api/barang/$id", null, $auth);
cek("DELETE /api/barang/$id dengan token valid -> 200", $s === 200, "status $s");

[$s, $j] = kirim('GET', "$base/api/barang/999999", null, $auth);
=======
[$s, $j] = kirim('GET', "$base/api/programs", null, ["Authorization: Bearer $kedaluwarsa"]);
cek('Token kedaluwarsa -> 401 "Token expired"', $s === 401 && ($j['message'] ?? '') === 'Token expired', "status $s");

[$s, $j] = kirim('GET', "$base/api/programs", null, $auth);
cek('Token valid -> 200 + data array', $s === 200 && is_array($j['data'] ?? null), "status $s");

[$s, $j] = kirim('POST', "$base/api/programs", ['nama' => 'Uji JWT', 'deskripsi' => 'Dibuat oleh tests/jwt_api_test.php'], $auth);
cek('POST dengan token valid -> 201', $s === 201 && isset($j['data']['id']), "status $s");
$id = $j['data']['id'] ?? 0;

[$s, $j] = kirim('GET', "$base/api/programs/$id", null, $auth);
cek("GET /api/programs/$id dengan token valid -> 200", $s === 200, "status $s");

[$s, $j] = kirim('PUT', "$base/api/programs/$id", ['nama' => 'Uji JWT 2', 'deskripsi' => 'Diubah'], $auth);
cek("PUT /api/programs/$id dengan token valid -> 200", $s === 200 && ($j['data']['nama'] ?? '') === 'Uji JWT 2', "status $s");

[$s, $j] = kirim('POST', "$base/api/programs", ['nama' => '', 'deskripsi' => ''], $auth);
cek('Validasi tetap jalan dengan token valid -> 422', $s === 422, "status $s");

[$s, $j] = kirim('DELETE', "$base/api/programs/$id", null, $auth);
cek("DELETE /api/programs/$id dengan token valid -> 200", $s === 200, "status $s");

[$s, $j] = kirim('GET', "$base/api/programs/999999", null, $auth);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
cek('Token valid + id tidak ada -> 404', $s === 404, "status $s");

[$s] = kirim('GET', "$base/api/endpoint-tidak-ada");
cek('Endpoint /api tidak terdaftar -> 404 JSON', $s === 404, "status $s");

/* ------------------------------------------------------------------ */
judul('TASK 03 - Test JWT Authentication (alur Postman 01-05)');

[$s, $j] = kirim('POST', "$base/api/login", ['email' => 'user@example.com', 'password' => 'password']);
cek('01 LOGIN -> 200 OK + JWT', $s === 200 && !empty($j['access_token']), "status $s");
$t = $j['access_token'] ?? '';
cek('02 COPY TOKEN -> access_token tersimpan', $t !== '');

<<<<<<< HEAD
[$s, $j] = kirim('GET', "$base/api/barang", null, ["Authorization: Bearer $t"]);
cek('03 GET /api/barang + Bearer token -> 200 SUCCESS', $s === 200 && isset($j['data']), "status $s");

[$s, $j] = kirim('GET', "$base/api/barang");
cek('04 REMOVE TOKEN -> 401 {"message":"Unauthorized"}', $s === 401 && ($j['message'] ?? '') === 'Unauthorized', "status $s");

[$s, $j, $hdr] = kirim('GET', "$base/api/barang", null, ['Authorization: Bearer invalidtoken']);
=======
[$s, $j] = kirim('GET', "$base/api/programs", null, ["Authorization: Bearer $t"]);
cek('03 GET /api/programs + Bearer token -> 200 SUCCESS', $s === 200 && isset($j['data']), "status $s");

[$s, $j] = kirim('GET', "$base/api/programs");
cek('04 REMOVE TOKEN -> 401 {"message":"Unauthorized"}', $s === 401 && ($j['message'] ?? '') === 'Unauthorized', "status $s");

[$s, $j, $hdr] = kirim('GET', "$base/api/programs", null, ['Authorization: Bearer invalidtoken']);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
cek('05 INVALID TOKEN -> 401 {"message":"Token invalid"}', $s === 401 && ($j['message'] ?? '') === 'Token invalid', "status $s");
$ada = false;
foreach ($hdr as $baris) {
    $ada = $ada || stripos($baris, 'WWW-Authenticate: Bearer') === 0;
}
cek('Respons 401 menyertakan header WWW-Authenticate: Bearer', $ada);

/* ------------------------------------------------------------------ */
echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
