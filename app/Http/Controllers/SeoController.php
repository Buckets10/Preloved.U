<?php
namespace App\Http\Controllers;

use App\Http\Response;

/**
 * SeoController: robots.txt dan sitemap.xml (dibuat dinamis supaya selalu memakai domain dari APP_URL
 * dan ikut berubah saat barang.json berubah).
 */
class SeoController
{
    public function robots(): Response
    {
        $dasar = base_url('');

        $baris = [
            'User-agent: *',
            'Allow: /',
            // Halaman CRUD internal dan API bukan konten untuk mesin pencari.
            'Disallow: ' . $dasar . '/api/',
<<<<<<< HEAD
            'Disallow: ' . $dasar . '/keranjang',
            'Disallow: ' . $dasar . '/pesan',
            'Disallow: ' . $dasar . '/pesanan',
            'Disallow: ' . $dasar . '/negosiasi',
            'Disallow: ' . $dasar . '/penjual',
=======
            'Disallow: ' . $dasar . '/programs',
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
            'Disallow: ' . $dasar . '/storage/',
            '',
            'Sitemap: ' . site_url('sitemap.xml'),
        ];

        return (new Response())->text(implode("\n", $baris) . "\n");
    }

    public function sitemap(): Response
    {
        require_once base_path('Model/Barang.php');

        $barang  = \Barang::semua() ?? [];
        $lastmod = gmdate('Y-m-d', is_file(\Barang::FILE) ? (int) filemtime(\Barang::FILE) : time());
        $x       = fn (string $teks): string => htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');

<<<<<<< HEAD
        // Halaman yang boleh diindeks: beranda, tiap kategori, dan detail tiap barang.
        // (Hasil pencarian, filter, Favorit, dan Keranjang sengaja tidak masuk.)
=======
        // Halaman yang boleh diindeks: beranda + tiap kategori. (Hasil pencarian dan Favorit sengaja tidak masuk.)
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $halaman = [['loc' => site_url('/'), 'kategori' => 'semua', 'prioritas' => '1.0']];
        foreach (array_keys(\Barang::KATEGORI) as $kode) {
            if (in_array($kode, ['semua', 'favorit'], true)) {
                continue;
            }
            $halaman[] = ['loc' => site_url('kategori/' . $kode), 'kategori' => $kode, 'prioritas' => '0.8'];
        }

<<<<<<< HEAD
        foreach ($barang as $item) {
            $halaman[] = ['loc' => site_url('barang/' . $item->getId() . '-' . $item->getSlug()), 'kategori' => null, 'prioritas' => '0.6', 'item' => $item];
        }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

        foreach ($halaman as $h) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . $x($h['loc']) . "</loc>\n";
            $xml .= '    <lastmod>' . $lastmod . "</lastmod>\n";
            $xml .= "    <changefreq>weekly</changefreq>\n";
            $xml .= '    <priority>' . $h['prioritas'] . "</priority>\n";

<<<<<<< HEAD
            foreach (isset($h['item']) ? [$h['item']] : $barang as $item) {
                if (!$item->hasFoto() || (!isset($h['item']) && $h['kategori'] !== 'semua' && $item->getKategori() !== $h['kategori'])) {
=======
            foreach ($barang as $item) {
                if (!$item->hasFoto() || ($h['kategori'] !== 'semua' && $item->getKategori() !== $h['kategori'])) {
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
                    continue;
                }
                $foto = aset_absolut($item->getFoto());
                if (stripos($foto, 'data:') === 0) {
                    continue;
                }
                $xml .= "    <image:image>\n";
                $xml .= '      <image:loc>' . $x($foto) . "</image:loc>\n";
                $xml .= '      <image:title>' . $x($item->getNama()) . "</image:title>\n";
                $xml .= "    </image:image>\n";
            }

            $xml .= "  </url>\n";
        }

        $xml .= "</urlset>\n";

        return (new Response())->text($xml, 'application/xml; charset=utf-8');
    }
}
