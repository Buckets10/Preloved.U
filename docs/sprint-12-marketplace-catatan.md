# Sprint 12 — Marketplace: akun per peran, dasbor penjual, pesan, pesanan, rating

## Akun: pembeli dan penjual punya pintu masuk sendiri

| | Pembeli | Penjual |
|---|---|---|
| Masuk / daftar | Dialog **Daftar / Login** di toko (tampilan tidak berubah) | Halaman **/penjual** (tab Masuk / Daftar jadi penjual) |
| Sesi di browser | `mk_sesi_pembeli` | `mk_sesi_penjual` (terpisah, bisa aktif bersamaan) |
| Area | Keranjang, pesanan, pesan, rating | Dasbor, barang, pesanan masuk, pesan, pengeluaran |

- Peran disimpan di `users.role` dan dibawa di JWT. Login dengan pintu yang salah ditolak (403) beserta petunjuk pintu yang benar.
- API penjual diblokir untuk pembeli dan sebaliknya (`PenjualMiddleware`, `PembeliMiddleware`).
- Password di-hash di server. Akun lama yang disimpan di browser (`mk_accounts`, teks polos) tidak dipakai lagi: daftar ulang.
- Akun contoh `user@example.com` / `password` kini berperan **penjual** dan memiliki 5 barang awal.

## Dasbor penjual (/penjual → Ringkasan)

Semua angka dihitung server dari data nyata (`app/Services/DasborPenjual.php`), per periode 7 / 30 / 90 hari, 1 tahun, atau semua.

| Metrik | Cara hitung | Kapan "—" |
|---|---|---|
| Pendapatan penjualan | Total pesanan berstatus *selesai* dalam periode, plus grafik per hari/minggu/bulan | selalu tampil (Rp0 bila kosong) |
| Laba bersih | Pendapatan − semua pengeluaran yang dicatat (tab Pengeluaran) | selalu tampil |
| Ukuran transaksi rata-rata | Pendapatan ÷ jumlah pesanan selesai | belum ada pesanan selesai |
| Tingkat konversi | Calon pembeli (memulai chat atau memesan) yang akhirnya membeli ÷ semua calon pembeli | belum ada calon pembeli |
| CAC | Pengeluaran jenis *promosi* ÷ pelanggan baru (pembelian selesai pertamanya jatuh di periode) | belum ada pelanggan baru |
| CLV | Total belanja ÷ jumlah pelanggan sejak awal. **Riwayat nyata, bukan prediksi** | belum ada pelanggan |
| Churn | Pelanggan yang terakhir membeli > 90 hari lalu ÷ semua pelanggan | riwayat belum > 90 hari |

Di atasnya ada ringkasan "Perlu ditindak" (pesanan menunggu, pesan belum dibaca), di bawahnya barang terlaris dan sebaran rating. CAC dan laba hanya seakurat pengeluaran yang dicatat penjual.

## Direct message

- Pembeli: tombol **Kirim Pesan** di halaman barang (dialog) dan **/pesan** (kotak pesan). Penjual: tab **Pesan** di portal.
- Satu percakapan = satu barang + satu pembeli. Hanya pembeli yang memulai. Pesan baru diambil dengan polling (4 dtk di obrolan terbuka, 15 dtk di daftar, hanya saat tab terlihat); ada lencana belum dibaca, tanda "Dibaca", dan 3 pesan cepat.
- Batas 1000 karakter, 20 pesan per menit per pengirim; bukan peserta = 404.

## Pesanan dan rating

- Keranjang → **Buat Pesanan** membuat pesanan di server (dipecah per penjual). Alur: *menunggu → dikonfirmasi → selesai*, atau *dibatalkan*. Stok berkurang saat dikonfirmasi (stok 0 → barang "terjual"), dan kembali bila dibatalkan sesudahnya.
- **Rating 1–5 + komentar** hanya dari pembeli untuk pesanan yang *selesai*, satu per pesanan. Rata-rata tampil di halaman barang; nama pembeli disamarkan ("Budi S.").

## Perubahan data

