<?php
namespace App\Http\Controllers;

use App\Models\ModelNotFoundException;

/**
 * TokoController: halaman toko selain daftar barang.
 *   GET /barang/{id}-{slug}  -> detail barang (URL ramah SEO)
 *   GET /keranjang           -> keranjang belanja
 * Tampilannya dirender BarangController (MVC lama), controller ini hanya menjembatani routing.
 */
class TokoController
{
    public function produk($slug)
    {
        require_once base_path('Controller/BarangController.php');

        if (!preg_match('/^(\d+)(?:-.*)?$/', (string) $slug, $m)) {
            throw new ModelNotFoundException('Barang tidak ditemukan.');
        }

        (new \BarangController())->detail((int) $m[1], (string) $slug);
        return null;
    }

    public function keranjang()
    {
        require_once base_path('Controller/BarangController.php');

        (new \BarangController())->keranjang();
        return null;
    }

    public function pesan()
    {
        require_once base_path('Controller/BarangController.php');
        (new \BarangController())->halamanAkun('pesan-page', 'Pesan', 'Percakapan dengan penjual di Preloved.U.');
        return null;
    }

    public function pesanan()
    {
        require_once base_path('Controller/BarangController.php');
        (new \BarangController())->halamanAkun('pesanan-page', 'Pesanan Saya', 'Pantau pesanan dan beri rating untuk penjual di Preloved.U.');
        return null;
    }

    public function negosiasi()
    {
        require_once base_path('Controller/BarangController.php');
        (new \BarangController())->halamanAkun('negosiasi-page', 'Negosiasi', 'Pantau tawar-menawar harga dengan penjual di Preloved.U.');
        return null;
    }

    public function penjual()
    {
        require_once base_path('Controller/BarangController.php');
        (new \BarangController())->halamanAkun('penjual-page', 'Portal Penjual', 'Masuk atau daftar sebagai penjual, kelola barang, pesanan, dan pantau penjualan.');
        return null;
    }
}
