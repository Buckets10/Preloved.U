<?php
/**
 * Migration: tabel barang mendapat pemilik (`user_id` = penjual) dan `stok`.
 * Barang yang sudah ada dimiliki akun pertama (akun contoh), supaya langsung punya penjual.
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $pdo->exec('ALTER TABLE barang ADD COLUMN user_id INTEGER NULL');
        $pdo->exec('ALTER TABLE barang ADD COLUMN stok INTEGER NOT NULL DEFAULT 1');
        $pdo->exec('UPDATE barang SET user_id = (SELECT MIN(id) FROM users) WHERE user_id IS NULL');
    },
    'down' => function (PDO $pdo, string $driver): void {
    },
];
