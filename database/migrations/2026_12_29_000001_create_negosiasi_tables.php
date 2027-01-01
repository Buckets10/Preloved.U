<?php
/**
 * Migration: negosiasi harga dua arah pembeli <-> penjual untuk barang berstatus "nego".
 *   negosiasi          satu negosiasi = satu barang + satu pembeli (+ penjual pemilik barang saat itu)
 *   negosiasi_riwayat  setiap tawaran/tawaran balik/persetujuan/penolakan tercatat (siapa, kapan, harga)
 *
 * status: menunggu_penjual | menunggu_pembeli | disepakati | ditolak | berakhir | kedaluwarsa
 * harga_terakhir = harga pada tawaran terakhir (milik pihak yang menunggu respons). harga_final hanya terisi
 * saat disepakati. dilihat_* = id riwayat terakhir yang sudah dilihat tiap pihak (dasar notifikasi "belum dibaca").
 * Semua waktu UTC (App\Support\Waktu).
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $id = $driver === 'mysql'
            ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        $pdo->exec("CREATE TABLE IF NOT EXISTS negosiasi (
            id $id,
            barang_id INTEGER NOT NULL,
            pembeli_id INTEGER NOT NULL,
            penjual_id INTEGER NOT NULL,
            harga_awal INTEGER NOT NULL,
            harga_terakhir INTEGER NOT NULL,
            harga_final INTEGER NULL,
            status VARCHAR(20) NOT NULL,
            expires_at DATETIME NOT NULL,
            berlaku_sampai DATETIME NULL,
            dipakai_pesanan_id INTEGER NULL,
            dilihat_pembeli INTEGER NOT NULL DEFAULT 0,
            dilihat_penjual INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )");
        $pdo->exec('CREATE INDEX idx_nego_barang_pembeli ON negosiasi (barang_id, pembeli_id)');
        $pdo->exec('CREATE INDEX idx_nego_penjual ON negosiasi (penjual_id, status)');
        $pdo->exec('CREATE INDEX idx_nego_pembeli ON negosiasi (pembeli_id, status)');

        $pdo->exec("CREATE TABLE IF NOT EXISTS negosiasi_riwayat (
            id $id,
            negosiasi_id INTEGER NOT NULL,
            pelaku_id INTEGER NULL,
            peran VARCHAR(10) NOT NULL,
            aksi VARCHAR(20) NOT NULL,
            harga INTEGER NULL,
            created_at DATETIME NOT NULL
        )");
        $pdo->exec('CREATE INDEX idx_nego_riwayat ON negosiasi_riwayat (negosiasi_id, id)');
    },
    'down' => function (PDO $pdo, string $driver): void {
        $pdo->exec('DROP TABLE IF EXISTS negosiasi_riwayat');
        $pdo->exec('DROP TABLE IF EXISTS negosiasi');
    },
];
