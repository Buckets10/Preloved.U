# Catatan Sprint 10 — Integrasi Frontend Barang (Pertemuan 13)

Ringkasan pengerjaan CORS + Barang API + frontend CRUD. Detail lengkap di README (bagian Sprint 10) dan bukti pengujian di `docs/`.

## Yang dikerjakan
- **Tabel & model barang**: migration `create_barang_table`, model `app/Models/Barang.php`.
- **REST API barang**: `app/Http/Controllers/BarangApiController.php` (CRUD lengkap, respons JSON, validasi, autentikasi JWT).
- **CORS**: `app/Http/Middleware/CorsMiddleware.php` + `config/cors.php` agar frontend di origin berbeda boleh memanggil API.
- **Frontend SPA**: `frontend/` (HTML + JS + CSS) — login, daftar barang, create/update/delete, penanganan token invalid (401).

## Bukti pengujian
- `docs/hasil-uji-barang-api.txt` — CRUD + validasi 422 + 401 token invalid.
- `docs/hasil-uji-cors.txt` — preflight dan header CORS.
- `docs/hasil-uji-frontend.txt` + screenshot `docs/bukti-frontend/` — alur end-to-end di browser.
- Uji otomatis: `php tests/barang_api_test.php`.
