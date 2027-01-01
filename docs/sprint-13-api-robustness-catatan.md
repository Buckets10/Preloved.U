# Sprint 13 — API Robustness (paginasi, filter, pencarian, rate limit)

Tanggal pengerjaan: Desember 2026

## Tujuan
Memperkuat API setelah Sprint 11–12: daftar barang mulai memakai paginasi
dan filter, endpoint autentikasi dilindungi dari brute force, serta semua
uji otomatis dijalankan CI di setiap push.

## Hasil

| Item | Detail |
|---|---|
| Paginasi API | `Model::paginate()` di `app/Models/Model.php` — filter persis, pencarian `LIKE`, `LIMIT/OFFSET`, hitung total. Dipakai `GET /api/barang`. |
| Parameter | `?page`, `?per_page` (cap 1–50), `?q` (nama/merk/deskripsi), `?kategori`, `?status`. Nilai kategori/status tidak valid diabaikan. |
| Respons | `{ data: [...], meta: { page, per_page, total, total_pages } }` |
| Rate limit | `RateLimitMiddleware` (alias `rate.limit`) di login & register: maks 10 permintaan/menit per IP, counter di `storage/ratelimit/`, respon `429` + header `Retry-After`. |
| CI | `.github/workflows/ci.yml`: lint semua file PHP + jalankan uji API/CORS/JWT/upload, lalu uji SEO + rate limit, pada setiap push/PR ke `main`. |

## Pengujian

- `php tests/barang_api_test.php` — +8 kasus paginasi/filter/pencarian (31 PASS, 0 FAIL).
- `php tests/ratelimit_test.php` — 12 permintaan login beruntun: 10 pertama 200, sisanya 429 (3 PASS).

## Catatan teknis
- `paginate()` memakai prepared statement penuh (nilai filter dan keyword LIKE
  selalu lewat parameter), aman dari SQL injection.
- File counter rate limit per-IP di-hash SHA-256 dan diabaikan Git
  (`.gitignore`: `storage/ratelimit/`).
- Karena jendela rate limit 60 detik, `ratelimit_test.php` dijalankan
  terakhir di CI supaya tidak mengunci test lain.
