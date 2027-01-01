<<<<<<< HEAD
# 🛍️ Preloved.U — Marketplace Barang Bekas Mahasiswa

Platform jual-beli barang bekas khusus mahasiswa di lingkungan kampus.

## 📌 Latar Belakang

Jual-beli barang bekas (buku, elektronik, perabot kos) di kalangan mahasiswa selama ini masih mengandalkan story WhatsApp yang cepat hilang, tidak terorganisir, dan susah dicari kembali. Preloved.U hadir sebagai tempat terpusat untuk menjual dan mencari barang bekas.

## 🎯 Target Pengguna

Mahasiswa (sebagai penjual maupun pembeli) di lingkungan kampus.

## 💡 Solusi

Marketplace khusus mahasiswa untuk memposting, mencari, dan menghubungi penjual barang bekas, lengkap dengan kategori, status, dan detail kondisi barang.

## ✅ Fitur yang Sudah Ada

- Daftar akun dan login (wajib punya akun sebelum memposting barang)
- Post barang: nama, merk, ukuran, kondisi, harga, kategori, status, nomor WA, deskripsi, foto
- Status barang: Tersedia / Nego / Terjual
- Pencarian dan filter kategori (Buku, Elektronik, Perabot Kos, Favorit)
- Detail barang: harga, merk, ukuran, kondisi, kategori, deskripsi
- Wishlist (simpan barang favorit)
- Hubungi penjual lewat WhatsApp

## Sprint 06 (Week 7: Dari OOP menjadi MVC dengan PHP)

Implementasi konsep **Model–View–Controller (MVC)** dalam pengembangan aplikasi web menggunakan PHP. Sprint ini berfokus pada pemisahan tanggung jawab antara pengelolaan data, tampilan, dan alur proses aplikasi agar kode lebih terstruktur, mudah dikelola, dan dikembangkan.

### 🧩 Task 01: Design the MVC Structure

- Memahami konsep arsitektur Model–View–Controller (MVC).
- Memisahkan struktur aplikasi menjadi tiga komponen utama: Model, View, dan Controller.
- Menentukan tanggung jawab masing-masing komponen.
- Membuat struktur folder dan file untuk Model, View, dan Controller.

**Implementasi di Preloved.U:**

| Komponen | File | Tanggung jawab |
|---|---|---|
| Model | `Model/Barang.php` | Data barang (property private, constructor, getter), aturan bisnis (`isTerjual()`, `hasFoto()`, `getLinkWa()`, `cocok()`), dan data access (`Barang::semua()` membaca `barang.json`, `Barang::saring()` memfilter data) |
| View | `View/barang-page.php`, `View/kartu-barang.php`, `View/dialogs.php` | Hanya menampilkan data sebagai HTML: halaman utama, kartu barang, dan dialog |
| Controller | `Controller/BarangController.php` | Menerima request (`?q=` dan `?kategori=`), meminta data ke Model, lalu mengirimkannya ke View |

### ⚙️ Task 02: Build the Controller

- Membuat Controller untuk menangani request dari pengguna.
- Mengatur alur proses aplikasi melalui Controller.
- Membuat method untuk menjalankan proses aplikasi.
- Menghubungkan Controller dengan Model.
- Mengirimkan data dari Controller menuju View.

**Implementasi:** `BarangController::index()` membaca input URL, memanggil `Barang::semua()` dan `Barang::saring()`, lalu mengirim hasilnya ke View lewat method `render()`. Jika `barang.json` tidak ditemukan atau rusak, Controller menyiapkan pesan error untuk View.

### 🔗 Task 03: Connect Model, Controller & View

- Menghubungkan Model, Controller, dan View agar dapat bekerja secara terintegrasi.
- Model bertanggung jawab mengelola data aplikasi.
- Controller menangani request dan memproses data melalui Model.
- View menerima data dari Controller dan menampilkannya sebagai halaman HTML.
- Memastikan data dapat ditampilkan melalui alur MVC tanpa error.

**Implementasi:** `index.php` hanya memanggil `BarangController`. Method `renderKartu()` yang sebelumnya berada di class `Barang` (Week 6) dipindahkan ke `View/kartu-barang.php`, sehingga Model tidak lagi berisi HTML.

### 🎨 Task 04: Demonstrate MVC Flow

- Menjalankan aplikasi dengan struktur MVC.
- Memahami alur komunikasi User → Request → Controller → Model → View.
- Menampilkan data yang berasal dari Model melalui View.
- Menjelaskan fungsi dan tanggung jawab masing-masing komponen MVC.

