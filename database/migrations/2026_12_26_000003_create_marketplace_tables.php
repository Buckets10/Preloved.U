<?php
/**
 * Migration: tabel marketplace.
 *   percakapan + pesan   -> direct message pembeli <-> penjual (satu percakapan per barang per pembeli)
 *   pesanan + pesanan_item -> pesanan pembeli ke penjual (menunggu -> dikonfirmasi -> selesai | dibatalkan)
 *   pengeluaran          -> biaya yang dicatat penjual (untuk laba bersih dan CAC di dasbor)
 *   ulasan               -> rating 1-5 dari pembeli untuk penjual (hanya dari pesanan yang selesai, 1 ulasan per pesanan)
 * Semua waktu = UTC (lihat App\Support\Waktu).
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $id = $driver === 'mysql'
            ? 'INT UNSIGNED AUTO_INCREMENT PRIMARY KEY'
            : 'INTEGER PRIMARY KEY AUTOINCREMENT';

        $pdo->exec("CREATE TABLE IF NOT EXISTS percakapan (
            id $id,
            barang_id INTEGER NOT NULL,
            pembeli_id INTEGER NOT NULL,
            penjual_id INTEGER NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE (barang_id, pembeli_id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pesan (
            id $id,
            percakapan_id INTEGER NOT NULL,
            pengirim_id INTEGER NOT NULL,
            isi TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            dibaca_at DATETIME NULL
        )");
        $pdo->exec('CREATE INDEX idx_pesan_percakapan ON pesan (percakapan_id, id)');

        $pdo->exec("CREATE TABLE IF NOT EXISTS pesanan (
            id $id,
            pembeli_id INTEGER NOT NULL,
            penjual_id INTEGER NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'menunggu',
            total INTEGER NOT NULL DEFAULT 0,
            catatan VARCHAR(300) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            selesai_at DATETIME NULL
        )");
        $pdo->exec('CREATE INDEX idx_pesanan_penjual ON pesanan (penjual_id, status)');
        $pdo->exec('CREATE INDEX idx_pesanan_pembeli ON pesanan (pembeli_id)');

        $pdo->exec("CREATE TABLE IF NOT EXISTS pesanan_item (
            id $id,
            pesanan_id INTEGER NOT NULL,
            barang_id INTEGER NOT NULL,
            nama VARCHAR(100) NOT NULL,
            harga INTEGER NOT NULL,
            qty INTEGER NOT NULL DEFAULT 1
        )");
        $pdo->exec('CREATE INDEX idx_pesanan_item_pesanan ON pesanan_item (pesanan_id)');

        $pdo->exec("CREATE TABLE IF NOT EXISTS pengeluaran (
            id $id,
            penjual_id INTEGER NOT NULL,
            jenis VARCHAR(20) NOT NULL,
            jumlah INTEGER NOT NULL,
            catatan VARCHAR(200) NOT NULL DEFAULT '',
            tanggal DATE NOT NULL,
            created_at DATETIME NOT NULL
        )");
        $pdo->exec('CREATE INDEX idx_pengeluaran_penjual ON pengeluaran (penjual_id, tanggal)');

        $pdo->exec("CREATE TABLE IF NOT EXISTS ulasan (
            id $id,
            pesanan_id INTEGER NOT NULL UNIQUE,
            pembeli_id INTEGER NOT NULL,
            penjual_id INTEGER NOT NULL,
            bintang INTEGER NOT NULL,
            komentar VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL
        )");
        $pdo->exec('CREATE INDEX idx_ulasan_penjual ON ulasan (penjual_id)');
    },
    'down' => function (PDO $pdo, string $driver): void {
        foreach (['ulasan', 'pengeluaran', 'pesanan_item', 'pesanan', 'pesan', 'percakapan'] as $t) {
            $pdo->exec("DROP TABLE IF EXISTS $t");
        }
    },
];
