"""
Uji end-to-end frontend di browser sungguhan (Chromium menegakkan aturan CORS seperti browser pengguna).

Persiapan (sekali saja):   pip install playwright
                           python -m playwright install chromium
Jalankan 2 server:         php -S localhost:8000 router.php          (API, di folder project)
                           php -S localhost:3000 -t frontend         (frontend, di folder project)
Lalu:                      python tests/e2e_frontend.py

Menguji: login JWT, GET/POST/PUT/DELETE barang lewat UI, cari & filter, error 422 / 401, dan memastikan
tidak ada CORS error. Screenshot disimpan di docs/bukti-frontend/. Tes menambah lalu menghapus beberapa barang.
"""
import os, sys, re, struct, tempfile, zlib
from playwright.sync_api import sync_playwright, expect

AKAR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
SHOT = os.path.join(AKAR, 'docs', 'bukti-frontend') + os.sep
os.makedirs(SHOT, exist_ok=True)
TMP = tempfile.mkdtemp()
FRONT = 'http://localhost:3000'
hasil = []


def cek(nama, kondisi, info=''):
    hasil.append(bool(kondisi))
    print(('  [PASS] ' if kondisi else '  [FAIL] ') + nama + (('  -> ' + str(info)) if info else ''))


def png(path, w=64, h=64, rgb=(232, 163, 61)):
    raw = b''.join(b'\x00' + bytes(rgb) * w for _ in range(h))

    def chunk(t, d):
        c = struct.pack('>I', len(d)) + t + d
        return c + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
    open(path, 'wb').write(b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0))
                           + chunk(b'IDAT', zlib.compress(raw)) + chunk(b'IEND', b''))


png(TMP + '/foto1.png')
png(TMP + '/foto2.png', rgb=(27, 42, 74))
open(TMP + '/besar.png', 'wb').write(open(TMP + '/foto1.png', 'rb').read() + b'\0' * (3 * 1024 * 1024))

ISI = dict(nama='Kalkulator Casio', merk='Casio', ukuran='15 cm', harga='65000', wa='0812-3456-7890',
           deskripsi='fx-991, layar mulus.')


def isi_form(page, **kv):
    d = {**ISI, **kv}
    for k in ('nama', 'merk', 'ukuran', 'harga', 'wa', 'deskripsi'):
        page.fill('#' + k, d[k])


def kartu(page, nama):
    return page.locator('.barang-card', has=page.locator('h3', has_text=nama)).first


