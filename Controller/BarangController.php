<?php
/**
 * Controller/BarangController.php
 * CONTROLLER (MVC): terima request -> minta data ke Model -> kirim ke View.
 * REQUEST -> CONTROLLER -> MODEL -> CONTROLLER -> VIEW
 *
<<<<<<< HEAD
 * Halaman:
 *   index($kategori)   "/" dan "/kategori/{kode}": daftar barang + filter, urutan, pagination
 *   detail($id,$slug)  "/barang/{id}-{slug}": detail barang
 *   keranjang()        "/keranjang": keranjang belanja (isinya disimpan di browser)
=======
 * URL: "/" (semua barang) dan "/kategori/{kode}" (lewat KategoriController, yang memanggil index($kode)).
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
 * URL lama "index.php?kategori=buku" dialihkan permanen (301) ke "/kategori/buku".
 */

require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';

class BarangController {
<<<<<<< HEAD
    public const PER_HALAMAN = 12;

    /* ===================== DAFTAR BARANG ===================== */

    public function index(?string $kategoriUrl = null): void {
=======
    public function index(?string $kategoriUrl = null): void {
        $q = $this->ambilGet('q');

        if ($kategoriUrl === null) {
            $this->alihkanKeUrlRapi($q);
        }

        $kategoriAktif = $this->kategoriValid($kategoriUrl ?? 'semua');

>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $barang = Barang::semua();
        $galat  = '';

        if ($barang === null) {
            $galat  = 'File barang.json tidak ditemukan atau isinya rusak.';
            $barang = [];
        }

<<<<<<< HEAD
        $kondisiList = Barang::daftarKondisi($barang);
        $f           = $this->bacaFilter($kondisiList);

        if ($kategoriUrl === null) {
            $this->alihkanKeUrlRapi($f);
        }

        $kategoriAktif = $this->kategoriValid($kategoriUrl ?? 'semua');
        $modeFavorit   = ($kategoriAktif === 'favorit');

        $cocok = Barang::saringLanjut($barang, $f + ['kategori' => $kategoriAktif]);
        $cocok = Barang::urutkan($cocok, $f['urut']);
        $total = count($cocok);

        if ($modeFavorit) {
            // Isi favorit ditentukan di browser (localStorage): semua kartu dirender lalu disembunyikan.
            $jumlahHal = 1;
            $hal       = 1;
            $hasil     = $cocok;
        } else {
            $jumlahHal = max(1, (int) ceil($total / self::PER_HALAMAN));
            $hal       = min($f['hal'], $jumlahHal);
            $hasil     = array_slice($cocok, ($hal - 1) * self::PER_HALAMAN, self::PER_HALAMAN);
        }

        $adaFilter = $this->adaFilter($f);
        $beranda   = ($kategoriAktif === 'semua' && !$adaFilter && $hal === 1);

        $jumlahKategori = [];
        $hargaMin       = ['semua' => null];
        foreach ($barang as $b) {
            $k = $b->getKategori();
            $jumlahKategori[$k] = ($jumlahKategori[$k] ?? 0) + 1;
            foreach (['semua', $k] as $kunci) {
                if (!$b->isTerjual() && (!isset($hargaMin[$kunci]) || $b->getHarga() < $hargaMin[$kunci])) {
                    $hargaMin[$kunci] = $b->getHarga();
                }
            }
        }

        $this->render('barang-page', [
            'namaSitus'      => 'Preloved.U',
            'tahun'          => date('Y'),
            'q'              => $f['q'],
            'f'              => $f,
            'kategoriAktif'  => $kategoriAktif,
            'modeFavorit'    => $modeFavorit,
            'barang'         => $barang,
            'galat'          => $galat,
            'hasil'          => $hasil,
            'jumlah'         => $total,
            'hal'            => $hal,
            'jumlahHal'      => $jumlahHal,
            'adaFilter'      => $adaFilter,
            'beranda'        => $beranda,
            'kondisiList'    => $kondisiList,
            'jumlahKategori' => $jumlahKategori,
            'hargaMin'       => $hargaMin,
            'chipFilter'     => $this->chipFilter($kategoriAktif, $f),
            'h1'             => $this->judulH1($kategoriAktif, $f['q']),
            'seo'            => $this->dataSeo($kategoriAktif, $f, $hasil, $total, $hal, $adaFilter),
        ]);
    }

    /* ===================== DETAIL BARANG ===================== */

    public function detail(int $id, string $slug): void {
        $item = Barang::cari($id);
        if ($item === null) {
            throw new \App\Models\ModelNotFoundException('Barang tidak ditemukan.');
        }

        // Satu barang = satu URL: slug yang salah/usang dialihkan 301 ke URL yang benar.
        if ($slug !== $id . '-' . $item->getSlug()) {
            (new \App\Http\Response())->redirect(urlProduk($item), 301)->send();
            exit;
        }

        $semua   = Barang::semua() ?? [];
        $terkait = [];
        foreach ([true, false] as $sekategori) {       // utamakan kategori yang sama, lalu lengkapi dari kategori lain
            foreach ($semua as $b) {
                if ($b->getId() === $id || $b->isTerjual() || in_array($b, $terkait, true)) { continue; }
                if (($b->getKategori() === $item->getKategori()) === $sekategori) { $terkait[] = $b; }
            }
        }
        $terkait = array_slice($terkait, 0, 4);

        $this->render('produk-page', [
            'namaSitus'     => 'Preloved.U',
            'tahun'         => date('Y'),
            'q'             => '',
            'kategoriAktif' => $item->getKategori(),
            'barang'        => $semua,
            'item'          => $item,
            'terkait'       => $terkait,
            'penjual'       => $this->infoPenjual($item),
            'seo'           => $this->seoDetail($item),
        ]);
    }

    /* ===================== AKUN PEMBELI & PORTAL PENJUAL ===================== */

    /** Halaman tanpa data server selain header/footer toko: isinya diisi JavaScript lewat API. */
    public function halamanAkun(string $view, string $judul, string $deskripsi): void {
        $this->render($view, [
            'namaSitus'     => 'Preloved.U',
            'tahun'         => date('Y'),
            'q'             => '',
            'kategoriAktif' => 'semua',
            'barang'        => Barang::semua() ?? [],
            'seo'           => ['judul' => $judul . ' — Preloved.U', 'deskripsi' => $deskripsi, 'canonical' => site_url($view === 'penjual-page' ? 'penjual' : trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/')), 'robots' => 'noindex,nofollow'],
        ]);
    }

    /** Penjual terdaftar pemilik barang (null bila barang tidak punya pemilik, mis. dari barang.json). */
    private function infoPenjual(Barang $b): ?array {
        if ($b->getPenjualId() <= 0) {
            return null;
        }
        try {
            return [
                'id'     => $b->getPenjualId(),
                'nama'   => $b->getPenjualNama() !== '' ? $b->getPenjualNama() : 'Penjual Preloved.U',
                'rating' => \App\Http\Controllers\UlasanController::ringkasanPenjual($b->getPenjualId()),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* ===================== KERANJANG ===================== */

    public function keranjang(): void {
        $this->render('keranjang-page', [
            'namaSitus'     => 'Preloved.U',
            'tahun'         => date('Y'),
            'q'             => '',
            'kategoriAktif' => 'semua',
            'barang'        => Barang::semua() ?? [],
            'seo'           => [
                'judul'     => 'Keranjang Belanja — Preloved.U',
                'deskripsi' => 'Keranjang belanja Preloved.U: atur jumlah barang, lalu pesan langsung ke penjual lewat WhatsApp.',
                'canonical' => site_url('keranjang'),
                'robots'    => 'noindex,nofollow',
            ],
        ]);
    }

    /* ===================== UTILITAS ===================== */

=======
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

>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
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

<<<<<<< HEAD
    /** Membaca dan membersihkan semua parameter filter dari URL. */
    private function bacaFilter(array $kondisiValid): array {
        $angka = function (string $kunci): ?int {
            $v = $_GET[$kunci] ?? '';
            $v = is_string($v) ? preg_replace('/\D+/', '', $v) : '';
            return $v !== '' ? (int) substr($v, 0, 12) : null;
        };

        $min = $angka('min');
        $max = $angka('max');
        if ($min !== null && $max !== null && $min > $max) {
            [$min, $max] = [$max, $min];
        }

        $dipilih = array_filter((array) ($_GET['kondisi'] ?? []), 'is_string');
        $urut    = $this->ambilGet('urut', 'relevan');

        return [
            'q'       => mb_substr($this->ambilGet('q'), 0, 100),
            'min'     => $min,
            'max'     => $max,
            'kondisi' => array_values(array_intersect($kondisiValid, $dipilih)),
            'ada'     => $this->ambilGet('ada') === '1',
            'nego'    => $this->ambilGet('nego') === '1',
            'urut'    => array_key_exists($urut, Barang::URUTAN) ? $urut : 'relevan',
            'hal'     => max(1, (int) $this->ambilGet('hal', '1')),
        ];
    }

    private function adaFilter(array $f): bool {
        return $f['q'] !== '' || $f['min'] !== null || $f['max'] !== null || $f['kondisi'] !== []
            || $f['ada'] || $f['nego'] || $f['urut'] !== 'relevan';
    }

    /** /index.php -> /  dan  ?kategori=buku -> /kategori/buku  (satu konten = satu URL). */
    private function alihkanKeUrlRapi(array $f): void {
=======
    /** /index.php -> /  dan  ?kategori=buku -> /kategori/buku  (satu konten = satu URL). */
    private function alihkanKeUrlRapi(string $q): void {
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $uri           = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $langsungIndex = substr($uri, -10) === '/index.php';

        if (!$langsungIndex && !isset($_GET['kategori'])) {
            return;
        }

<<<<<<< HEAD
        $tujuan = urlHalaman($this->kategoriValid($this->ambilGet('kategori', 'semua')), $f);
=======
        $tujuan = urlFilter($this->kategoriValid($this->ambilGet('kategori', 'semua')), $q);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        (new \App\Http\Response())->redirect($tujuan, 301)->send();
        exit;
    }

<<<<<<< HEAD
    /** Label filter yang sedang aktif, masing-masing dengan tautan untuk menghapusnya. */
    private function chipFilter(string $kategori, array $f): array {
        $dasar = ['urut' => $f['urut']];
        $chip  = [];
        $tanpa = function (array $hapus, ?string $kondisi = null) use ($f, $kategori): string {
            $p = $f;
            foreach ($hapus as $k) { $p[$k] = is_array($f[$k]) ? [] : (is_bool($f[$k]) ? false : null); }
            if ($p['q'] === null) { $p['q'] = ''; }
            if ($kondisi !== null) { $p['kondisi'] = array_values(array_diff($f['kondisi'], [$kondisi])); }
            $p['hal'] = 1;
            return urlHalaman($kategori, $p);
        };

        if ($f['q'] !== '')        { $chip[] = ['label' => 'Kata kunci: ' . potong_teks($f['q'], 24), 'url' => $tanpa(['q'])]; }
        if ($f['min'] !== null || $f['max'] !== null) {
            $label = 'Harga: ' . ($f['min'] !== null ? rupiah($f['min']) : '0') . ' – ' . ($f['max'] !== null ? rupiah($f['max']) : '∞');
            $chip[] = ['label' => $label, 'url' => $tanpa(['min', 'max'])];
        }
        foreach ($f['kondisi'] as $k) { $chip[] = ['label' => 'Kondisi: ' . $k, 'url' => $tanpa([], $k)]; }
        if ($f['ada'])             { $chip[] = ['label' => 'Hanya yang tersedia', 'url' => $tanpa(['ada'])]; }
        if ($f['nego'])            { $chip[] = ['label' => 'Bisa nego', 'url' => $tanpa(['nego'])]; }

        return $chip;
    }

=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    private function judulH1(string $kategoriAktif, string $q): string {
        if ($q !== '') {
            return 'Hasil pencarian: ' . potong_teks($q, 60);
        }
        return (string) config('seo.halaman.' . $kategoriAktif . '.h1', 'Barang Tersedia');
    }

<<<<<<< HEAD
    /* ===================== SEO ===================== */

    /** Title, meta description, canonical, robots, Open Graph, dan JSON-LD untuk halaman daftar. */
    private function dataSeo(string $kategoriAktif, array $f, array $hasil, int $total, int $hal, bool $adaFilter): array {
=======
    /** Title, meta description, canonical, robots, Open Graph, dan JSON-LD untuk halaman ini. */
    private function dataSeo(string $kategoriAktif, string $q, array $hasil): array {
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $nama      = (string) config('seo.nama', 'Preloved.U');
        $halaman   = config('seo.halaman.' . $kategoriAktif) ?: config('seo.halaman.semua');
        $kanonik   = ($kategoriAktif === 'semua') ? site_url('/') : site_url('kategori/' . $kategoriAktif);
        $indeks    = true;

        $judul     = $halaman['judul'];
        $deskripsi = $halaman['deskripsi'];

<<<<<<< HEAD
        if ($f['q'] !== '') {
            // Hasil pencarian: judul unik per kata kunci, tidak diindeks, canonical ke halaman kategorinya.
            $kata      = potong_teks($f['q'], 60);
            $judul     = 'Hasil pencarian "' . $kata . '" — ' . $nama;
            $deskripsi = 'Hasil pencarian "' . $kata . '" di ' . $nama . ': ' . $total . ' barang bekas mahasiswa ditemukan.';
            $indeks    = false;
        } elseif ($adaFilter || $kategoriAktif === 'favorit') {
            $indeks = false;   // filter/urutan = tampilan lain dari konten yang sama; favorit dibentuk di browser
        } elseif ($hal > 1) {
            $judul   = preg_replace('/ — ' . preg_quote($nama, '/') . '$/u', ' (Hal. ' . $hal . ') — ' . $nama, $judul);
            $kanonik .= '?hal=' . $hal;
=======
        if ($q !== '') {
            // Hasil pencarian: judul unik per kata kunci, tidak diindeks, canonical ke halaman kategorinya.
            $kata      = potong_teks($q, 60);
            $judul     = 'Hasil pencarian "' . $kata . '" — ' . $nama;
            $deskripsi = 'Hasil pencarian "' . $kata . '" di ' . $nama . ': ' . count($hasil) . ' barang bekas mahasiswa ditemukan.';
            $indeks    = false;
        } elseif ($kategoriAktif === 'favorit') {
            $indeks = false;   // isinya dibentuk di browser (localStorage), tidak ada konten untuk diindeks
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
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
<<<<<<< HEAD
            $elemen[] = ['@type' => 'ListItem', 'position' => $urutan + 1, 'item' => $this->produkLd($item, false)];
=======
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
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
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
<<<<<<< HEAD

    /** Objek schema.org/Product satu barang. */
    private function produkLd(Barang $item, bool $konteks): array {
        $url    = site_url('barang/' . $item->getId() . '-' . $item->getSlug());
        $produk = [
            '@type'       => 'Product',
            'name'        => $item->getNama(),
            'description' => $item->getDeskripsi(),
            'category'    => $item->getLabelKategori(),
            'url'         => $url,
            'offers'      => [
                '@type'         => 'Offer',
                'url'           => $url,
                'priceCurrency' => 'IDR',
                'price'         => (int) round($item->getHarga()),
                'itemCondition' => 'https://schema.org/UsedCondition',
                'availability'  => $item->isTerjual() ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
            ],
        ];
        if ($konteks) {
            $produk = ['@context' => 'https://schema.org'] + $produk;
            $produk['sku'] = (string) $item->getId();
        }
        if (!in_array($item->getMerk(), ['', '-', 'Tanpa merk'], true)) {
            $produk['brand'] = ['@type' => 'Brand', 'name' => $item->getMerk()];
        }
        if ($item->hasFoto()) {
            $produk['image'] = aset_absolut($item->getFoto());
        }
        return $produk;
    }

    private function seoDetail(Barang $item): array {
        $nama = (string) config('seo.nama', 'Preloved.U');
        $ket  = trim($item->getKondisi()) !== '' && $item->getKondisi() !== '-' ? ' kondisi ' . strtolower($item->getKondisi()) : '';

        $kategoriUrl = site_url('kategori/' . $item->getKategori());
        return [
            'judul'     => potong_teks($item->getNama(), 34) . ' Bekas, ' . rupiah($item->getHarga()) . ' — ' . $nama,
            'deskripsi' => $item->getNama() . ' bekas' . $ket . ' seharga ' . rupiah($item->getHarga()) . '. ' . $item->getDeskripsi() . ' Hubungi penjual via WhatsApp.',
            'canonical' => site_url('barang/' . $item->getId() . '-' . $item->getSlug()),
            'robots'    => 'index,follow',
            'tipe'      => 'product',
            'gambar'    => $item->hasFoto() ? aset_absolut($item->getFoto()) : '',
            'jsonld'    => [
                $this->produkLd($item, true),
                [
                    '@context'        => 'https://schema.org',
                    '@type'           => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => site_url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $item->getLabelKategori(), 'item' => $kategoriUrl],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $item->getNama()],
                    ],
                ],
            ],
        ];
    }
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
}
