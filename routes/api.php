<?php
/**
 * routes/api.php : RESTful API (JSON). Semua URL otomatis diawali /api.
 *
 * PUBLIK (tanpa token):
 *   POST /api/register                   -> AuthController::register  (peran: pembeli | penjual)
 *   POST /api/login                      -> AuthController::login     (Task 01: JWT Login; "role" opsional memilih pintu masuk)
 *   GET  /api/penjual/{id}/ulasan        -> rating dan ulasan penjual
 *
 * DILINDUNGI JWT (header "Authorization: Bearer <token>"):
 *   GET  /api/me
 *   /api/percakapan, /api/pesan/...      -> direct message pembeli <-> penjual (PesanController)
 *   /api/negosiasi/...                   -> negosiasi harga dua arah (NegosiasiController)
 *   PATCH /api/pesanan/{id}/status       -> ubah status pesanan (penjual/pembeli sesuai alur)
 *
 * KHUSUS PEMBELI:  POST|GET /api/pesanan, POST /api/pesanan/{id}/ulasan
 * KHUSUS PENJUAL:  /api/barang (CRUD, hanya barang miliknya), /api/penjual/dasbor, /api/penjual/barang, /api/penjual/pesanan, /api/penjual/pengeluaran
 */
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangApiController;
use App\Http\Controllers\NegosiasiController;
use App\Http\Controllers\PenjualController;
use App\Http\Controllers\PesanController;
use App\Http\Controllers\PesananController;
use App\Http\Controllers\UlasanController;
use App\Http\Controllers\ProgramController;
use App\Http\Middleware\RateLimitMiddleware;

Route::middleware(RateLimitMiddleware::class)->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
});
Route::get('penjual/{id}/ulasan', [UlasanController::class, 'ringkasan']);

Route::middleware('auth.jwt')->group(function () {
    Route::get('me', [AuthController::class, 'me']);
    Route::apiResource('programs', ProgramController::class);


    // Direct message (pembeli dan penjual)
    Route::get('percakapan', [PesanController::class, 'index']);
    Route::post('percakapan', [PesanController::class, 'store']);
    Route::get('percakapan/{id}', [PesanController::class, 'show']);
    Route::post('percakapan/{id}/pesan', [PesanController::class, 'kirim']);
    Route::get('pesan/belum-dibaca', [PesanController::class, 'belumDibaca']);

    // Negosiasi harga dua arah (hak tiap langkah diperiksa di NegosiasiService)
    Route::get('negosiasi/belum-dibaca', [NegosiasiController::class, 'belumDibaca']);
    Route::get('negosiasi', [NegosiasiController::class, 'index']);
    Route::post('negosiasi', [NegosiasiController::class, 'store']);
    Route::get('negosiasi/{id}', [NegosiasiController::class, 'show']);
    Route::post('negosiasi/{id}/tawar', [NegosiasiController::class, 'tawar']);
    Route::post('negosiasi/{id}/terima', [NegosiasiController::class, 'terima']);
    Route::post('negosiasi/{id}/tolak', [NegosiasiController::class, 'tolak']);
    Route::post('negosiasi/{id}/hentikan', [NegosiasiController::class, 'hentikan']);

    // Status pesanan (alur dan hak ubah diperiksa di controller)
    Route::patch('pesanan/{id}/status', [PesananController::class, 'ubahStatus']);
});

Route::middleware(['auth.jwt', 'peran.pembeli'])->group(function () {
    Route::post('pesanan', [PesananController::class, 'store']);
    Route::get('pesanan', [PesananController::class, 'index']);
    Route::post('pesanan/{id}/ulasan', [UlasanController::class, 'store']);
});

Route::middleware(['auth.jwt', 'peran.penjual'])->group(function () {
    // Satu penjual = satu toko: hanya barang milik sendiri yang bisa dilihat dan dikelola.
    Route::apiResource('barang', BarangApiController::class);
    Route::get('penjual/dasbor', [PenjualController::class, 'dasbor']);
    Route::get('penjual/barang', [PenjualController::class, 'barang']);
    Route::get('penjual/pesanan', [PesananController::class, 'penjual']);
    Route::get('penjual/pengeluaran', [PenjualController::class, 'pengeluaran']);
    Route::post('penjual/pengeluaran', [PenjualController::class, 'catatPengeluaran']);
    Route::delete('penjual/pengeluaran/{id}', [PenjualController::class, 'hapusPengeluaran']);
});
