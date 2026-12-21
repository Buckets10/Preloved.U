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

## Sprint 07 (Pertemuan 10: CRUD di Controller, Request & Validation, RESTful API)

Memindahkan proses CRUD ke `ProgramController`, menambahkan validasi, lalu membangun RESTful API untuk data **Program** (kolom `id`, `nama`, `deskripsi`).

> **Catatan implementasi:** project ini PHP native (bukan Laravel), jadi alur dan sintaks yang diminta task (`Route`, `Program::create()`, `findOrFail()`, `$request->validate()`, `Route::apiResource()`) disediakan lewat lapisan kecil di folder `app/` dengan namespace dan nama class yang sama seperti di Laravel. Kode di controller bisa dibaca dan dipindah ke Laravel hampir tanpa perubahan.

**Alur:** `Route → Controller (ProgramController) → Eloquent (Program) → Database → Response`

### 🧩 Task 01: Move CRUD into Controller

`app/Http/Controllers/ProgramController.php` berisi seluruh proses CRUD:

| Method | Fungsi | Route web |
|---|---|---|
| `index()` | READ: daftar program | `GET /programs` |
| `create()` | FORM: form tambah | `GET /programs/create` |
| `store(Request $request)` | CREATE: simpan | `POST /programs` |
| `edit($id)` | FORM EDIT | `GET /programs/{id}/edit` |
| `update(Request $request, $id)` | UPDATE | `PUT /programs/{id}` |
| `destroy($id)` | DELETE | `DELETE /programs/{id}` |

Route didaftarkan di `routes/web.php` (`Route::resource`), Model di `app/Models/Program.php`, tampilan di `resources/views/programs/`.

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
| `201` | Created | POST `/api/programs` berhasil membuat data |
| `404` | Not Found | `{id}` tidak ada (`findOrFail`), atau endpoint `/api/...` tidak terdaftar |
| `405` | Method Not Allowed | URL ada tetapi method salah |
| `422` | Validation Error | Input tidak memenuhi aturan validasi |
| `500` | Server Error | Kesalahan tak terduga di server |

### 🌐 Task 03: Build RESTful Program API

`routes/api.php`: `Route::apiResource('programs', ProgramController::class);` (otomatis berawalan `/api`)

| Method | Endpoint | Fungsi |
|---|---|---|
| GET | `/api/programs` | Ambil semua program |
| POST | `/api/programs` | Buat program baru |
| GET | `/api/programs/{id}` | Detail program |
| PUT / PATCH | `/api/programs/{id}` | Ubah program |
| DELETE | `/api/programs/{id}` | Hapus program |

Contoh `GET /api/programs`:

```json
{
    "data": [
        { "id": 1, "nama": "Pendidikan", "deskripsi": "Program di bidang pendidikan." },
        { "id": 2, "nama": "Kesehatan",  "deskripsi": "Program di bidang kesehatan." }
    ]
}
```

**Testing API:** (tiap request punya `pm.test` untuk status code, termasuk 404 dan 422; tambahkan tangkapan layar hasil run Postman Anda ke `docs/screenshots/`) import `docs/Preloved.U-Program-API.postman_collection.json` ke **Postman** atau **Insomnia**, lalu ubah variabel `base_url`.

**Database:** default SQLite (`database/database.sqlite`, dibuat otomatis beserta 2 data contoh). Untuk MySQL, set `DB_CONNECTION=mysql` (host/user/password di `config/database.php`). Migrasi: `database/migrations/`, bisa dijalankan manual dengan `php database/migrate.php`.

## Sprint 08 (JWT Authentication untuk RESTful API)

Mengamankan API dengan **JWT (JSON Web Token)**: pengguna login lewat `POST /api/login`, menerima token, lalu menyertakannya di header `Authorization: Bearer <token>` untuk mengakses Program API. Token HS256 dibuat dan diverifikasi oleh `app/Support/Jwt.php` tanpa library eksternal.