**Alur request:**

```
User → index.php → BarangController::index()
                        │
                        ├─ ambil input URL (q, kategori)
                        ├─ Barang::semua()  → barang.json → object Barang
                        ├─ Barang::saring() → filter kata kunci + kategori
                        ▼
                   View/barang-page.php → kartu-barang.php → HTML → User
```

### ✅ Task 05: Review & Completion Checklist

- Memastikan konsep MVC diterapkan dengan benar.
- Memastikan Model memiliki tanggung jawab yang jelas.
- Memastikan View berfokus pada tampilan.
- Memastikan Controller menangani alur aplikasi.
- Memastikan data tidak tercampur dengan tampilan.
- Menguji aplikasi agar berjalan tanpa error.
- Melakukan commit dan push hasil pekerjaan ke GitHub.

**Output:** Aplikasi web berbasis MVC dengan pemisahan Model, View, dan Controller, alur request yang terstruktur, serta hasil implementasi dan dokumentasi melalui GitHub.

## Sprint 07 (Pertemuan 10: Request & Validation, RESTful API)

Menambahkan validasi request dan membangun RESTful API (kini untuk data **Barang**, lihat Sprint 10).

> **Catatan implementasi:** project ini PHP native (bukan Laravel), jadi alur dan sintaks yang diminta task (`Route`, `Barang::create()`, `findOrFail()`, `$request->validate()`, `Route::apiResource()`) disediakan lewat lapisan kecil di folder `app/` dengan namespace dan nama class yang sama seperti di Laravel. Kode di controller bisa dibaca dan dipindah ke Laravel hampir tanpa perubahan.

**Alur:** `Route → Controller (BarangApiController) → Eloquent (Barang) → Database → Response`

### ✅ Task 02: Add Request & Validation

`store()` dan `update()` memvalidasi input sebelum disimpan:

```php
$request->validate([
    'nama'      => 'required|max:100',
    'deskripsi' => 'required',
]);
```

| Kasus | Hasil |
|---|---|
| Input valid (POST) | `201` `{"message": "Berhasil", "data": {...}}` |
| Input kosong | `422` `{"message": "The given data was invalid.", "errors": {"nama": ["Nama wajib diisi."], "deskripsi": ["Deskripsi wajib diisi."]}}` |
| Nama > 100 karakter | `422` `{"errors": {"nama": ["Nama maksimal 100 karakter."]}}` |

Di halaman web, error tampil di bawah field dan input lama tetap terisi. Pesan ada di `resources/lang/validation.php`.

**HTTP status code yang dipakai API:**

| Kode | Arti | Kapan terjadi |
|---|---|---|
| `200` | OK | GET, PUT/PATCH, dan DELETE berhasil |
| `201` | Created | POST `/api/barang` berhasil membuat data |
| `404` | Not Found | `{id}` tidak ada (`findOrFail`), atau endpoint `/api/...` tidak terdaftar |
| `405` | Method Not Allowed | URL ada tetapi method salah |
| `422` | Validation Error | Input tidak memenuhi aturan validasi |
| `500` | Server Error | Kesalahan tak terduga di server |

## Sprint 08 (JWT Authentication untuk RESTful API)

Mengamankan API dengan **JWT (JSON Web Token)**: pengguna login lewat `POST /api/login`, menerima token, lalu menyertakannya di header `Authorization: Bearer <token>` untuk mengakses API penjual (barang, pesanan, dasbor). Token HS256 dibuat dan diverifikasi oleh `app/Support/Jwt.php` tanpa library eksternal.

**Alur:** `Login → Verify User → JWT → JSON Response`, lalu `Request → JWT Middleware → Valid? → API / 401 Unauthorized`

**Akun contoh (dibuat otomatis oleh migrasi):** `user@example.com` / `password`

### 🔐 Task 01: Implement JWT Login

`POST /api/login` ditangani `app/Http/Controllers/AuthController.php`:

1. **Login**: input divalidasi (`email` wajib & format email, `password` wajib).
2. **Verify User**: cari user di tabel `users` (`app/Models/User.php`), cocokkan password dengan `password_verify()` (password disimpan sebagai hash, bukan teks asli).
3. **JWT**: buat token berisi `iss`, `sub` (id user), `email`, `iat`, `exp` (default berlaku 60 menit).
4. **JSON Response**.

Request:

```json
{ "email": "user@example.com", "password": "password" }
```

Response `200 OK`:

```json
{ "access_token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...", "token_type": "bearer" }
```

