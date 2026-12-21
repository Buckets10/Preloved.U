<?php
/**
 * routes/web.php : halaman web (HTML) dan file SEO.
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
Route::get('storage/{folder}/{file}', [StorageController::class, 'show']);

// URL rapi untuk filter kategori (menggantikan index.php?kategori=buku)
Route::get('kategori/{kode}', [KategoriController::class, 'show']);

// SEO: robots.txt dan sitemap.xml
Route::get('robots.txt', [SeoController::class, 'robots']);
Route::get('sitemap.xml', [SeoController::class, 'sitemap']);
