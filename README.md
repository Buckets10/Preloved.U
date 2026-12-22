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

## 👥 Tim Pengembang

| Nama | NIM |
|---|---|
| Mukhammad Farhan Prayoga | 220 |
| Zinedine Rivan Abdus Syukur | 364 |
| Rafi Chesta Adabi | 376 |

---

<div align="center">

### 🎓 Pemrograman Web — Teknik Informatika

**Preloved.U — Barang Bekas, Harga Bersahabat, Mahasiswa Terhubung.**

</div>
