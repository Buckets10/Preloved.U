<?php
/**
 * Uji otomatis fitur upload gambar Program (Add Image Field, Build File Upload,
 * Add File Validation, Display Uploaded Image).
 *
 * Jalankan server dulu:   php -S localhost:8000 router.php
 * Lalu di terminal lain:  php tests/upload_test.php [http://localhost:8000]
 * Butuh ekstensi PHP curl dan gd/fileinfo bawaan.
 */
$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$lulus = $gagal = 0;
$jar = tempnam(sys_get_temp_dir(), 'jar');

function cek(string $nama, bool $ok, string $info = ''): void
{
    global $lulus, $gagal;
    $ok ? $lulus++ : $gagal++;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $nama . ($info !== '' ? "  -> $info" : '') . "\n";
}

function http(string $method, string $url, $body = null, array $headers = []): array
{
    global $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 20,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $res = curl_exec($ch);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $r = ['status' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'headers' => substr($res, 0, $hs), 'body' => substr($res, $hs)];
    curl_close($ch);
    return $r;
}

/** is_file tanpa cache (file diubah oleh proses server, bukan proses tes ini). */
function berkas(string $path): bool
{
    clearstatcache();
    return is_file($path);
}

function token(string $html): string
{
    preg_match('/name="_token" value="([^"]+)"/', $html, $m);
    return $m[1] ?? '';
}

// File uji
$tmp = sys_get_temp_dir();
$png = $tmp . '/uji.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$txt = $tmp . '/uji.txt';        file_put_contents($txt, 'bukan gambar');
$palsu = $tmp . '/palsu.jpg';    file_put_contents($palsu, 'ini teks tapi berekstensi jpg');
$besar = $tmp . '/besar.png';    file_put_contents($besar, file_get_contents($png) . str_repeat('A', 2048 * 1024 + 10));   // > 2048 KB
$pas = $tmp . '/pas.png';        file_put_contents($pas, file_get_contents($png) . str_repeat('A', 2048 * 1024 - filesize($png)));   // tepat 2048 KB
$sangatBesar = $tmp . '/sangat.png'; file_put_contents($sangatBesar, file_get_contents($png) . str_repeat('A', 9 * 1024 * 1024));  // > post_max_size 8M

function kirimForm(string $base, array $fields, ?string $file, string $path = '/programs', string $method = 'POST'): array
{
    $form = http('GET', $base . ($path === '/programs' ? '/programs/create' : $path . '/edit'));
    $f = ['_token' => token($form['body'])] + $fields;
    if ($method !== 'POST') {
        $f['_method'] = $method;
    }
    if ($file !== null) {
        $f['image'] = new CURLFile($file, null, basename($file));
    }
    return http('POST', $base . $path, $f);
}

function errorForm(string $base): string
{
    $r = http('GET', $base . '/programs/create');   // error flash tampil di halaman form berikutnya
    return html_entity_decode(strip_tags($r['body']));
}

echo "\n== 1. Add Image Field (migration) ==\n";
require __DIR__ . '/../app/bootstrap.php';
$kolom = array_column(App\Database\Connection::get()->query('PRAGMA table_info(programs)')->fetchAll(), 'name');
cek('Kolom `image` ada di tabel programs', in_array('image', $kolom, true));
$cekMigrasi = App\Database\Connection::get()->query("SELECT COUNT(*) FROM migrations WHERE migration LIKE '%add_image_to_programs%'")->fetchColumn();
cek('Migration tercatat', (int) $cekMigrasi === 1);

echo "\n== 2. Form menerima input file ==\n";
$form = http('GET', "$base/programs/create");
cek('Form punya enctype multipart/form-data', strpos($form['body'], 'enctype="multipart/form-data"') !== false);
cek('Form punya input file name="image"', (bool) preg_match('/<input type="file"[^>]*name="image"/', $form['body']));