| Skenario testing | Hasil |
|---|---|
| Email benar + password benar | `200` + `access_token` |
| JWT berhasil diperoleh | token 3 bagian (`header.payload.signature`) berawalan `eyJ` |
| Password salah | `401` `{"message": "Email atau password salah."}` |
| User tidak ditemukan | `401` dengan pesan yang sama (sengaja disamakan agar email terdaftar tidak bisa ditebak) |
| Input kosong / format email salah | `422` + daftar `errors` |

### 🧪 Task 03: Test JWT Authentication

Alur uji manual di **Postman** atau **Insomnia** (ubah variabel `base_url`), jalankan berurutan:

| Langkah | Request | Hasil yang diharapkan |
|---|---|---|
| 01 Login | `POST /api/login` (tab Body) | `200 OK` + `access_token` |
| 02 Copy Token | token disimpan otomatis ke variabel `access_token`, dipakai di tab **Authorization → Bearer Token** | token terisi |
| 03 GET /api/barang | header `Authorization: Bearer <token>` | `200` Success + `data` |
| 04 Remove Token | tanpa header `Authorization` | `401` `{"message": "Unauthorized"}` |
| 05 Invalid Token | `Authorization: Bearer invalidtoken` | `401` `{"message": "Token invalid"}` |

Folder **Task 01** (5 skenario login) dan **Task 02** (penolakan tiap method tanpa token + CRUD dengan token) juga tersedia; tiap request punya `pm.test`.

**Tanpa Postman:** jalankan server (`php -S localhost:8000 router.php`), lalu di terminal lain `php tests/jwt_api_test.php`. Skrip menguji seluruh checklist Task 01-03 (33 pengujian). Hasil terakhir ada di `docs/hasil-uji-jwt.txt`.

**Keamanan:** secret JWT dibaca dari `config/auth.php`. Untuk selain pengembangan lokal, set environment variable `JWT_SECRET` (string acak, minimal 32 karakter). Masa berlaku token bisa diatur lewat `JWT_TTL` (detik).

## Sprint 10 (Integrasi Frontend: CORS, Fetch API, CRUD, dan JWT)

Frontend di folder `frontend/` (HTML, CSS, JavaScript murni) berjalan di `http://localhost:3000` dan mengelola **barang bekas yang dijual di Preloved.U** lewat RESTful API di `http://localhost:8000`. Keduanya beda *origin* (beda port), sehingga browser hanya meneruskan response API ke JavaScript jika server mengizinkannya lewat CORS.

**Alur:** `Frontend (:3000) -> Fetch API -> CORS -> JWT Middleware -> BarangApiController -> Eloquent (Barang) -> Database -> JSON -> render di halaman`

### 📦 API Barang (`/api/barang`)

Tabel `barang` dibuat otomatis oleh migrasi `2026_12_07_000001_create_barang_table` dan diisi dari `barang.json`, jadi data awalnya sama dengan halaman utama. Semua endpoint dilindungi JWT (Bearer token).

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/barang` | daftar barang |
| POST | `/api/barang` | tambah barang (201) |
| GET | `/api/barang/{id}` | detail barang |
| PUT | `/api/barang/{id}` | ubah barang |
| DELETE | `/api/barang/{id}` | hapus barang |

Field: `nama`, `merk`, `ukuran`, `kondisi`, `harga` (bilangan bulat 0 s.d. 1 miliar), `kategori` (`buku`/`elektronik`/`perabot`), `status` (`tersedia`/`nego`/`terjual`), `wa` (dinormalisasi ke format `62xxxxxxxxxx`), `deskripsi`, dan `foto` (opsional, maks. 2 MB; respons berisi `foto_url`).

### 🌐 Task 01: Configure CORS

- `config/cors.php`: `allowed_origins` berisi `http://localhost:3000` (bisa diganti lewat environment variable `CORS_ALLOWED_ORIGINS`, dipisah koma), plus `allowed_methods`, `allowed_headers` (termasuk `Authorization` untuk JWT), dan `max_age`.
- `app/Http/Middleware/CorsMiddleware.php`: dipanggil di `index.php` **sebelum** route dan JWT middleware.

```php
'allowed_origins' => [
    'http://localhost:3000',
],
```

| Kondisi | Hasil |
|---|---|
| Preflight `OPTIONS /api/...` dari origin yang diizinkan | `204` + `Access-Control-Allow-Origin/Methods/Headers/Max-Age` (tanpa token, tidak kena `401`) |
| Preflight dari origin lain | `403`, tanpa header izin (browser memblokir) |
| Request asli (200, 201, 401, 404, 422, ...) dari origin yang diizinkan | `Access-Control-Allow-Origin: http://localhost:3000` + `Vary: Origin` |
| Tanpa header `Origin` (Postman, curl) | berjalan normal, tanpa header CORS |

