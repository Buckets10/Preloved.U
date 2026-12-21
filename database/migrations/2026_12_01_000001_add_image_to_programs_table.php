<?php
/**
 * Migration: menambah kolom `image` pada tabel `programs`.
 * Kolom menyimpan PATH relatif file di storage (mis. "programs/ab12cd34.jpg"),
 * bukan file gambarnya. NULL = program belum punya gambar (data lama tetap valid).
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        // Aman dijalankan ulang: lewati kalau kolom sudah ada.
        if ($driver === 'mysql') {
            $ada = (bool) $pdo->query("SHOW COLUMNS FROM programs LIKE 'image'")->fetch();
        } else {
            $ada = false;
            foreach ($pdo->query('PRAGMA table_info(programs)')->fetchAll() as $kolom) {
                if ($kolom['name'] === 'image') {
                    $ada = true;
                    break;
                }
            }
        }

        if (!$ada) {
            $pdo->exec('ALTER TABLE programs ADD COLUMN image VARCHAR(255) NULL');
        }
    },
    'down' => function (PDO $pdo, string $driver): void {
        $pdo->exec('ALTER TABLE programs DROP COLUMN image');
    },
];
