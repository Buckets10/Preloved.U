<?php
/**
 * Uji otomatis RateLimitMiddleware: /api/login dibatasi 10 permintaan/menit per IP.
 *
 * Jalankan server dulu:   php -S localhost:8000 router.php
 * Lalu:                   php tests/ratelimit_test.php [http://localhost:8000]
 *
 * Catatan: test ini menghabiskan jendela rate limit (60 detik), jalankan setelah test lain.
 */
$base  = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$lulus = 0;
$gagal = 0;

function kirimLogin(string $url, ?array $json): array
{
    $ctx = stream_context_create(['http' => [
        'method' => 'POST',
        'header' => "Accept: application/json\r\nContent-Type: application/json",
        'content' => $json !== null ? json_encode($json) : '',
        'ignore_errors' => true, 'timeout' => 10,
    ]]);
    @file_get_contents($url, false, $ctx);
    preg_match('#^HTTP/\S+\s+(\d{3})#', $http_response_header[0] ?? '', $m);
    return [(int) ($m[1] ?? 0)];
}

function cek(string $nama, bool $kondisi, string $info = ''): void
{
    global $lulus, $gagal;
    $kondisi ? $lulus++ : $gagal++;
    echo ($kondisi ? '  [PASS] ' : '  [FAIL] ') . $nama . ($info !== '' ? "  -> $info" : '') . "\n";
}

echo "\n== RATE LIMIT /api/login ==\n";

$kode = [];
for ($i = 0; $i < 12; $i++) {
    [$s] = kirimLogin("$base/api/login", ['email' => 'user@example.com', 'password' => 'password']);
    $kode[] = $s;
}

$oke    = count(array_filter($kode, fn ($s) => $s !== 429));
$terbat = count(array_filter($kode, fn ($s) => $s === 429));

cek("permintaan pertama tidak ditolak", $kode[0] === 200, "status {$kode[0]}");
cek("sebagian permintaan tetap lolos sebelum batas", $oke >= 10, "$oke lolos");
cek("permintaan setelah batas -> 429", $terbat >= 2, "$terbat kali 429");

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal === 0 ? 0 : 1);