**Alur:** `Login → Verify User → JWT → JSON Response`, lalu `Request → JWT Middleware → Valid? → API / 401 Unauthorized`

**Akun contoh (dibuat otomatis oleh migrasi):** `user@example.com` / `password`

Registrasi dari halaman utama (`http://localhost:8000`) menyimpan akun ke tabel `users`.
Akunnya juga dapat dipakai untuk login pada frontend barang (`http://localhost:3000`)
karena kedua halaman memakai endpoint `POST /api/login` yang sama. Akun lama yang
sebelumnya hanya tersimpan di `localStorage` dipindahkan ke database saat login
pertama kali dengan password yang sama.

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

### 🛡️ Task 02: Protect Program API

`routes/api.php` membungkus `Route::apiResource('programs', ...)` dengan `Route::middleware('auth.jwt')->group(...)`. Middleware `app/Http/Middleware/JwtMiddleware.php` memeriksa token sebelum controller dijalankan. `POST /api/login` tetap publik.

| Kondisi | Hasil |
|---|---|
| Tanpa token | `401` `{"message": "Unauthorized"}` (ditolak) |
| Token invalid (salah format, signature diubah, secret lain, `alg: none`) | `401` `{"message": "Token invalid"}` (ditolak) |
| Token kedaluwarsa | `401` `{"message": "Token expired"}` (ditolak) |
| Token valid | request diteruskan ke `ProgramController` (diterima) |

Semua respons `401` menyertakan header `WWW-Authenticate: Bearer`. Endpoint yang dilindungi: `GET /api/programs`, `POST /api/programs`, `GET|PUT|PATCH|DELETE /api/programs/{id}`. Halaman web `/programs` tidak berubah.

### 🧪 Task 03: Test JWT Authentication

Import `docs/Preloved.U-Program-API.postman_collection.json` ke **Postman** atau **Insomnia**, ubah variabel `base_url`, lalu jalankan folder **Task 03** secara berurutan:

| Langkah | Request | Hasil yang diharapkan |
|---|---|---|
| 01 Login | `POST /api/login` (tab Body) | `200 OK` + `access_token` |
| 02 Copy Token | token disimpan otomatis ke variabel `access_token`, dipakai di tab **Authorization → Bearer Token** | token terisi |
| 03 GET /api/programs | header `Authorization: Bearer <token>` | `200` Success + `data` |
| 04 Remove Token | tanpa header `Authorization` | `401` `{"message": "Unauthorized"}` |
| 05 Invalid Token | `Authorization: Bearer invalidtoken` | `401` `{"message": "Token invalid"}` |

Folder **Task 01** (5 skenario login) dan **Task 02** (penolakan tiap method tanpa token + CRUD dengan token) juga tersedia; tiap request punya `pm.test`.

**Tanpa Postman:** jalankan server (`php -S localhost:8000 router.php`), lalu di terminal lain `php tests/jwt_api_test.php`. Skrip menguji seluruh checklist Task 01-03 (33 pengujian). Hasil terakhir ada di `docs/hasil-uji-jwt.txt`.

**Keamanan:** secret JWT dibaca dari `config/auth.php`. Untuk selain pengembangan lokal, set environment variable `JWT_SECRET` (string acak, minimal 32 karakter). Masa berlaku token bisa diatur lewat `JWT_TTL` (detik).

## Sprint 09 (File Upload: gambar Program)

Menambahkan gambar pada **Program**: kolom `image`, form upload, validasi file, dan tampilan gambar. Alur: `Form (multipart/form-data) -> Request -> Validation -> Storage -> path di Database -> View`.

### Add Image Field
Migration `database/migrations/2026_12_01_000001_add_image_to_programs_table.php` menambah kolom `image VARCHAR(255) NULL` pada tabel `programs` (jalan otomatis, atau `php database/migrate.php`). Yang disimpan di database hanya **path** (mis. `programs/ab12....jpg`), bukan file-nya. `image` masuk `$fillable` di `app/Models/Program.php`, sehingga bisa disimpan lewat `Program::create()` / `update()`. Data lama tetap valid (`image` = NULL).

