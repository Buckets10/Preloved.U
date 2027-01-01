<?php
/**
 * Migration: kolom `role` pada tabel users -> "pembeli" atau "penjual".
 * Pembeli dan penjual punya pintu masuk (login) sendiri. Akun yang sudah ada sebelum migrasi ini
 * (akun contoh user@example.com yang mengelola barang lewat API) dijadikan penjual.
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'pembeli'");
        $pdo->exec("UPDATE users SET role = 'penjual'");
    },
    'down' => function (PDO $pdo, string $driver): void {
        // SQLite lama tidak mendukung DROP COLUMN; cukup dibiarkan.
    },
];
