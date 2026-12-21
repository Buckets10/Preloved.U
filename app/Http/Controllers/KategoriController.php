<?php
namespace App\Http\Controllers;

use App\Models\ModelNotFoundException;

/**
 * KategoriController: URL rapi /kategori/buku, /kategori/elektronik, dst.
 * Menggantikan "index.php?kategori=buku". Tampilannya tetap dirender BarangController (MVC lama).
 */
class KategoriController
{
    public function show($kode)
    {
        require_once base_path('Controller/BarangController.php');
        require_once base_path('Model/Barang.php');

        if ($kode === 'semua' || !array_key_exists($kode, \Barang::KATEGORI)) {
            throw new ModelNotFoundException('Kategori tidak ditemukan.');
        }

        (new \BarangController())->index($kode);
        return null;
    }
}
