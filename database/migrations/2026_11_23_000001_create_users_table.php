<?php
/**
 * Migration: tabel `users` untuk login JWT (id, name, email, password, created_at)
 * + 1 akun contoh sesuai contoh request Task 01: user@example.com / password
 * Password disimpan sebagai hash (password_hash), tidak pernah sebagai teks asli.
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $id = $driver === 'mysql'
            ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id $id,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(191) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($jumlah === 0) {
            $isi = $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)');
            $isi->execute(['Mahasiswa Preloved', 'user@example.com', password_hash('password', PASSWORD_DEFAULT)]);
        }
    },
    'down' => function (PDO $pdo, string $driver): void {
        $pdo->exec('DROP TABLE IF EXISTS users');
    },
];