echo "\n== 3. Validasi file ==\n";
$r = kirimForm($base, ['nama' => 'Tanpa File', 'deskripsi' => 'x'], null);
cek('Tanpa file -> ditolak (redirect balik)', $r['status'] === 302);
cek('Pesan "Gambar wajib dipilih" tampil', strpos(errorForm($base), 'Gambar wajib dipilih') !== false);

$r = kirimForm($base, ['nama' => 'Txt', 'deskripsi' => 'x'], $txt);
cek('File .txt -> ditolak', $r['status'] === 302);
cek('Pesan "bukan gambar" tampil', strpos(errorForm($base), 'bukan gambar') !== false);

$r = kirimForm($base, ['nama' => 'Palsu', 'deskripsi' => 'x'], $palsu);
cek('Teks berekstensi .jpg -> ditolak (cek isi file)', $r['status'] === 302 && strpos(errorForm($base), 'bukan gambar') !== false);

$r = kirimForm($base, ['nama' => 'Besar', 'deskripsi' => 'x'], $besar);
cek('Gambar > 2048 KB -> ditolak', $r['status'] === 302);
cek('Pesan ukuran maksimal 2 MB tampil', strpos(errorForm($base), 'Maksimal 2 MB') !== false);

$r = kirimForm($base, ['nama' => 'Sangat Besar', 'deskripsi' => 'x'], $sangatBesar);
cek('File > post_max_size -> ditolak dengan pesan ukuran (bukan 419)', $r['status'] === 302 && strpos(errorForm($base), 'Maksimal 2 MB') !== false, 'status ' . $r['status']);

$daftar = http('GET', "$base/programs")['body'];
cek('Tidak ada program ditolak yang tersimpan', strpos($daftar, 'Tanpa File') === false && strpos($daftar, '>Besar<') === false && strpos($daftar, 'Palsu') === false);

echo "\n== 4. Simpan, path di database, dan tampil ==\n";
$r = kirimForm($base, ['nama' => 'Dengan Gambar', 'deskripsi' => 'ok'], $png);
cek('Upload PNG valid -> sukses (redirect ke /programs)', $r['status'] === 302 && strpos($r['headers'], 'programs') !== false);
$baris = App\Database\Connection::get()->query("SELECT * FROM programs WHERE nama='Dengan Gambar' ORDER BY id DESC LIMIT 1")->fetch();
cek('Path tersimpan di database', (bool) preg_match('#^programs/[0-9a-f]{32}\.png$#', (string) $baris['image']), (string) $baris['image']);
cek('File tersimpan di storage/app/public', berkas(__DIR__ . '/../storage/app/public/' . $baris['image']));
$id = (int) $baris['id'];

$daftar = http('GET', "$base/programs")['body'];
cek('Halaman program menampilkan <img> dari path DB', strpos($daftar, 'storage/' . $baris['image']) !== false);
$img = http('GET', "$base/storage/" . $baris['image']);
cek('URL publik gambar -> 200 image/png', $img['status'] === 200 && stripos($img['headers'], 'Content-Type: image/png') !== false);
cek('Isi gambar sama dengan yang diunggah', $img['body'] === file_get_contents($png));
$trav = http('GET', "$base/storage/%2e%2e/config/database.php");
cek('Path traversal tidak membocorkan file', strpos($trav['body'], 'DB_CONNECTION') === false);
$trav2 = http('GET', "$base/storage/programs/..%2F..%2Fconfig%2Fdatabase.php");
cek('Path traversal lewat %2F tidak membocorkan file', strpos($trav2['body'], 'DB_CONNECTION') === false);
cek('Akses langsung folder storage/app diblokir', http('GET', "$base/storage/app/public/" . $baris['image'])['status'] !== 200);
cek('File bukan gambar di /storage -> 404', http('GET', "$base/storage/programs/.gitkeep")['status'] === 404);

