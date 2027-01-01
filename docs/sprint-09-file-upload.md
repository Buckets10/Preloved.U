# Sprint 09 — File Upload gambar Program (Pertemuan 12)

Ringkasan pekerjaan file upload pada fitur Program. Detail lengkap ada di README.md (bagian Sprint 09).

## Task
1. **Add Image Field** — migration `2026_12_01_000001_add_image_to_programs_table.php`: kolom `image` (nullable) pada tabel `programs`, menyimpan path relatif (mis. `programs/ab12cd34.jpg`), bukan file binary.
2. **Build File Upload** — form `_form.php` pakai `enctype="multipart/form-data"` + input `image`; controller mengambil file via `$request->file('image')` lalu `->store('programs')` ke `storage/app/public/programs/` (nama acak, ekstensi dari isi file).
3. **Add File Validation** — aturan `required|image|max:2048` (2 MB), pesan error ramah pengguna; file tidak sesuai ditolak sebelum disimpan.
4. **Display Uploaded Image** — `/programs` menampilkan gambar dari path di database melalui URL `/storage/{folder}/{file}` (dilayani `StorageController`, tanpa symlink).

## Definition of done
File dapat dipilih → diterima → divalidasi → disimpan → direferensikan (path di DB) → ditampilkan. CRUD lama tetap berjalan.

## Testing
- `php -S localhost:8000 router.php`, lalu `php tests/upload_test.php` (32 pengujian).
- Tes JWT lama tetap lulus: `php tests/jwt_api_test.php` (33 pengujian).

Materi presentasi: `docs/pertemuan-12-deck.html`.
