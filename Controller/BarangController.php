<?php
/**
 * Controller/BarangController.php
 * CONTROLLER (MVC): terima request -> minta data ke Model -> kirim ke View.
 * REQUEST -> CONTROLLER -> MODEL -> CONTROLLER -> VIEW
 *
 * URL: "/" (semua barang) dan "/kategori/{kode}" (lewat KategoriController, yang memanggil index($kode)).
 * URL lama "index.php?kategori=buku" dialihkan permanen (301) ke "/kategori/buku".
 */

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';

class BarangController {
    public function index(?string $kategoriUrl = null): void {
        $q = $this->ambilGet('q');

        if ($kategoriUrl === null) {
            $this->alihkanKeUrlRapi($q);
        }

        $kategoriAktif = $this->kategoriValid($kategoriUrl ?? 'semua');

        $barang = Barang::semua();
        $galat  = '';

        if ($barang === null) {
            $galat  = 'File barang.json tidak ditemukan atau isinya rusak.';
            $barang = [];
        }

        $hasil = Barang::saring($barang, $q, $kategoriAktif);

        $this->render('barang-page', [
            'namaSitus'     => 'Preloved.U',
            'tahun'         => date('Y'),
            'q'             => $q,
            'kategoriAktif' => $kategoriAktif,
            'modeFavorit'   => ($kategoriAktif === 'favorit'),
            'barang'        => $barang,
            'galat'         => $galat,
            'hasil'         => $hasil,
            'jumlah'        => count($hasil),
            'h1'            => $this->judulH1($kategoriAktif, $q),
            'seo'           => $this->dataSeo($kategoriAktif, $q, $hasil),
        ]);
    }

    private function render(string $view, array $data): void {
        extract($data);
        require __DIR__ . '/../View/' . $view . '.php';
    }

    private function ambilGet(string $kunci, string $bawaan = ''): string {
        $nilai = $_GET[$kunci] ?? $bawaan;
        return is_string($nilai) ? trim($nilai) : $bawaan;
    }

    private function kategoriValid(string $kode): string {
        return array_key_exists($kode, Barang::KATEGORI) ? $kode : 'semua';
    }

    /** /index.php -> /  dan  ?kategori=buku -> /kategori/buku  (satu konten = satu URL). */
    private function alihkanKeUrlRapi(string $q): void {
        $uri           = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $langsungIndex = substr($uri, -10) === '/index.php';

        if (!$langsungIndex && !isset($_GET['kategori'])) {
            return;
        }

        $tujuan = urlFilter($this->kategoriValid($this->ambilGet('kategori', 'semua')), $q);
        (new \App\Http\Response())->redirect($tujuan, 301)->send();
        exit;
    }

    private function judulH1(string $kategoriAktif, string $q): string {
        if ($q !== '') {
            return 'Hasil pencarian: ' . potong_teks($q, 60);
        }
        return (string) config('seo.halaman.' . $kategoriAktif . '.h1', 'Barang Tersedia');
    }

    /** Title, meta description, canonical, robots, Open Graph, dan JSON-LD untuk halaman ini. */
    private function dataSeo(string $kategoriAktif, string $q, array $hasil): array {
        $nama      = (string) config('seo.nama', 'Preloved.U');
        $halaman   = config('seo.halaman.' . $kategoriAktif) ?: config('seo.halaman.semua');
        $kanonik   = ($kategoriAktif === 'semua') ? site_url('/') : site_url('kategori/' . $kategoriAktif);
        $indeks    = true;

        $judul     = $halaman['judul'];
        $deskripsi = $halaman['deskripsi'];

        if ($q !== '') {
            // Hasil pencarian: judul unik per kata kunci, tidak diindeks, canonical ke halaman kategorinya.
            $kata      = potong_teks($q, 60);
            $judul     = 'Hasil pencarian "' . $kata . '" — ' . $nama;
            $deskripsi = 'Hasil pencarian "' . $kata . '" di ' . $nama . ': ' . count($hasil) . ' barang bekas mahasiswa ditemukan.';
            $indeks    = false;
        } elseif ($kategoriAktif === 'favorit') {
            $indeks = false;   // isinya dibentuk di browser (localStorage), tidak ada konten untuk diindeks
        }

        $gambar = (string) config('seo.og_image', '');
        if ($gambar === '') {
            foreach ($hasil as $item) {
                if ($item->hasFoto()) {
                    $gambar = $item->getFoto();
                    break;
                }
            }
        }

        return [
            'judul'     => $judul,
            'deskripsi' => $deskripsi,
            'canonical' => $kanonik,
            'robots'    => $indeks ? 'index,follow' : 'noindex,follow',
            'gambar'    => aset_absolut($gambar),
            'jsonld'    => $indeks ? $this->jsonLd($hasil, $kategoriAktif) : [],
        ];
    }

    /** Structured data schema.org: WebSite (beranda) + ItemList berisi Product. */
    private function jsonLd(array $hasil, string $kategoriAktif): array {
        $data = [];

        if ($kategoriAktif === 'semua') {
            $data[] = [
                '@context'        => 'https://schema.org',
                '@type'           => 'WebSite',
                'name'            => 'Preloved.U',
                'url'             => site_url('/'),
                'inLanguage'      => 'id',
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => ['@type' => 'EntryPoint', 'urlTemplate' => site_url('/') . '?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ];
        }

        $elemen = [];
        foreach ($hasil as $urutan => $item) {
            $produk = [
                '@type'       => 'Product',
                'name'        => $item->getNama(),
                'description' => $item->getDeskripsi(),
                'category'    => $item->getLabelKategori(),
                'offers'      => [
                    '@type'         => 'Offer',
                    'priceCurrency' => 'IDR',
                    'price'         => (int) round($item->getHarga()),
                    'itemCondition' => 'https://schema.org/UsedCondition',
                    'availability'  => $item->isTerjual() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
                ],
            ];
            if (!in_array($item->getMerk(), ['', '-', 'Tanpa merk'], true)) {
                $produk['brand'] = ['@type' => 'Brand', 'name' => $item->getMerk()];
            }
            if ($item->hasFoto()) {
                $produk['image'] = aset_absolut($item->getFoto());
            }
            $elemen[] = ['@type' => 'ListItem', 'position' => $urutan + 1, 'item' => $produk];
        }

        if ($elemen) {
            $data[] = [
                '@context'        => 'https://schema.org',
                '@type'           => 'ItemList',
                'name'            => (string) config('seo.halaman.' . $kategoriAktif . '.h1', 'Barang Tersedia'),
                'itemListElement' => $elemen,
            ];
        }

        return $data;
    }
}
