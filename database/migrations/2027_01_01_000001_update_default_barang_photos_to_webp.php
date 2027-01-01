<?php
/**
 * Ganti path foto bawaan barang ke aset WebP yang sudah dioptimalkan.
 */
return [
    'up' => function (PDO $pdo, string $driver): void {
        $pemetaan = [
            'img/buku 1.jpg'   => 'img/buku-1.webp',
            'img/PASFOT.jpeg'  => 'img/pasfot.webp',
            'img/mouse.jpg'    => 'img/mouse.webp',
            'img/rakbuku.jpg'  => 'img/rakbuku.webp',
            'img/MejaLipat.jpg' => 'img/mejalipat.webp',
        ];
        $stmt = $pdo->prepare('UPDATE barang SET foto = ? WHERE foto = ?');
        foreach ($pemetaan as $lama => $baru) {
            $stmt->execute([$baru, $lama]);
        }
    },
    'down' => function (PDO $pdo, string $driver): void {
        $pemetaan = [
            'img/buku-1.webp'    => 'img/buku 1.jpg',
            'img/pasfot.webp'    => 'img/PASFOT.jpeg',
            'img/mouse.webp'     => 'img/mouse.jpg',
            'img/rakbuku.webp'   => 'img/rakbuku.jpg',
            'img/mejalipat.webp' => 'img/MejaLipat.jpg',
        ];
        $stmt = $pdo->prepare('UPDATE barang SET foto = ? WHERE foto = ?');
        foreach ($pemetaan as $webp => $lama) {
            $stmt->execute([$lama, $webp]);
        }
    },
];