Tiga migrasi baru (otomatis berjalan): `add_peran_to_users`, `add_pemilik_to_barang` (kolom `user_id`, `stok`; barang lama dimiliki akun pertama), `create_marketplace_tables` (percakapan, pesan, pesanan, pesanan_item, pengeluaran, ulasan). **Cadangkan file database sebelum menjalankan**.
Toko kini membaca barang dari **database** (barang.json hanya cadangan bila database tidak bisa dibuka). Mengubah/menghapus barang lewat API hanya boleh oleh pemiliknya.

## Tidak ada / batasan

- Aplikasi **Kelola Barang** lama (`frontend/`, port 3000) masih ada tetapi sudah tidak dibutuhkan: semua pengelolaan barang kini di portal penjual. Folder itu boleh dihapus.
- Posting barang yang hanya tersimpan di browser dihapus (digantikan akun penjual).
- Tanpa rating/terjual karangan, pembayaran online, ongkir, atau notifikasi real-time (WebSocket).
- Pendaftaran belum dibatasi laju (rate limit) dan belum ada verifikasi email.

## Negosiasi harga dua arah

Untuk barang berlabel **Bisa nego**. Pembeli menekan **Ajukan Nego** di halaman barang (dialog bergaya obrolan), penjual menanggapi di tab **Negosiasi** portal. Semua aturan dijaga server (`app/Services/NegosiasiService.php`), tampilan hanya menampilkan tombol yang diizinkan server.

**Alur:** pembeli menawar → penjual *Terima / Tolak / Ajukan Tawaran Balik* → pembeli *Terima / Tolak / Ajukan Harga Baru* → dst. sampai sepakat, ditolak, dihentikan, atau kedaluwarsa (maks. 10 tawaran).

| Status (label) | Arti |
|---|---|
| Menunggu Respons Penjual | penawaran/harga baru pembeli menunggu penjual |
| Menunggu Respons Pembeli (dilihat penjual) = Tawaran Balik Diajukan (dilihat pembeli) | tawaran balik penjual menunggu pembeli |
| Kesepakatan Tercapai | satu pihak menerima tawaran terakhir pihak lain; harga final ditetapkan |
| Ditolak | tawaran terakhir ditolak; negosiasi selesai, penawaran itu tidak bisa dipakai checkout |
| Negosiasi Berakhir | dihentikan salah satu pihak, atau barang terjual/dihapus |
| Kedaluwarsa | tawaran 48 jam tanpa respons, atau 24 jam setelah sepakat tanpa checkout |

**Aturan yang ditegakkan di server**
- Harga barang **tidak pernah berubah** oleh negosiasi. `harga_final` hanya terisi saat tawaran terakhir lawan diterima, dan nilainya dihitung server dari tawaran terakhir. Klien cuma mengonfirmasi angka yang dilihatnya; bila sudah berubah, ditolak.
- Tidak ada persetujuan sepihak: hanya pihak yang **gilirannya** yang boleh menerima/menolak/menawar. Pembuat tawaran terakhir tidak bisa menerimanya sendiri. Perubahan memakai UPDATE bersyarat sehingga dua aksi bersamaan tidak ganda.
- Tawaran pembeli harus < harga awal. Tawaran balik harus > tawaran pembeli dan ≤ harga awal. Harga baru pembeli harus < tawaran balik.
- Hanya pembeli dan penjual yang terlibat yang bisa membuka/mengubah negosiasi (selain itu 404).
- **Checkout** (`POST /api/pesanan` dengan `items[].negosiasi_id`): harga satuan selalu dari server (harga yang dikirim klien diabaikan). Kesepakatan harus milik pembeli itu, untuk barang itu, berstatus sepakat, belum kedaluwarsa, 1 unit, dan belum dipakai pesanan lain. Bila pesanan dibatalkan, kesepakatan yang masih berlaku boleh dipakai lagi.
- Setiap langkah tercatat di `negosiasi_riwayat` (siapa, aksi, harga, waktu) dan tampil di ruang negosiasi.

**Notifikasi:** lencana di ikon Negosiasi (pembeli) dan tab Negosiasi (penjual) menghitung negosiasi yang punya kejadian baru (tawaran, tawaran balik, persetujuan, penolakan, kedaluwarsa) sejak terakhir dibuka; muncul juga toast saat bertambah, dan "tawaran menunggu responsmu" di Ringkasan. Tersimpan di database (`dilihat_pembeli/penjual`), jadi bertahan antar perangkat. Pembaruan lawan tampil lewat polling, bukan push.