### Build File Upload
`resources/views/programs/_form.php` memakai `enctype="multipart/form-data"` dan `<input type="file" name="image">`. `ProgramController::store()` mengambil file lewat `$request->file('image')`, lalu `->store('programs')` menyimpannya ke `storage/app/public/programs/` dengan nama acak. Ekstensi ditentukan dari isi file, bukan dari nama bawaan pengguna.

### Add File Validation
Aturan: `image` => `required|image|max:2048` (form tambah). Hasil:

| Kasus | Hasil |
|---|---|
| Tanpa file | Ditolak: "Gambar wajib dipilih. Silakan pilih file gambar terlebih dahulu." |
| Bukan gambar (`.txt`, atau teks yang diberi ekstensi `.jpg`) | Ditolak: "File yang dipilih bukan gambar. Gunakan file JPG, PNG, GIF, WEBP, atau BMP." |
| Lebih dari 2048 KB | Ditolak: "Ukuran gambar terlalu besar. Maksimal 2 MB (2048 KB)..." (termasuk file yang melebihi batas `php.ini`) |

Pesan tampil di bawah input file di form. Pada halaman edit, gambar boleh dikosongkan (gambar lama dipertahankan); jika diisi tetap divalidasi. Di **API** (`/api/programs`) gambar bersifat opsional agar klien API lama tetap jalan, tetapi bila dikirim (multipart) divalidasi dengan aturan yang sama dan gagal dengan `422` + `errors.image`. Untuk mewajibkannya di API, ubah `rules(!$request->isApi())` menjadi `rules(true)` di `ProgramController::store()`.

### Display Uploaded Image
Halaman `/programs` mengambil `image` dari database dan menampilkannya lewat `<img src=".../storage/programs/<file>">`. URL publik `/storage/{folder}/{file}` dilayani `StorageController` (pengganti `php artisan storage:link`, tanpa symlink sehingga aman di Windows/XAMPP). Folder `storage/app` sendiri diblokir dari akses langsung. Saat gambar diganti atau program dihapus, file lama ikut dibersihkan dari storage. Respons JSON API menyertakan `image` dan `image_url`.

**Testing:** jalankan server (`php -S localhost:8000 router.php`), lalu di terminal lain `php tests/upload_test.php` (32 pengujian, perlu ekstensi `curl`). Tes JWT lama tetap lulus (`php tests/jwt_api_test.php`, 33 pengujian).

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

Field: `nama`, `merk`, `ukuran`, `kondisi`, `harga` (bilangan bulat 0 s.d. 1 miliar), `kategori` (`buku`/`elektronik`/`perabot`), `status` (`tersedia`/`nego`/`terjual`), `wa` (dinormalisasi ke format `62xxxxxxxxxx`), `deskripsi`, dan `foto` (opsional, maks. 2 MB; respons berisi `foto_url`). Endpoint `/api/programs` dari sprint sebelumnya tetap ada.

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

Buka `http://localhost:3000` atau `http://127.0.0.1:3000`, masuk dengan akun contoh, lalu coba tambah, ubah, dan hapus barang. Kedua origin lokal sudah diizinkan di `config/cors.php`. Cek tab **Network** di DevTools: response API membawa `Access-Control-Allow-Origin`, dan tab **Console** tidak menampilkan CORS error. Untuk origin produksi, set `CORS_ALLOWED_ORIGINS`.

| Tes | Perintah | Hasil |
|---|---|---|
| CORS (preflight + header) | `php tests/cors_test.php` | `docs/hasil-uji-cors.txt` |
| API barang (CRUD, JWT, validasi) | `php tests/barang_api_test.php` | `docs/hasil-uji-barang-api.txt` |
| SEO & frontend (metadata, canonical, sitemap, WebP) | `php tests/seo_test.php` | Output terminal |
| Frontend di browser (opsional, Playwright) | `python tests/e2e_frontend.py` | `docs/hasil-uji-frontend.txt`, screenshot di `docs/bukti-frontend/` |

