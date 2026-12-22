<?php
/**
 * routes/api.php : RESTful API (JSON). Semua URL otomatis diawali /api.
 *
 * PUBLIK (tanpa token):
 *   POST           /api/register       -> AuthController::register
 *   POST           /api/login           -> AuthController::login   (Task 01: JWT Login)
 *
 * DILINDUNGI JWT (header "Authorization: Bearer <token>") (Task 02):
 *   GET            /api/programs        -> index
 *   POST           /api/programs        -> store
 *   GET            /api/programs/{id}   -> show
 *   PUT | PATCH    /api/programs/{id}   -> update
 *   DELETE         /api/programs/{id}   -> destroy
 *
 * Barang bekas (data utama Preloved.U), juga dilindungi JWT:
 *   GET|POST       /api/barang          -> BarangApiController index | store
 *   GET|PUT|PATCH|DELETE /api/barang/{id} -> show | update | destroy
 */
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangApiController;
use App\Http\Controllers\ProgramController;

Route::middleware('rate.limit')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
    Route::post('register', [AuthController::class, 'register']);
});

Route::middleware('auth.jwt')->group(function () {
    Route::apiResource('programs', ProgramController::class);
    Route::apiResource('barang', BarangApiController::class);
});