$r = kirimForm($base, ['nama' => 'Tepat 2048', 'deskripsi' => 'ok'], $pas);
cek('Gambar tepat 2048 KB -> diterima (batas inklusif)', $r['status'] === 302 && App\Database\Connection::get()->query("SELECT COUNT(*) FROM programs WHERE nama='Tepat 2048'")->fetchColumn() == 1);

echo "\n== 5. CRUD lama tetap berjalan ==\n";
$lama = $baris['image'];
$r = kirimForm($base, ['nama' => 'Ubah Nama', 'deskripsi' => 'baru'], null, "/programs/$id", 'PUT');
$b2 = App\Database\Connection::get()->query("SELECT * FROM programs WHERE id=$id")->fetch();
cek('Edit tanpa file baru -> nama berubah, gambar lama dipertahankan', $b2['nama'] === 'Ubah Nama' && $b2['image'] === $lama);

$r = kirimForm($base, ['nama' => 'Ubah Nama', 'deskripsi' => 'baru'], $png, "/programs/$id", 'PUT');
$b3 = App\Database\Connection::get()->query("SELECT * FROM programs WHERE id=$id")->fetch();
cek('Edit dengan gambar baru -> path diganti', $b3['image'] !== $lama && berkas(__DIR__ . '/../storage/app/public/' . $b3['image']));
cek('File gambar lama dihapus dari storage', !berkas(__DIR__ . '/../storage/app/public/' . $lama));

$r = kirimForm($base, ['nama' => 'Edit Txt', 'deskripsi' => 'x'], $txt, "/programs/$id", 'PUT');
$b4 = App\Database\Connection::get()->query("SELECT * FROM programs WHERE id=$id")->fetch();
cek('Edit dengan file .txt -> ditolak, data tidak berubah', $b4['nama'] === 'Ubah Nama' && $b4['image'] === $b3['image']);

$form = http('GET', "$base/programs");
$hapus = http('POST', "$base/programs/$id", ['_token' => token($form['body']), '_method' => 'DELETE']);
cek('Hapus -> baris hilang', App\Database\Connection::get()->query("SELECT COUNT(*) FROM programs WHERE id=$id")->fetchColumn() == 0);
cek('Hapus -> file gambar ikut terhapus', !berkas(__DIR__ . '/../storage/app/public/' . $b3['image']), 'status hapus ' . $hapus['status'] . ', file ' . $b3['image']);

echo "\n== 6. API ==\n";
$login = json_decode(http('POST', "$base/api/login", json_encode(['email' => 'user@example.com', 'password' => 'password']), ['Content-Type: application/json', 'Accept: application/json'])['body'], true);
$auth = ['Authorization: Bearer ' . ($login['access_token'] ?? ''), 'Accept: application/json'];
$r = http('POST', "$base/api/programs", ['nama' => 'API Img', 'deskripsi' => 'x', 'image' => new CURLFile($png, null, 'a.png')], $auth);
$j = json_decode($r['body'], true);
cek('API multipart + gambar -> 201 dengan image & image_url', $r['status'] === 201 && !empty($j['data']['image']) && strpos($j['data']['image_url'] ?? '', '/storage/programs/') !== false);
$r = http('POST', "$base/api/programs", ['nama' => 'API Txt', 'deskripsi' => 'x', 'image' => new CURLFile($txt, null, 'a.txt')], $auth);
$j = json_decode($r['body'], true);
cek('API file .txt -> 422 dengan errors.image', $r['status'] === 422 && isset($j['errors']['image']));
if (!empty($j2 = json_decode(http('GET', "$base/api/programs", null, $auth)['body'], true)['data'])) {
    foreach ($j2 as $p) {
        if (in_array($p['nama'], ['API Img', 'Dengan Gambar', 'Tepat 2048'], true)) {
            http('DELETE', "$base/api/programs/{$p['id']}", null, $auth);
        }
    }
}

foreach ([$png, $txt, $palsu, $besar, $pas, $sangatBesar, $jar] as $f) {
    @unlink($f);
}
echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal ? 1 : 0);
