<?php
// index.php = pintu masuk (front controller).
<<<<<<< HEAD
// 1) Request ke /api/... dan halaman toko (/keranjang, /penjual, dst.) diarahkan oleh Route ke controller-nya.
=======
// 1) Request ke /programs dan /api/programs diarahkan oleh Route ke ProgramController.
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
// 2) "/" (halaman utama marketplace) dilayani BarangController; "/kategori/{kode}" lewat KategoriController;
//    "/robots.txt" dan "/sitemap.xml" lewat SeoController (lihat routes/web.php).
// 3) URL lain yang tidak dikenal dijawab 404 (bukan menampilkan beranda) supaya tidak ada konten duplikat.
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

if (request()->path() !== '') {
    $beranda = e(url('') . '/');
    $html = '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
          . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
          . '<title>Halaman tidak ditemukan — Preloved.U</title>'
          . '<meta name="robots" content="noindex">'
          . '<link rel="stylesheet" href="' . e(url('style.css')) . '"></head><body>'
          . '<main style="max-width:600px;margin:80px auto;padding:0 24px;text-align:center">'
          . '<h1>404 — Halaman tidak ditemukan</h1><p>Alamat yang Anda buka tidak ada atau sudah dipindahkan.</p>'
          . '<p style="margin-top:20px"><a href="' . $beranda . '">Kembali ke beranda Preloved.U</a></p>'
          . '</main></body></html>';
    (new \App\Http\Response())->html($html, 404)->send();
    exit;
}

(new BarangController())->index();
