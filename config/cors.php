<?php
/**
 * config/cors.php : pengaturan CORS (Cross-Origin Resource Sharing).
 *
 * Frontend (http://localhost:3000) dan API (http://localhost:8000) beda origin (beda port),
 * jadi browser hanya mau meneruskan response API ke JavaScript kalau server menjawab dengan
 * header Access-Control-Allow-Origin yang cocok. Aturan di bawah dibaca oleh
 * app/Http/Middleware/CorsMiddleware.php.
 *
 * Untuk origin lain (mis. domain produksi) tanpa mengubah file ini, set environment variable
 * CORS_ALLOWED_ORIGINS dengan daftar dipisah koma, contoh:
 *   CORS_ALLOWED_ORIGINS="http://localhost:3000,https://preloved.example.com"
 */
$origins = array_values(array_filter(array_map('trim', explode(',', (string) getenv('CORS_ALLOWED_ORIGINS')))));

return [
    // URL yang diberi header CORS (pola fnmatch, relatif terhadap folder project).
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    // Hanya origin di daftar ini yang boleh membaca response API. Cocok persis (skema + host + port).
<<<<<<< HEAD
    'allowed_origins' => $origins ?: [
        'http://localhost:3000',
=======
    // localhost dan 127.0.0.1 diperlakukan sebagai origin berbeda oleh browser.
    'allowed_origins' => $origins ?: [
        'http://localhost:3000',
        'http://127.0.0.1:3000',
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    ],

    // Header yang boleh dikirim frontend. Authorization dibutuhkan untuk JWT (Bearer token).
    'allowed_headers' => ['Content-Type', 'Authorization', 'Accept', 'X-Requested-With'],

    // Header response tambahan yang boleh dibaca JavaScript (kosong = tidak ada).
    'exposed_headers' => [],

    // Lama (detik) browser boleh menyimpan hasil preflight sehingga tidak perlu OPTIONS berulang.
    'max_age' => 600,

    // JWT dikirim lewat header Authorization, bukan cookie, jadi credentials tidak diperlukan.
    'supports_credentials' => false,
];