Preflight diperlukan karena frontend mengirim header `Authorization` dan body JSON. Response `401`/`422`/`404` juga diberi header CORS agar frontend bisa membaca pesannya, bukan melihat "CORS error". Jika origin frontend tidak terdaftar, browser menampilkan `blocked by CORS policy` dan frontend menampilkan pesan "Tidak dapat terhubung ke API".

### 📥 Task 02: Consume API (GET)

`frontend/app.js` memakai Fetch API untuk `GET /api/barang`, membaca JSON, lalu `renderBarangList()` membuat kartu barang (foto, nama, harga rupiah, status, kategori, tombol WhatsApp) secara dinamis, tanpa data hard-code di HTML. Karena API dilindungi JWT, request menyertakan header `Authorization`:

```js
fetch('http://localhost:8000/api/barang', {
  headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
})
  .then(response => response.json())
  .then(data => renderBarangList(data.data));
```

(Pada kode aplikasi, pemanggilan ini dibungkus fungsi `api()` yang juga menangani error.) Teks dari API dipasang dengan `textContent`, bukan `innerHTML`, sehingga aman dari XSS. Ada juga kolom cari dan filter kategori (dikerjakan di browser dari data yang sudah dimuat).

### 🔁 Task 03: Connect CRUD to Frontend

| Aksi di UI | Endpoint | Sukses | Error yang ditangani |
|---|---|---|---|
| Halaman dimuat / Muat ulang | `GET /api/barang` | daftar tampil | pesan gagal muat, `401` -> login |
| Simpan (form tambah) | `POST /api/barang` | `201`, toast, daftar diperbarui | `422` -> pesan di bawah field |
| Edit (mengisi form) | `GET /api/barang/{id}` | form terisi | `404` -> daftar dimuat ulang |
| Simpan Perubahan | `PUT /api/barang/{id}` | `200`, toast, daftar diperbarui | `422`, `404` |
| Hapus (dengan konfirmasi) | `DELETE /api/barang/{id}` | `200`, kartu hilang | `404`, error server |

Foto bersifat opsional. Tanpa foto, data dikirim sebagai JSON. Dengan foto, dikirim `multipart/form-data`; untuk update dengan foto dipakai `POST` + field `_method=PUT` karena PHP tidak membaca multipart pada method `PUT` asli. Foto bawaan di folder `img/` tidak pernah ikut terhapus saat barang dihapus atau fotonya diganti.

### 🔑 JWT di Frontend

Form login memanggil `POST /api/login`, menyimpan `access_token` di `sessionStorage` (hilang saat tab ditutup), lalu menyertakannya sebagai `Authorization: Bearer <token>` pada semua request barang. Jika server menjawab `401` (token invalid/kedaluwarsa), token dihapus dan pengguna dikembalikan ke halaman login. Akun contoh: `user@example.com` / `password`.

### ▶️ Menjalankan dan Menguji

Buka **dua terminal** di folder project:

```
php -S localhost:8000 router.php        # API
php -S localhost:3000 -t frontend       # frontend
```

Buka `http://localhost:3000`, masuk dengan akun contoh, lalu coba tambah, ubah, dan hapus barang. Cek tab **Network** di DevTools: response API membawa `Access-Control-Allow-Origin`, dan tab **Console** tidak menampilkan CORS error. Origin `localhost` dan `127.0.0.1` dianggap berbeda; buka lewat `localhost` (atau tambahkan origin lain di `config/cors.php`).

| Tes | Perintah | Hasil |
|---|---|---|
| CORS (preflight + header) | `php tests/cors_test.php` | `docs/hasil-uji-cors.txt` |
| API barang (CRUD, JWT, validasi) | `php tests/barang_api_test.php` | `docs/hasil-uji-barang-api.txt` |
| Frontend di browser (opsional, Playwright) | `python tests/e2e_frontend.py` | `docs/hasil-uji-frontend.txt`, screenshot di `docs/bukti-frontend/` |

Perbaikan kecil: `router.php` kini men-decode URL sehingga foto berspasi seperti `img/buku 1.jpg` ikut tampil saat memakai `php -S`, dan menolak path yang mengandung `..`.

## 🚧 Belum Ada / Rencana

