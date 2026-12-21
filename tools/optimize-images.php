<?php
/**
 * tools/optimize-images.php
 * Mengoptimalkan foto barang: perkecil (maks. lebar 800 px), ubah ke WebP, dan beri nama file rapi
 * (huruf kecil, tanpa spasi, mis. "img/buku 1.jpg" -> "img/buku-1.webp").
 *
 * Pemakaian (dari folder project):
 *   php tools/optimize-images.php            # simulasi: tampilkan rencana dan penghematan, tidak mengubah apa pun
 *   php tools/optimize-images.php --apply    # buat file .webp dan perbarui path "foto" di barang.json
 * Opsi: --max=800 (lebar maksimum px)   --quality=80 (1-100)
 *
 * Butuh ekstensi PHP GD dengan dukungan WebP. File gambar asli TIDAK dihapus.
 * Foto yang diunggah lewat form "Post Barang" (tersimpan di browser) tidak tercakup skrip ini.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan skrip ini lewat terminal.\n");
}

$apply = in_array('--apply', $argv, true);
$maks  = 800;
$mutu  = 80;
foreach ($argv as $arg) {
    if (preg_match('/^--max=(\d+)$/', $arg, $m))     { $maks = max(100, (int) $m[1]); }
    if (preg_match('/^--quality=(\d+)$/', $arg, $m)) { $mutu = min(100, max(1, (int) $m[1])); }
}

if (!extension_loaded('gd') || !function_exists('imagewebp')) {
    fwrite(STDERR, "Ekstensi GD dengan dukungan WebP belum aktif di PHP ini.\n");
    exit(1);
}

$akar     = dirname(__DIR__);
$fileJson = $akar . '/barang.json';
$mentah   = is_file($fileJson) ? (string) file_get_contents($fileJson) : '';
$daftar   = json_decode($mentah, true);
if (!is_array($daftar)) {
    fwrite(STDERR, "barang.json tidak ditemukan atau isinya rusak.\n");
    exit(1);
}

function slugNama(string $path): string
{
    $nama = strtolower(pathinfo($path, PATHINFO_FILENAME));
    $nama = trim((string) preg_replace('/[^a-z0-9]+/', '-', $nama), '-');
    return $nama !== '' ? $nama : 'foto';
}

/** Membuka gambar dan memutarnya sesuai EXIF (foto dari HP sering menyimpan orientasi di EXIF). */
function bukaGambar(string $file)
{
    $info = @getimagesize($file);
    if (!$info) {
        return null;
    }
    switch ($info[2]) {
        case IMAGETYPE_JPEG: $gambar = @imagecreatefromjpeg($file); break;
        case IMAGETYPE_PNG:  $gambar = @imagecreatefrompng($file);  break;
        case IMAGETYPE_GIF:  $gambar = @imagecreatefromgif($file);   break;
        default:             return null;
    }
    if (!$gambar) {
        return null;
    }
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $exif  = @exif_read_data($file);
        $sudut = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 1] ?? 0;
        if ($sudut !== 0 && ($putar = imagerotate($gambar, $sudut, 0))) {
            $gambar = $putar;
        }
    }
    if (!imageistruecolor($gambar)) {
        imagepalettetotruecolor($gambar);
    }
    imagealphablending($gambar, true);
    imagesavealpha($gambar, true);
    return $gambar;
}

$kb       = fn (int $byte): string => number_format($byte / 1024, 1, ',', '.') . ' KB';
$dipakai  = [];   // path tujuan => path sumber (mencegah dua foto berbeda menimpa file yang sama)
$pemetaan = [];   // path lama => path baru
$sebelum  = 0;
$sesudah  = 0;

echo ($apply ? "MODE APPLY" : "MODE SIMULASI (tambahkan --apply untuk menerapkan)") . " | lebar maks {$maks}px | kualitas {$mutu}\n\n";

foreach ($daftar as $item) {
    $foto = (string) ($item['foto'] ?? '');
    if ($foto === '' || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|/)#i', $foto)) {
        continue;
    }
    if (isset($pemetaan[$foto])) {
        continue;   // foto yang sama dipakai dua barang
    }

    $sumber = $akar . '/' . $foto;
    if (!is_file($sumber)) {
        echo "[LEWAT] {$foto}: file tidak ditemukan\n";
        continue;
    }
    if (strtolower(pathinfo($foto, PATHINFO_EXTENSION)) === 'webp') {
        echo "[LEWAT] {$foto}: sudah WebP\n";
        continue;
    }

    $gambar = bukaGambar($sumber);
    if (!$gambar) {
        echo "[LEWAT] {$foto}: format tidak didukung / tidak bisa dibaca\n";
        continue;
    }

    $folder = dirname($foto);
    $dasar  = slugNama($foto);
    $tujuan = $folder . '/' . $dasar . '.webp';
    for ($n = 2; isset($dipakai[$tujuan]) && $dipakai[$tujuan] !== $foto; $n++) {
        $tujuan = $folder . '/' . $dasar . '-' . $n . '.webp';
    }
    $dipakai[$tujuan] = $foto;

    $lebar  = imagesx($gambar);
    $tinggi = imagesy($gambar);
    if ($lebar > $maks) {
        $tinggiBaru = (int) round($tinggi * $maks / $lebar);
        $kecil = imagecreatetruecolor($maks, $tinggiBaru);
        imagealphablending($kecil, false);
        imagesavealpha($kecil, true);
        imagecopyresampled($kecil, $gambar, 0, 0, 0, 0, $maks, $tinggiBaru, $lebar, $tinggi);
        $gambar = $kecil;
        $lebar  = $maks;
        $tinggi = $tinggiBaru;
    }

    $sementara = (string) tempnam(sys_get_temp_dir(), 'img');
    imagewebp($gambar, $sementara, $mutu);
    $ukuranLama = (int) filesize($sumber);
    $ukuranBaru = (int) filesize($sementara);

    if ($apply) {
        copy($sementara, $akar . '/' . $tujuan);
    }
    unlink($sementara);

    $pemetaan[$foto] = $tujuan;
    $sebelum += $ukuranLama;
    $sesudah += $ukuranBaru;
    echo sprintf("[OK] %s -> %s  (%dx%d, %s -> %s)\n", $foto, $tujuan, $lebar, $tinggi, $kb($ukuranLama), $kb($ukuranBaru));
}

if (!$pemetaan) {
    echo "\nTidak ada foto yang perlu diproses.\n";
    exit(0);
}

echo sprintf("\nTotal: %s -> %s (hemat %s)\n", $kb($sebelum), $kb($sesudah), $kb(max(0, $sebelum - $sesudah)));

if (!$apply) {
    echo "Belum ada yang diubah. Jalankan ulang dengan --apply.\n";
    exit(0);
}

// Perbarui path di barang.json dengan penggantian teks langsung, supaya format/perataan file tetap utuh.
$baru = $mentah;
foreach ($pemetaan as $lama => $tujuan) {
    $baru = str_replace('"' . $lama . '"', '"' . $tujuan . '"', $baru);
    $baru = str_replace('"' . str_replace('/', '\/', $lama) . '"', '"' . $tujuan . '"', $baru);
}
if (!is_array(json_decode($baru, true))) {
    fwrite(STDERR, "Hasil penggantian bukan JSON valid; barang.json TIDAK diubah.\n");
    exit(1);
}
file_put_contents($fileJson, $baru);
echo "barang.json diperbarui. Cek hasilnya di browser, lalu commit file .webp dan barang.json.\n";
