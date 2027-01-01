<?php
/**
 * Migration: tabel `barang` (barang bekas yang dijual di Preloved.U).
 * Kolom mengikuti data di barang.json: nama, harga, kategori, status, wa, merk, ukuran, kondisi, deskripsi, foto.
 * `foto` berisi path relatif: "img/xxx.jpg" (foto bawaan di folder img) atau "barang/xxx.jpg" (hasil upload di storage).
 * Jika tabel masih kosong, diisi otomatis dari barang.json supaya data awal sama dengan halaman utama.
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $id = $driver === 'mysql'
            ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        $pdo->exec("CREATE TABLE IF NOT EXISTS barang (
            id $id,
            nama VARCHAR(100) NOT NULL,
            harga INT NOT NULL DEFAULT 0,
            kategori VARCHAR(30) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'tersedia',
            wa VARCHAR(20) NOT NULL,
            merk VARCHAR(100) NOT NULL DEFAULT '-',
            ukuran VARCHAR(100) NOT NULL DEFAULT '-',
            kondisi VARCHAR(50) NOT NULL DEFAULT 'Bagus',
            deskripsi TEXT NOT NULL,
            foto VARCHAR(255) NULL
        )");

        $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM barang')->fetchColumn();
        $berkas = base_path('barang.json');
        if ($jumlah > 0 || !is_file($berkas)) {
            return;
        }

        $data = json_decode((string) file_get_contents($berkas), true);
        if (!is_array($data)) {
            return;
        }

        $isi = $pdo->prepare('INSERT INTO barang (nama, harga, kategori, status, wa, merk, ukuran, kondisi, deskripsi, foto)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($data as $b) {
            $isi->execute([
                (string) ($b['nama'] ?? ''),
                (int) ($b['harga'] ?? 0),
                (string) ($b['kategori'] ?? 'buku'),
                (string) ($b['status'] ?? 'tersedia'),
                (string) ($b['wa'] ?? ''),
                (string) ($b['merk'] ?? '-'),
                (string) ($b['ukuran'] ?? '-'),
                (string) ($b['kondisi'] ?? 'Bagus'),
                (string) ($b['deskripsi'] ?? ''),
                ($b['foto'] ?? '') !== '' ? (string) $b['foto'] : null,
            ]);
        }
    },
    'down' => function (PDO $pdo, string $driver): void {
        $pdo->exec('DROP TABLE IF EXISTS barang');
    },
];