- Menghubungkan login web (saat ini `localStorage`) dengan JWT, plus endpoint registrasi, logout, dan refresh token
- Verifikasi email kampus
- Rating sederhana setelah transaksi
- Chat langsung di platform (fitur lanjutan)
- Deployment

## 🛠️ Tech Stack

- **Frontend:** HTML (semantic), CSS (responsive), JavaScript (DOM, event handling, Fetch API)
- **Backend:** PHP (OOP, arsitektur MVC, RESTful API, validasi request)
- **Database:** JSON (data barang); SQLite/MySQL via PDO (barang, akun, pesan, pesanan, ulasan); file foto di `storage/app/public`
- **Autentikasi:** JWT HS256 (login, middleware Bearer token)
- **Lintas origin:** CORS (`config/cors.php`, `CorsMiddleware`)
- **API Testing:** Postman / Insomnia
- **Version Control:** Git & GitHub

## ▶️ Cara Menjalankan

Halaman ini memakai PHP, jadi **harus dijalankan lewat server PHP**. Membuka `index.php` dengan dobel klik atau dengan ekstensi Live Server **tidak akan menjalankan PHP** (yang tampil kode mentah atau halaman kosong).

**Opsi 1 — XAMPP**

1. Salin folder project ke `C:\xampp\htdocs\`
2. Jalankan **Apache** dari XAMPP Control Panel
3. Buka `http://localhost/NAMA_FOLDER/index.php` (portal penjual: `http://localhost/NAMA_FOLDER/penjual`, API: `http://localhost/NAMA_FOLDER/api/...`)

**Opsi 2 — Laragon**

1. Salin folder project ke `C:\laragon\www\`
2. Klik **Start All**, lalu buka `http://localhost/NAMA_FOLDER/`

**Opsi 3 — PHP CLI (kalau PHP sudah terpasang)**

Buka terminal di folder project, lalu jalankan:

```
php -S localhost:8000 router.php
```

(`router.php` wajib agar URL seperti `/penjual` dan `/api/barang` terbaca.) Ekstensi PHP `pdo_sqlite` harus aktif (bawaan XAMPP/Laragon).

Buka `http://localhost:8000` di browser.

> **Catatan:** Akun, barang yang diposting, dan favorit disimpan di `localStorage` browser masing-masing, jadi hanya berlaku di perangkat yang dipakai. Ini simulasi untuk tahap sebelum database.

## 📂 Struktur Folder

