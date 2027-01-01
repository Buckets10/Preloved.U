<?php
/**
 * routes/web.php : halaman web (HTML) dan file SEO.
<<<<<<< HEAD
 * Menghasilkan: GET /storage/{folder}/{file}  (menampilkan gambar barang yang diunggah)
 *               GET /kategori/{kode}          (URL rapi filter kategori, mis. /kategori/buku)
 *               GET /barang/{id}-{slug}       (detail barang), GET /keranjang
 *               GET /robots.txt, /sitemap.xml (SEO)
 */
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\TokoController;

// URL publik file upload: GET /storage/barang/<nama-file>.jpg  (file asli di storage/app/public/)
=======
 * Menghasilkan: GET /programs, /programs/create, POST /programs,
 *               GET /programs/{id}/edit, PUT/PATCH /programs/{id}, DELETE /programs/{id}
 *               GET /storage/{folder}/{file}  (menampilkan gambar yang diunggah)
 *               GET /kategori/{kode}          (URL rapi filter kategori, mis. /kategori/buku)
 *               GET /robots.txt, /sitemap.xml (SEO)
 */
use App\Http\Controllers\KategoriController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\StorageController;

Route::resource('programs', ProgramController::class, ['except' => ['show']]);

// URL publik file upload: GET /storage/programs/<nama-file>.jpg  (file asli di storage/app/public/)
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
Route::get('storage/{folder}/{file}', [StorageController::class, 'show']);

// URL rapi untuk filter kategori (menggantikan index.php?kategori=buku)
Route::get('kategori/{kode}', [KategoriController::class, 'show']);

<<<<<<< HEAD
// Detail barang dan keranjang belanja
Route::get('barang/{slug}', [TokoController::class, 'produk']);
Route::get('keranjang', [TokoController::class, 'keranjang']);
Route::get('pesan', [TokoController::class, 'pesan']);        // kotak pesan pembeli (DM)
Route::get('pesanan', [TokoController::class, 'pesanan']);    // pesanan pembeli + rating
Route::get('negosiasi', [TokoController::class, 'negosiasi']); // negosiasi harga pembeli
Route::get('penjual', [TokoController::class, 'penjual']);    // portal penjual: login terpisah + dasbor

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
// SEO: robots.txt dan sitemap.xml
Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('sitemap.xml', [SeoController::class, 'sitemap']);