Perbaikan kecil: `router.php` kini men-decode URL sehingga foto berspasi seperti `img/buku 1.jpg` ikut tampil saat memakai `php -S`, dan menolak path yang mengandung `..`.

## 🚧 Belum Ada / Rencana

- Memindahkan data Barang dari `barang.json` ke database (saat ini hanya Program yang memakai SQLite/MySQL)
- CRUD dan REST API untuk Barang (pola yang sama seperti `ProgramController`)
- Menghubungkan login web (saat ini `localStorage`) dengan JWT, plus endpoint registrasi, logout, dan refresh token
- Verifikasi email kampus
- Rating sederhana setelah transaksi
- Chat langsung di platform (fitur lanjutan)
- Deployment

## 🛠️ Tech Stack

- **Frontend:** HTML (semantic), CSS (responsive), JavaScript (DOM, event handling, Fetch API)
- **Backend:** PHP (OOP, arsitektur MVC, RESTful API, validasi request)
- **Database:** JSON (data barang); SQLite/MySQL via PDO (data Program dan User); file gambar di `storage/app/public`
- **Autentikasi:** JWT HS256 (login, middleware Bearer token)
- **Lintas origin:** CORS (`config/cors.php`, `CorsMiddleware`)
- **API Testing:** Postman / Insomnia
- **Version Control:** Git & GitHub

## ▶️ Cara Menjalankan

Halaman ini memakai PHP, jadi **harus dijalankan lewat server PHP**. Membuka `index.php` dengan dobel klik atau dengan ekstensi Live Server **tidak akan menjalankan PHP** (yang tampil kode mentah atau halaman kosong).

**Opsi 1 — XAMPP**

1. Salin folder project ke `C:\xampp\htdocs\`
2. Jalankan **Apache** dari XAMPP Control Panel
3. Buka `http://localhost/NAMA_FOLDER/index.php` (halaman Program: `http://localhost/NAMA_FOLDER/programs`, API: `http://localhost/NAMA_FOLDER/api/programs`)

**Opsi 2 — Laragon**

1. Salin folder project ke `C:\laragon\www\`
2. Klik **Start All**, lalu buka `http://localhost/NAMA_FOLDER/`

**Opsi 3 — PHP CLI (kalau PHP sudah terpasang)**

Buka terminal di folder project, lalu jalankan:

```
php -S localhost:8000 router.php
```

(`router.php` wajib agar URL seperti `/programs` dan `/api/programs` terbaca.) Ekstensi PHP `pdo_sqlite` harus aktif (bawaan XAMPP/Laragon).

Buka `http://localhost:8000` di browser.

> **Catatan:** Akun, barang yang diposting, dan favorit disimpan di `localStorage` browser masing-masing, jadi hanya berlaku di perangkat yang dipakai. Ini simulasi untuk tahap sebelum database.

## 📂 Struktur Folder

