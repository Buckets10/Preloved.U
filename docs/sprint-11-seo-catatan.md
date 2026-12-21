# Sprint 11 — Optimasi SEO

Checklist SEO untuk Preloved.U beserta lokasi implementasinya dan cara memeriksanya.

| # | Checklist | Implementasi | Cara cek |
|---|---|---|---|
| 1 | Title unik dan relevan | `config/seo.php` (`halaman.*.judul`) dirakit `BarangController::dataSeo()` lalu dicetak `seo_head()`. Beranda, tiap kategori, dan hasil pencarian punya title berbeda (<= 60 karakter). Halaman Program/404 memakai title sendiri. | Buka `/`, `/kategori/buku`, `/?q=meja`: tab browser menampilkan title berbeda. |
| 2 | Meta description sesuai konten | `config/seo.php` (`halaman.*.deskripsi`, <= 155 karakter). Pencarian: deskripsi otomatis memuat kata kunci dan jumlah hasil. | View source, cari `name="description"`. |
| 3 | Heading terstruktur | Satu `<h1>` per halaman (isinya mengikuti kategori/pencarian, dari `$h1`), `<h2>` untuk kategori (sr-only) dan tiap kartu barang, `<h2>` pada dialog. | Ekstensi HeadingsMap, atau `document.querySelectorAll('h1,h2,h3')`. |
| 4 | Semantic HTML | `<header>`, `<nav aria-label>`, `<main>`, `<section>`, `<article>` per kartu, `<footer>`, `<dl>` pada detail, `<dialog aria-labelledby>`, `<form role="search">`. Logo sekarang `<a>` ke beranda. | Lighthouse > Accessibility. |
| 5 | URL mudah dibaca | `/kategori/buku` menggantikan `index.php?kategori=buku` (`KategoriController`, `routes/web.php`). URL lama dialihkan 301. `/index.php` dialihkan ke `/`. URL tak dikenal menjawab 404 (bukan menampilkan beranda). | `curl -I "http://localhost:8000/index.php?kategori=buku"` -> 301 ke `/kategori/buku`. |
| 6 | Alt text gambar | Kartu dan dialog detail: `Foto {nama} bekas, kondisi {kondisi}` (`Barang::getAltFoto()`, `altFoto()` di `script.js`). Placeholder emoji diberi `role="img"` + `aria-label`; emoji dekoratif `aria-hidden`. | View source: semua `<img>` punya `alt` berisi. |
| 7 | Sitemap dan robots.txt | `/sitemap.xml` (beranda + 3 kategori + gambar barang, `lastmod` dari `barang.json`) dan `/robots.txt` (blok `/api/`, `/programs`, `/storage/`, plus baris `Sitemap:`), dibuat `SeoController`. | Buka `/robots.txt` dan `/sitemap.xml`; kirim sitemap ke Google Search Console. |
| 8 | Canonical dan HTTPS | `<link rel="canonical">` di semua halaman publik (URL absolut dari `APP_URL`). Hasil pencarian: `noindex,follow` + canonical ke halaman kategorinya. `.htaccess` mengalihkan http -> https (kecuali localhost). | View source; `curl -I http://domain-anda/` -> 301 ke https. |
| 9 | Gambar dan aset dioptimalkan | `width`/`height` + `decoding="async"` + `loading="lazy"` (2 kartu pertama `fetchpriority="high"`); `tools/optimize-images.php` (resize + WebP + nama file tanpa spasi); `.htaccess`: gzip, cache 1 tahun untuk gambar, `?v=<mtime>` untuk CSS/JS (`aset_versi()`); `preconnect` ke fonts.gstatic.com. | Jalankan skrip (lihat bawah); Lighthouse > Performance. |

## Tambahan di luar checklist

- Open Graph + Twitter Card (pratinjau saat link dibagikan) dan favicon emoji.
- Structured data JSON-LD: `WebSite` (+ `SearchAction`) di beranda dan `ItemList` berisi `Product` (harga IDR, kondisi bekas, ketersediaan).
- Halaman internal (`/programs`, `frontend/index.html`, 404) bertanda `noindex`.

## Konfigurasi yang wajib dilakukan sebelum deploy

1. Set domain publik: variabel lingkungan `APP_URL` (mis. `https://preloved.example.com`), atau baris `SetEnv APP_URL` di `.htaccess`. Tanpa ini, canonical/sitemap memakai host dari request.
2. Pastikan HTTPS aktif, lalu (opsional) aktifkan header HSTS yang sudah disiapkan (dikomentari) di `.htaccess`.
3. Optimalkan foto: `php tools/optimize-images.php` (simulasi), lalu `php tools/optimize-images.php --apply`. Commit file `.webp` dan `barang.json` yang berubah.
4. Daftarkan `https://domain-anda/sitemap.xml` di Google Search Console.

## Catatan

- Server bawaan PHP (`php -S ... router.php`) tidak membaca `.htaccess`, jadi redirect HTTPS, kompresi, dan cache hanya berlaku di Apache. Routing (`/kategori/...`, `/robots.txt`, `/sitemap.xml`) tetap jalan di keduanya.
- Detail barang masih berupa dialog (tanpa URL sendiri). Langkah SEO berikutnya yang paling berdampak: halaman detail per barang, mis. `/barang/5-meja-belajar-lipat`, lengkap dengan title, canonical, dan masuk sitemap.