```
Preloved.U/
├── index.php                  # pintu masuk: halaman Barang (BarangController) dan router
├── router.php                 # router untuk `php -S` (URL /penjual, /kategori/..., /api/...)
├── functions.php              # helper tampilan: e(), formatRupiah(), urlFilter(), pesanKosong()
├── Model/Barang.php           # MODEL Barang (data, aturan bisnis, akses barang.json)
├── View/                      # VIEW Barang: barang-page, kartu-barang, dialogs
├── Controller/
│   └── BarangController.php   # CONTROLLER Barang: request → Model → View
├── app/                       # lapisan bergaya Laravel (Pertemuan 10)
│   ├── bootstrap.php          # autoloader, helper, session
│   ├── helpers.php            # view(), response(), redirect(), old(), errors()
│   ├── Http/
│   │   ├── Controllers/               # Auth, BarangApi, Pesan (DM), Pesanan, Ulasan, Penjual (dasbor), Seo, Toko
│   │   ├── Controllers/AuthController.php      # POST /api/login (JWT)
│   │   ├── Controllers/StorageController.php   # GET /storage/... (menampilkan gambar upload)
│   │   ├── Middleware/JwtMiddleware.php        # cek Bearer token -> 401 jika gagal
│   │   ├── Controllers/BarangApiController.php # API CRUD barang (JSON, dilindungi JWT)
│   │   ├── Middleware/CorsMiddleware.php       # preflight OPTIONS + header CORS (config/cors.php)
│   │   ├── Request.php        # input request, file upload, validate()
│   │   ├── UploadedFile.php   # file upload (cek isi, simpan ke storage)
│   │   ├── Response.php       # response HTML/JSON/redirect
│   │   └── ValidationException.php
│   ├── Models/                # Model dasar (gaya Eloquent), Barang, User
│   ├── Database/              # Connection (PDO), Migrator
│   └── Support/               # Route (+ middleware group), Validator, Storage, Jwt, JwtException
├── routes/
│   ├── web.php                # halaman toko, /penjual, /robots.txt, /sitemap.xml
│   └── api.php                # API JWT: auth, barang, pesan, pesanan, dasbor penjual
├── resources/
│   └── lang/validation.php    # pesan validasi bahasa Indonesia
│   └── lang/validation.php    # pesan validasi (Bahasa Indonesia)
├── database/
│   ├── migrations/            # migrasi: users, barang, pesan, pesanan, ulasan, dst.
│   └── migrate.php
├── config/database.php        # koneksi SQLite / MySQL
├── config/auth.php            # secret, masa berlaku, dan issuer JWT
├── config/cors.php            # origin, method, dan header yang diizinkan CORS
├── tema.css                   # palet Navy Blue, tipografi, bayangan, gradien (satu sumber; ubah warna di sini)
├── market.css                 # tampilan toko (beranda, detail barang, keranjang)
├── klien.js / pesan.js        # klien API per peran + komponen direct message (dipakai toko dan portal)
├── beranda.js / produk.js / keranjang.js / pembeli.js / penjual.js   # logika per halaman (script.js = bagian bersama toko)
├── penjual.css                # tampilan portal penjual (/penjual)
├── View/partials/             # head, header, footer, scripts bersama
├── config/seo.php             # title, meta description, dan H1 per halaman; domain publik (APP_URL)
├── tools/optimize-images.php  # resize + konversi foto barang ke WebP (php tools/optimize-images.php --apply)
├── frontend/                  # frontend (localhost:3000): index.html, style.css, app.js (Fetch API + JWT)
├── storage/app/public/        # file upload (foto barang), isi diabaikan git
├── tests/jwt_api_test.php     # uji otomatis Task 01-03 (php tests/jwt_api_test.php)
├── tests/cors_test.php        # uji otomatis CORS (php tests/cors_test.php)
├── tests/barang_api_test.php  # uji otomatis API barang (php tests/barang_api_test.php)
├── tests/e2e_frontend.py      # uji browser (Playwright) untuk frontend, opsional
├── docs/                      # koleksi Postman, hasil uji (jwt, cors, frontend), bukti-frontend/ (screenshot)
├── barang.json                # data barang (sumber data object)
├── style.css                  # gaya dasar dan dialog
├── script.js                  # interaksi (popup, favorit, akun, post barang)
├── img/                       # foto barang
└── README.md
```

=======
<div align="center">

# 🛍️ Preloved.U

### Marketplace Barang Bekas Khusus Mahasiswa