with sync_playwright() as p:
    b = p.chromium.launch()
    page = b.new_page(viewport={'width': 1100, 'height': 820})
    console_err, gagal, api_calls, dialog_msgs = [], [], [], []
    page.on('console', lambda m: console_err.append(m.text) if m.type == 'error' else None)
    page.on('requestfailed', lambda r: gagal.append(r.method + ' ' + r.url + ' ' + str(r.failure)))
    page.on('response', lambda r: api_calls.append((r.request.method, r.url, r.status, r.headers.get('access-control-allow-origin')))
            if r.url.startswith('http://localhost:8000/api') else None)
    page.on('dialog', lambda d: (dialog_msgs.append(d.message), d.accept()))

    print('\n== Tampilan awal (belum login) ==')
    page.goto(FRONT)
    cek('Halaman login tampil, daftar barang belum tampil', page.locator('#login-view').is_visible() and not page.locator('#app-view').is_visible())
    page.screenshot(path=SHOT + '01-login.png')

    print('\n== JWT login ==')
    page.click('#login-btn')
    expect(page.locator('[data-error-for=email]')).to_have_text(re.compile('wajib diisi'))
    cek('Login kosong -> 422, error muncul di bawah field', True, page.locator('[data-error-for=email]').inner_text())
    page.fill('#email', 'user@example.com'); page.fill('#password', 'salah'); page.click('#login-btn')
    expect(page.locator('#login-notice')).to_be_visible()
    cek('Password salah -> 401, pesan tampil', 'salah' in page.locator('#login-notice').inner_text(), page.locator('#login-notice').inner_text())
    page.fill('#password', 'password'); page.click('#login-btn')
    expect(page.locator('#app-view')).to_be_visible()
    cek('Login benar -> token JWT disimpan, halaman barang tampil', page.evaluate("sessionStorage.getItem('preloved_access_token')||''").startswith('eyJ'))
    cek('Info sesi menampilkan email dari JWT', 'user@example.com' in page.locator('#session-info').inner_text(), page.locator('#session-info').inner_text())

    print('\n== READ: GET /api/barang ==')
    expect(page.locator('.barang-card').first).to_be_visible()
    awal = page.locator('.barang-card').count()
    judul = page.locator('.barang-card h3').all_inner_texts()
    cek('Barang dari API dirender sebagai kartu', awal >= 5, f'{awal} kartu: {judul}')
    cek('Harga diformat rupiah', 'Rp 50.000' in page.locator('.barang-card').first.inner_text(), page.locator('.barang-harga').first.inner_text())
    page.wait_for_function("[...document.querySelectorAll('.barang-card img')].length >= 5 && [...document.querySelectorAll('.barang-card img')].every(i => i.complete)")
    cek('Foto barang (termasuk "buku 1.jpg" yang namanya berspasi) termuat',
        page.evaluate("[...document.querySelectorAll('.barang-card img')].every(i => i.naturalWidth > 0)"))
    cek('Tombol WA mengarah ke wa.me', (page.locator('.btn-wa').first.get_attribute('href') or '').startswith('https://wa.me/62'), page.locator('.btn-wa').first.get_attribute('href'))
    cek('Chip status API = terhubung', 'terhubung' in page.locator('#api-status').inner_text(), page.locator('#api-status').inner_text())
    page.screenshot(path=SHOT + '02-daftar-barang-get.png')

    print('\n== Cari & filter kategori ==')
    page.fill('#cari', 'mouse')
    cek('Cari "mouse" -> 1 barang', page.locator('.barang-card').count() == 1, page.locator('.barang-card h3').all_inner_texts())
    page.fill('#cari', '')
    page.select_option('#filter-kategori', 'perabot')
    cek('Filter Perabot Kos -> hanya perabot', page.locator('.barang-card').count() == 2, page.locator('.barang-card h3').all_inner_texts())
    page.select_option('#filter-kategori', '')
    cek('Reset filter -> semua kembali', page.locator('.barang-card').count() == awal)

    print('\n== CREATE: POST /api/barang ==')
    page.click('#submit-btn')
    expect(page.locator('[data-error-for=nama]')).to_have_text(re.compile('wajib diisi'))
    cek('POST data kosong -> 422, error per field tampil', 'wajib' in page.locator('[data-error-for=wa]').inner_text(), page.locator('[data-error-for=wa]').inner_text())
    page.screenshot(path=SHOT + '03-validasi-422.png')
    isi_form(page, harga='-5', wa='123'); page.click('#submit-btn')
    expect(page.locator('[data-error-for=harga]')).to_have_text(re.compile('.+'))
    cek('Harga negatif & WA salah format -> 422 dengan pesan jelas', 'Harga' in page.locator('[data-error-for=harga]').inner_text() and '62' in page.locator('[data-error-for=wa]').inner_text())
    page.fill('#harga', '65000'); page.fill('#wa', '0812-3456-7890')
    page.select_option('#kategori', 'elektronik'); page.select_option('#status', 'nego')
    page.click('#submit-btn')
    expect(page.locator('.barang-card h3', has_text='Kalkulator Casio')).to_be_visible()
    k = kartu(page, 'Kalkulator Casio')
    cek('POST tanpa foto -> 201, kartu baru muncul dengan harga & status', 'Rp 65.000' in k.inner_text() and 'Nego' in k.inner_text())
    cek('Nomor WA dinormalisasi server (0812... -> 62812...)', (k.locator('.btn-wa').get_attribute('href') or '').endswith('/6281234567890'), k.locator('.btn-wa').get_attribute('href'))
    cek('Form dikosongkan setelah sukses', page.input_value('#nama') == '')
    isi_form(page, nama='Lampu Belajar', harga='25000'); page.set_input_files('#foto', TMP + '/foto1.png'); page.click('#submit-btn')
    expect(kartu(page, 'Lampu Belajar').locator('img')).to_be_visible()
    page.wait_for_function("(n)=>{const c=[...document.querySelectorAll('.barang-card')].find(x=>x.querySelector('h3').textContent===n);return c&&c.querySelector('img')&&c.querySelector('img').complete}", arg='Lampu Belajar')
    cek('POST dengan foto (multipart) -> foto tampil', kartu(page, 'Lampu Belajar').locator('img').evaluate('i => i.naturalWidth') > 0)
    isi_form(page, nama='Foto Besar'); page.set_input_files('#foto', TMP + '/besar.png'); page.click('#submit-btn')
    expect(page.locator('[data-error-for=foto]')).to_have_text(re.compile('.+'))
    cek('Foto > 2 MB -> 422, pesan di bawah field foto', True, page.locator('[data-error-for=foto]').inner_text()[:55])
    page.click('#cancel-btn') if page.locator('#cancel-btn').is_visible() else page.evaluate("document.getElementById('barang-form').reset()")
    page.evaluate("document.getElementById('barang-form').reset()")

    print('\n== UPDATE: PUT /api/barang/{id} ==')
    kartu(page, 'Kalkulator Casio').locator('[data-action=edit]').click()
    expect(page.locator('#form-title')).to_have_text(re.compile('Edit Barang'))
    cek('Tombol Edit mengisi form dari GET /api/barang/{id}',
        page.input_value('#nama') == 'Kalkulator Casio' and page.input_value('#harga') == '65000' and page.input_value('#status') == 'nego' and page.input_value('#kategori') == 'elektronik')
    page.screenshot(path=SHOT + '04-mode-edit.png')
    page.fill('#nama', 'Kalkulator Casio fx-991'); page.fill('#harga', '70000'); page.select_option('#status', 'terjual')
    page.click('#submit-btn')
    expect(page.locator('.barang-card h3', has_text='fx-991')).to_be_visible()
    k = kartu(page, 'fx-991')
    cek('PUT tanpa foto -> 200, nama, harga, status di daftar berubah',
        'Rp 70.000' in k.inner_text() and 'Terjual' in k.inner_text() and page.locator('.barang-card h3', has_text='Kalkulator Casio').count() == 1)
    cek('Kartu berstatus Terjual diberi gaya terjual', 'barang-card--terjual' in (k.get_attribute('class') or ''))
    kartu(page, 'fx-991').locator('[data-action=edit]').click()
    page.fill('#deskripsi', 'Sekarang ada foto (POST + _method=PUT).'); page.set_input_files('#foto', TMP + '/foto2.png'); page.click('#submit-btn')
    expect(kartu(page, 'fx-991').locator('img')).to_be_visible()
    cek('Update dengan foto -> foto muncul di kartu', True)
    cek('Setelah update, form kembali ke mode Tambah (judul & tombol konsisten)',
        page.locator('#form-title').inner_text() == 'Tambah Barang' and page.locator('#submit-btn').inner_text() == 'Simpan')
    page.screenshot(path=SHOT + '05-setelah-create-update.png')

    print('\n== DELETE: DELETE /api/barang/{id} ==')
    sebelum = page.locator('.barang-card').count()
    for nama in ['Kalkulator Casio fx-991', 'Lampu Belajar']:
        kartu(page, nama).locator('[data-action=hapus]').click()
        page.wait_for_function("(n)=>![...document.querySelectorAll('.barang-card h3')].some(h=>h.textContent===n)", arg=nama)
    cek('Dialog konfirmasi muncul sebelum hapus', len(dialog_msgs) == 2, dialog_msgs[0])
    cek('DELETE -> 200, kartu hilang dari daftar', page.locator('.barang-card').count() == sebelum - 2, f'{sebelum} -> {page.locator(".barang-card").count()}')
    page.screenshot(path=SHOT + '06-setelah-delete.png')

    print('\n== Error handling: token ditolak (401) ==')
    page.evaluate("sessionStorage.setItem('preloved_access_token','invalid.token.value')")
    page.click('#refresh-btn')
    expect(page.locator('#login-view')).to_be_visible()
    cek('Token invalid -> 401 -> kembali ke halaman login + pesan', 'tidak valid' in page.locator('#login-notice').inner_text().lower(), page.locator('#login-notice').inner_text())
    page.screenshot(path=SHOT + '07-token-invalid-401.png')
    page.fill('#email', 'user@example.com'); page.fill('#password', 'password'); page.click('#login-btn')
    expect(page.locator('#app-view')).to_be_visible()
    page.click('#logout-btn')
    cek('Logout menghapus token', page.evaluate("sessionStorage.getItem('preloved_access_token')") is None and page.locator('#login-view').is_visible())

    print('\n== Bukti CORS di browser (Chromium menegakkan CORS) ==')
    cors_err = [m for m in console_err if 'cors' in m.lower() or 'blocked' in m.lower()]
    cek('Tidak ada CORS error di console', not cors_err, cors_err[:2])
    gagal = [g for g in gagal if 'fonts.g' not in g]   # Google Fonts bisa gagal bila tanpa internet; bukan bagian API
    cek('Tidak ada request API yang gagal/diblokir', not gagal, gagal[:2])
    tanpa_acao = [c for c in api_calls if c[3] != 'http://localhost:3000']
    cek(f'Semua {len(api_calls)} response API membawa Access-Control-Allow-Origin: http://localhost:3000', not tanpa_acao, tanpa_acao[:2])
    metode = sorted({c[0] for c in api_calls})
    cek('Method yang dipakai frontend', {'GET', 'POST', 'PUT', 'DELETE'} <= set(metode), metode)
    b.close()

print(f"\nHasil: {sum(hasil)} lulus, {len(hasil) - sum(hasil)} gagal")
sys.exit(0 if all(hasil) else 1)
