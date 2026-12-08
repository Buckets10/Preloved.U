<?php
// index.php = pintu masuk (front controller).
// 1) Request ke /programs dan /api/programs diarahkan oleh Route ke ProgramController.
// 2) Selain itu (halaman utama marketplace) tetap dilayani BarangController.
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/Controller/BarangController.php';

Route::muat(__DIR__ . '/routes/web.php');
Route::muat(__DIR__ . '/routes/api.php', true);

// CORS: jawab preflight (OPTIONS) dan beri header izin sebelum request diteruskan ke Route/JWT.
$cors = (new \App\Http\Middleware\CorsMiddleware())->handle(request());
if ($cors instanceof \App\Http\Response) {
    $cors->send();
    exit;
}

if (Route::dispatch(request())) {
    exit;
}

(new BarangController())->index();
