<?php
/**
 * routes/web.php : halaman web CRUD Program (HTML).
 * Menghasilkan: GET /programs, /programs/create, POST /programs,
 *               GET /programs/{id}/edit, PUT/PATCH /programs/{id}, DELETE /programs/{id}
 *               GET /storage/{folder}/{file}  (menampilkan gambar yang diunggah)
 */
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\StorageController;

Route::resource('programs', ProgramController::class, ['except' => ['show']]);

// URL publik file upload: GET /storage/programs/<nama-file>.jpg  (file asli di storage/app/public/)
Route::get('storage/{folder}/{file}', [StorageController::class, 'show']);