## Kelola barang di dasbor penjual (satu tempat)

Tab **Barang** di `/penjual` kini lengkap: **Tambah barang** (dialog form dengan foto, pratinjau, stok), **Ubah**, dan **Hapus**, semuanya di `localhost:8000` tanpa pindah aplikasi. Foto diunggah lewat `POST /api/barang` (multipart; ubah memakai `_method=PUT`), maksimal 2 MB, dan barang langsung tampil di toko. Validasi tetap dari server (mis. format WhatsApp), pesannya tampil di dalam dialog.

## Fitur Program dihapus

Dihapus karena tidak terkait marketplace: halaman `/programs`, API `/api/programs`, `ProgramController`, model `Program`, view dan layout lama, `program.css`, migrasi tabel `programs`, tautan "Kelola Program", `tests/upload_test.php`, serta koleksi Postman Program. `tests/jwt_api_test.php` dan `tests/cors_test.php` dialihkan ke `/api/barang`. Tabel `programs` yang sudah ada di database lama tidak disentuh (tidak lagi dipakai; boleh di-drop manual).

## Satu penjual = satu toko

`/api/barang` (daftar, detail, tambah, ubah, hapus) kini khusus penjual dan hanya menyentuh **barang miliknya**; barang penjual lain ditolak (403), dan pembeli tidak punya akses. Aplikasi Kelola Barang otomatis hanya menampilkan barang akun yang masuk.

## Tampilan: Navy Blue Modern Premium

Satu sumber desain: **`tema.css`** (dimuat setelah `style.css` di semua halaman). Warna, bayangan, gradien, dan font ada di CSS variables di sana; token lama `style.css` dipetakan ke palet baru, jadi dialog dan halaman Program ikut berubah tanpa ditulis ulang.

| Peran | Warna |
|---|---|
| Identitas utama | Primary Navy `#0B1F3A`, Secondary Blue `#163A63` |
| Navbar, footer, blok gelap | Deep Navy `#071629` |
| CTA, tautan aktif, elemen penting | Accent Blue `#2563EB` (hover `#1D4ED8`) |
| Latar, kartu | Soft Background `#F3F6FB`, putih |
| Tag, status, hover lembut | Light Blue `#DBEAFE` |
| Dekoratif di atas latar gelap | Cyan `#38BDF8` |
| Teks | `#172B4D` (utama), `#64748B` (sekunder) |

- Font: Plus Jakarta Sans (judul) + Inter (isi). Radius: 4 / 8 / 12 / pil.
- Navbar Deep Navy dengan indikator menu aktif (garis cyan), spanduk gradien dengan cahaya dan pola grid, statistik hero dari data nyata, pita keunggulan gelap, kartu dengan efek angkat dan zoom foto halus, footer Deep Navy dengan garis gradien.
- Portal penjual: halaman masuk dua kolom, kartu pendapatan bergradien, grafik cyan di atas navy.
- Aplikasi Kelola Barang (`frontend/`, port 3000) memakai salinan token yang sama di `frontend/style.css`.
- Interaksi: transisi tombol, kartu terangkat saat disorot, `scroll-behavior: smooth`, dan semuanya dimatikan bila pengguna memilih *reduce motion*.

## Pemeriksaan yang dijalankan

PHP 8.3 (WebAssembly) + Chromium headless: 92 uji API (peran, kepemilikan, DM, pesanan, stok, rating, setiap angka dasbor), 8 uji rumus dengan data bertanggal mundur (churn, CLV, CAC, konversi, perbandingan), dan 100 skenario browser (42 alur dua peran + 21 kelola barang/isolasi/penghapusan Program + 37 negosiasi) dan 74 uji API negosiasi (termasuk tanpa scroll horizontal di 390/768/1024/1440 px pada 10 halaman) (login terpisah, DM dua arah, pesanan, rating, dasbor, tampilan 390 px). Foto asli (`img/`) dan suite `tests/` (butuh database sendiri) tidak ikut dijalankan.