[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![SQLite](https://img.shields.io/badge/SQLite-Auto-003B57?logo=sqlite&logoColor=white)](https://www.sqlite.org/)
[![JWT](https://img.shields.io/badge/Auth-JWT-000000?logo=jsonwebtokens&logoColor=white)](https://jwt.io/)
[![Status](https://img.shields.io/badge/Status-Selesai-22c55e)](https://github.com/Buckets10/Preloved.U)
[![Sprint](https://img.shields.io/badge/Sprint-01_to_13-2563eb)](https://github.com/Buckets10/Preloved.U)
[![CI](https://github.com/Buckets10/Preloved.U/actions/workflows/ci.yml/badge.svg)](https://github.com/Buckets10/Preloved.U/actions/workflows/ci.yml)

**Temukan, jual, dan hubungi penjual barang bekas mahasiswa dengan lebih mudah.**

[Cara Menjalankan](#-cara-menjalankan) ·
[Fitur](#-fitur-utama) ·
[API](#-endpoint-api) ·
[Pengujian](#-pengujian) ·
[Progres](#-progres-sprint)

</div>

---

## ✨ Tentang Project

**Preloved.U** adalah marketplace barang bekas untuk mahasiswa. Platform ini membantu mahasiswa mencari buku kuliah, elektronik, dan perabot kos dengan harga terjangkau, sekaligus memudahkan penjual memposting barang dan menghubungi pembeli melalui WhatsApp.

Project ini dibuat dengan **PHP Native**, arsitektur **MVC**, RESTful API, JWT Authentication, SQLite/MySQL, dan frontend JavaScript murni.

---

## 🚀 Fitur Utama

| Area | Fitur |
|---|---|
| 🛒 Marketplace | Pencarian, filter kategori, wishlist, detail barang, status tersedia/nego/terjual |
| 👤 Akun | Registrasi, login database, akun lintas port 8000 dan 3000 |
| 🔐 API Security | JWT HS256, Bearer Token, middleware autentikasi |
| 📦 CRUD | CRUD Program dan CRUD Barang melalui RESTful API |
| 🖼️ Upload | Validasi gambar, penyimpanan aman, tampilan gambar |
| 🌐 CORS | Mendukung `localhost:3000` dan `127.0.0.1:3000` |
| 🔎 SEO | Title, description, canonical, robots, sitemap, Open Graph, Twitter Card, JSON-LD |
| ⚡ Performa | WebP, lazy-loading, decoding async, width/height, cache, kompresi |
| 🧪 Testing | JWT, CORS, API barang, upload, SEO, dan frontend browser |

---

## 🧭 Alur Akun

```text
Daftar di localhost:8000
        │
        ▼
POST /api/register
        │
        ▼
Akun tersimpan ke tabel users
        │
        ▼
Login di localhost:3000
        │
        ▼
POST /api/login → JWT
        │
        ▼
CRUD Barang melalui Bearer Token
```

> Akun baru yang didaftarkan di port **8000** dapat langsung dipakai untuk login di port **3000**.

---

## 🛠️ Teknologi

<div align="center">

| Backend | Frontend | Database | Security | Testing |
|---|---|---|---|---|
| PHP Native | HTML Semantic | SQLite | JWT HS256 | PHP Test Scripts |
| MVC | CSS Responsive | MySQL/PDO | Bearer Token | Playwright |
| RESTful API | JavaScript | JSON | CORS | Postman |

</div>

---

## ▶️ Cara Menjalankan

### Persyaratan

- PHP 8.x
- Ekstensi `pdo_sqlite`
- Browser modern

### 1️⃣ Jalankan server utama

```powershell
cd C:\Kuliah\Preloved.U_PemWeb_Teori\Preloved.U
php -S localhost:8000 router.php
```

Buka:

```text
http://localhost:8000
```

Server utama menyediakan marketplace, registrasi, login, API, sitemap, dan robots.txt.

### 2️⃣ Jalankan frontend barang

Buka terminal kedua:

```powershell
cd C:\Kuliah\Preloved.U_PemWeb_Teori\Preloved.U
php -S localhost:3000 -t frontend
```

Buka salah satu:

```text
http://localhost:3000
http://127.0.0.1:3000
```

### 3️⃣ Login

Akun contoh bawaan:

```text
Email    : user@example.com
Password : password
```

Atau daftar akun baru melalui `http://localhost:8000`, lalu gunakan akun tersebut untuk login di `http://localhost:3000`.

> Database SQLite dibuat otomatis saat aplikasi pertama kali dijalankan.

---

## 🔌 Endpoint API

### Authentication

| Method | Endpoint | Keterangan |
|---|---|---|
| `POST` | `/api/register` | Registrasi akun |
| `POST` | `/api/login` | Login dan mendapatkan JWT |

### Program

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/programs` | Ambil semua program |
| `POST` | `/api/programs` | Tambah program |
| `GET` | `/api/programs/{id}` | Detail program |
| `PUT/PATCH` | `/api/programs/{id}` | Ubah program |
| `DELETE` | `/api/programs/{id}` | Hapus program |

### Barang

| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/barang` | Ambil semua barang |
| `POST` | `/api/barang` | Tambah barang |
| `GET` | `/api/barang/{id}` | Detail barang |
| `PUT/PATCH` | `/api/barang/{id}` | Ubah barang |
| `DELETE` | `/api/barang/{id}` | Hapus barang |

Endpoint Program dan Barang dilindungi JWT:

```text
Authorization: Bearer <access_token>
```

---

## 🧪 Pengujian

Dengan server `localhost:8000` tetap berjalan:

```powershell
php tests/jwt_api_test.php
php tests/cors_test.php
php tests/barang_api_test.php
php tests/upload_test.php
php tests/seo_test.php
```

Untuk uji browser frontend:

```powershell
python tests/e2e_frontend.py
```

| Pengujian | Hasil |
|---|---|
| JWT & registrasi | 37 lulus |
| CORS | 33 lulus |
| SEO & frontend | 28 lulus |

---

## ⚙️ Konfigurasi Production

### Domain publik

```powershell
$env:APP_URL="https://domain-preloved-u.com"
```

### Database MySQL

```powershell
$env:DB_CONNECTION="mysql"
$env:DB_HOST="127.0.0.1"
$env:DB_DATABASE="preloved_u"
$env:DB_USERNAME="root"
$env:DB_PASSWORD=""
```

### JWT secret

```powershell
$env:JWT_SECRET="secret-random-minimal-32-karakter"
```

### Origin frontend produksi

```powershell
$env:CORS_ALLOWED_ORIGINS="https://frontend-domain.com"
```

---

## 📂 Struktur Project

```text
Preloved.U/
├── index.php              # Front controller
├── router.php             # Router PHP built-in server
├── Controller/            # Controller MVC utama
├── Model/                 # Model barang JSON
├── View/                  # Tampilan marketplace
├── app/
│   ├── Http/              # Request, Response, Controller, Middleware
│   ├── Models/            # Model database
│   ├── Database/          # Connection dan Migrator
│   └── Support/           # Route, JWT, Validator, Storage
├── routes/                # Route web dan API
├── config/                # Database, auth, CORS, SEO
├── database/migrations/   # Migrasi tabel
├── resources/views/       # Tampilan Program
├── frontend/              # Frontend CRUD barang
├── storage/               # File upload
├── tests/                 # Uji otomatis
├── docs/                  # Dokumentasi dan hasil uji
├── barang.json            # Data barang awal
└── README.md
```

---

## 📅 Progres Sprint

| Sprint | Status | Hasil |
|---|---|---|
| 01 | ✅ Selesai | HTML semantic & CSS responsive |
| 02 | ✅ Selesai | Interaksi JavaScript |
| 03 | ✅ Selesai | Fetch API, loading & error state |
| 04 | ✅ Selesai | Server-side PHP |
| 05 | ✅ Selesai | OOP PHP |
| 06 | ✅ Selesai | MVC |
| 07 | ✅ Selesai | CRUD, validasi & RESTful API |
| 08 | ✅ Selesai | JWT Authentication |
| 09 | ✅ Selesai | File upload gambar |
| 10 | ✅ Selesai | Frontend barang, CORS, CRUD & JWT |
| 11 | ✅ Selesai | SEO & technical SEO |
| 12 / Week 14 | ✅ Selesai | Optimasi SEO & frontend |
| 13 | ✅ Selesai | Paginasi & filter API, rate limit login, CI |

---

>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
## 👥 Tim Pengembang

| Nama | NIM |
|---|---|
| Mukhammad Farhan Prayoga | 220 |
| Zinedine Rivan Abdus Syukur | 364 |
| Rafi Chesta Adabi | 376 |

<<<<<<< HEAD
## 📅 Progres

| Pertemuan | Sprint | Status |
|---|---|---|
| 1 | Kickoff: Product Canvas dan repository | Selesai |
| 2 | Sprint 01: HTML semantic dan CSS responsive | Selesai |
| 3 | Sprint 02: interaksi dengan JavaScript | Selesai |
| 4 | Sprint 03: Fetch API, loading & error state | Selesai |
| 5 | Sprint 04: server-side dengan PHP | Selesai |
| 6 | Sprint 05: Object-Oriented Programming (OOP) dengan PHP | Selesai |
| 7 | Sprint 06: Dari OOP menjadi MVC | Selesai |
| 9 | Migration, Model, Eloquent, dan CRUD (dasar Program) | Selesai |
| 10 | Sprint 07: CRUD di Controller, Request & Validation, RESTful API | Selesai |
| 11 | Sprint 08: JWT Authentication (login, proteksi API, pengujian) | Selesai |
| 12 | Sprint 09: File Upload gambar (kini untuk foto barang) | Selesai |
| 13 | Sprint 10: Integrasi frontend barang (CORS, Fetch API, CRUD, JWT) | Selesai |

## 📄 Mata Kuliah

Pemrograman Web, Teknik Informatika
## Dokumentasi tambahan
- Deck materi Pertemuan 12 (File Storage & File Upload): `docs/pertemuan-12-deck.html`
- Dokumen sprint lama (08–10) dan berkas `docs/hasil-uji-*.txt` masih menyebut fitur Program yang sudah dihapus di Sprint 12; dibiarkan sebagai riwayat.
- Catatan Sprint 08 (JWT authentication): `docs/sprint-08-jwt-catatan.md`
- Catatan Sprint 10 (Barang API & frontend): `docs/sprint-10-barang-api-catatan.md`
- Catatan Sprint 11 (Optimasi SEO: title, meta, canonical, sitemap, robots.txt, gambar): `docs/sprint-11-seo-catatan.md`
- Catatan Sprint 12 (marketplace: akun pembeli/penjual terpisah, dasbor penjual, direct message, pesanan, rating): `docs/sprint-12-marketplace-catatan.md`
=======
---

<div align="center">

### 🎓 Pemrograman Web — Teknik Informatika

**Preloved.U — Barang Bekas, Harga Bersahabat, Mahasiswa Terhubung.**

</div>
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