```
Preloved.U/
├── index.php                  # pintu masuk: halaman Barang (BarangController) dan router
├── router.php                 # router untuk `php -S` (URL /programs dan /api/programs)
├── functions.php              # helper tampilan: e(), formatRupiah(), urlFilter(), pesanKosong()
├── Model/Barang.php           # MODEL Barang (data, aturan bisnis, akses barang.json)
├── View/                      # VIEW Barang: barang-page, kartu-barang, dialogs
├── Controller/
│   └── BarangController.php   # CONTROLLER Barang: request → Model → View
├── app/                       # lapisan bergaya Laravel (Pertemuan 10)
│   ├── bootstrap.php          # autoloader, helper, session
│   ├── helpers.php            # view(), response(), redirect(), old(), errors()
│   ├── Http/
│   │   ├── Controllers/ProgramController.php   # CRUD + validasi + API
│   │   ├── Controllers/AuthController.php      # POST /api/login (JWT)
│   │   ├── Controllers/StorageController.php   # GET /storage/... (menampilkan gambar upload)
│   │   ├── Middleware/JwtMiddleware.php        # cek Bearer token -> 401 jika gagal
│   │   ├── Controllers/BarangApiController.php # API CRUD barang (JSON, dilindungi JWT)
│   │   ├── Middleware/CorsMiddleware.php       # preflight OPTIONS + header CORS (config/cors.php)
│   │   ├── Request.php        # input request, file upload, validate()
│   │   ├── UploadedFile.php   # file upload (cek isi, simpan ke storage)
│   │   ├── Response.php       # response HTML/JSON/redirect
│   │   └── ValidationException.php
│   ├── Models/                # Model dasar (gaya Eloquent), Program, User
│   ├── Database/              # Connection (PDO), Migrator
│   └── Support/               # Route (+ middleware group), Validator, Storage, Jwt, JwtException
├── routes/
│   ├── web.php                # Route::resource('programs', ...)
│   └── api.php                # Route::apiResource('programs', ...)
├── resources/
│   ├── views/programs/        # index, create, edit, _form
│   ├── views/layouts/app.php
│   └── lang/validation.php    # pesan validasi (Bahasa Indonesia)
├── database/
│   ├── migrations/            # migrasi tabel programs dan users
│   └── migrate.php
├── config/database.php        # koneksi SQLite / MySQL
├── config/auth.php            # secret, masa berlaku, dan issuer JWT
├── config/cors.php            # origin, method, dan header yang diizinkan CORS
├── config/seo.php             # title, meta description, dan H1 per halaman; domain publik (APP_URL)
├── tools/optimize-images.php  # resize + konversi foto barang ke WebP (php tools/optimize-images.php --apply)
├── frontend/                  # frontend (localhost:3000): index.html, style.css, app.js (Fetch API + JWT)
├── storage/app/public/        # file upload (gambar program), isi diabaikan git
├── tests/jwt_api_test.php     # uji otomatis Task 01-03 (php tests/jwt_api_test.php)
├── tests/upload_test.php      # uji otomatis upload gambar (php tests/upload_test.php)
├── tests/cors_test.php        # uji otomatis CORS (php tests/cors_test.php)
├── tests/barang_api_test.php  # uji otomatis API barang (php tests/barang_api_test.php)
├── tests/e2e_frontend.py      # uji browser (Playwright) untuk frontend, opsional
├── docs/                      # koleksi Postman, hasil uji (jwt, cors, frontend), bukti-frontend/ (screenshot)
├── barang.json                # data barang (sumber data object)
├── style.css, program.css     # tampilan
├── script.js                  # interaksi (popup, favorit, akun, post barang)
├── img/                       # foto barang
└── README.md
```

## 👥 Tim Pengembang

| Nama | NIM |
|---|---|
| Mukhammad Farhan Prayoga | 220 |
| Zinedine Rivan Abdus Syukur | 364 |
| Rafi Chesta Adabi | 376 |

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
| 12 | Sprint 09: File Upload gambar Program (migration, form, validasi, tampil) | Selesai |
| 13 | Sprint 10: Integrasi frontend barang (CORS, Fetch API, CRUD, JWT) | Selesai |
| 14 | Sprint 12: Optimasi SEO & frontend (Week 14) | Selesai |

## 📄 Mata Kuliah

Pemrograman Web, Teknik Informatika
## Dokumentasi tambahan
- Deck materi Pertemuan 12 (File Storage & File Upload): `docs/pertemuan-12-deck.html`
- Ringkasan Sprint 09 (file upload): `docs/sprint-09-file-upload.md`
- Catatan Sprint 08 (JWT authentication): `docs/sprint-08-jwt-catatan.md`
- Catatan Sprint 10 (Barang API & frontend): `docs/sprint-10-barang-api-catatan.md`
- Catatan Sprint 11 (Optimasi SEO: title, meta, canonical, sitemap, robots.txt, gambar): `docs/sprint-11-seo-catatan.md`
