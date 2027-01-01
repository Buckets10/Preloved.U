# Catatan Sprint 08 — JWT Authentication (Pertemuan 11)

Ringkasan pengerjaan JWT pada RESTful API Program. Detail lengkap di README (bagian Sprint 08).

## Yang dikerjakan
- **Login endpoint** `POST /api/login`: verifikasi kredensial user, respons JSON berisi token JWT.
- **JWT sendiri**: dibuat & diverifikasi oleh `app/Support/Jwt.php` (algoritma HS256, tanpa library eksternal).
- **Middleware JWT**: request ke Program API wajib membawa header `Authorization: Bearer <token>`; token invalid/expired ditolak `401 Unauthorized`.
- **Proteksi endpoint**: `POST/PUT/DELETE /api/programs` khusus pengguna yang sudah login; GET tetap publik.

## Alur
`Login → Verify User → JWT → JSON Response`, lalu `Request → JWT Middleware → Valid? → API / 401 Unauthorized`

## Testing
- Akun contoh dari migrasi: `user@example.com` / `password`.
- Uji otomatis: `php tests/jwt_api_test.php` (33 pengujian: login, token valid/invalid/expired, proteksi endpoint).
