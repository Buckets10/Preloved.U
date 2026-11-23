<?php
/**
 * config/auth.php : pengaturan JWT (JSON Web Token).
 * Untuk produksi WAJIB set environment variable JWT_SECRET dengan string acak panjang (min. 32 karakter).
 */
return [
    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'preloved-u-dev-secret-ganti-di-produksi-0123456789',
        'ttl'    => (int) (getenv('JWT_TTL') ?: 3600),   // masa berlaku token (detik), default 60 menit
        'issuer' => 'preloved.u',
    ],
];
