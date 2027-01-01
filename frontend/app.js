/**
 * Frontend Barang Preloved.U - berjalan di http://localhost:3000
 * Memanggil RESTful API di http://localhost:8000 memakai Fetch API.
 *
 *   POST   /api/login            -> dapat JWT (access_token)
 *   GET    /api/barang           -> baca semua barang         (Bearer token)
 *   GET    /api/barang/{id}      -> baca satu barang          (Bearer token)
 *   POST   /api/barang           -> tambah barang             (Bearer token)
 *   PUT    /api/barang/{id}      -> ubah barang               (Bearer token)
 *   DELETE /api/barang/{id}      -> hapus barang              (Bearer token)
 *
 * Browser memperlakukan localhost:3000 dan localhost:8000 sebagai origin berbeda. Request ini
 * hanya berhasil karena server API mengizinkan origin tersebut (config/cors.php).
 */
const API_URL = 'http://localhost:8000/api';
const TOKEN_KEY = 'preloved_access_token';

const $ = (id) => document.getElementById(id);

/* ====================================================================
 * Token JWT (sessionStorage: hilang saat tab ditutup)
 * ==================================================================== */
const auth = {
  _memori: null, // cadangan bila sessionStorage tidak bisa dipakai
  get token() {
    try { return sessionStorage.getItem(TOKEN_KEY) || this._memori; } catch (e) { return this._memori; }
  },
  simpan(token) {
    this._memori = token;
    try { sessionStorage.setItem(TOKEN_KEY, token); } catch (e) { /* abaikan */ }
  },
  hapus() {
    this._memori = null;
    try { sessionStorage.removeItem(TOKEN_KEY); } catch (e) { /* abaikan */ }
  },
  /** Isi (payload) JWT hanya untuk ditampilkan. Keaslian token tetap diperiksa server. */
  payload() {
    try {
      const bagian = (this.token || '').split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
      const biner = atob(bagian + '='.repeat((4 - (bagian.length % 4)) % 4));
      return JSON.parse(new TextDecoder().decode(Uint8Array.from(biner, (c) => c.charCodeAt(0))));
    } catch (e) {
      return null;
    }
  },
};

/* ====================================================================
 * Pembungkus fetch: header Authorization, parsing JSON, penanganan error
 * ==================================================================== */
class ApiError extends Error {
  constructor(message, status, errors) {
    super(message);
    this.status = status;       // 0 = tidak ada respons sama sekali (server mati / diblokir CORS)
    this.errors = errors || {}; // error validasi per field (422)
  }
}

async function api(path, { method = 'GET', body, withAuth = true } = {}) {
  const headers = { Accept: 'application/json' };
  let payload;

  if (body instanceof FormData) {
    payload = body; // browser mengisi Content-Type multipart sendiri
  } else if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  if (withAuth && auth.token) {
    headers.Authorization = 'Bearer ' + auth.token;
  }

  let res;
  try {
    res = await fetch(API_URL + path, { method, headers, body: payload });
  } catch (err) {
    setApiStatus(false);
    throw new ApiError(
      'Tidak dapat terhubung ke API (' + API_URL + '). Pastikan server API berjalan dan origin ' +
      location.origin + ' terdaftar di config/cors.php.',
      0
    );
  }
  setApiStatus(true);

  const data = await res.json().catch(() => null);

  if (!res.ok) {
    const pesan = (data && data.message) || 'Permintaan gagal (HTTP ' + res.status + ').';
    if (res.status === 401 && withAuth) {
      sesiBerakhir(pesan);
    }
    throw new ApiError(pesan, res.status, data && data.errors);
  }
  return data;
}

/* ====================================================================
 * Tampilan umum: status API, toast, tombol sibuk, error field
 * ==================================================================== */
function setApiStatus(ok) {
  const chip = $('api-status');
  chip.className = 'chip ' + (ok ? 'chip-ok' : 'chip-error');
  chip.textContent = ok ? 'API terhubung · ' + new URL(API_URL).host : 'API tidak terjangkau';
}

function toast(pesan, jenis = 'success') {
  const el = document.createElement('div');
  el.className = 'toast toast-' + jenis;
  el.textContent = pesan;
  $('toasts').appendChild(el);
  setTimeout(() => el.remove(), 4500);
}

function setSibuk(tombol, sibuk, teksSibuk) {
  if (sibuk) {
    tombol.dataset.teks = tombol.textContent;
    tombol.textContent = teksSibuk;
  } else if (tombol.dataset.teks) {
    tombol.textContent = tombol.dataset.teks;
  }
  tombol.disabled = sibuk;
}

function bersihkanErrorField(form) {
  form.querySelectorAll('[data-error-for]').forEach((p) => { p.textContent = ''; });
  form.querySelectorAll('[aria-invalid]').forEach((i) => i.removeAttribute('aria-invalid'));
}

/** Tampilkan pesan validasi 422 di bawah field yang bersangkutan. */
function tampilkanErrorField(form, errors) {
  Object.keys(errors || {}).forEach((kunci) => {
    // Error upload yang dibuat sebelum controller berjalan memakai kunci "image"; di form ini namanya "foto".
    const nama = kunci === 'image' ? 'foto' : kunci;
    const pesan = [].concat(errors[kunci])[0];
    const p = form.querySelector('[data-error-for="' + nama + '"]');
    const input = form.elements[nama];
    if (p) { p.textContent = pesan; }
    if (input) { input.setAttribute('aria-invalid', 'true'); }
  });
}

/* ====================================================================
 * Login / logout / sesi
 * ==================================================================== */
function tampilkanLogin(notice) {
  $('app-view').hidden = true;
  $('session').hidden = true;
  $('login-view').hidden = false;
  const el = $('login-notice');
  el.hidden = !notice;
  el.textContent = notice || '';
}

function tampilkanApp() {
  $('login-view').hidden = true;
  $('app-view').hidden = false;
  $('session').hidden = false;

  const p = auth.payload();
  const jam = p && p.exp ? new Date(p.exp * 1000).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : null;
  $('session-info').textContent = (p && p.email ? p.email : 'Pengguna') + (jam ? ' · token berlaku s.d. ' + jam : '');
}

/** Dipanggil api() saat server menjawab 401: token ditolak / kedaluwarsa. */
function sesiBerakhir(pesanServer) {
  auth.hapus();
  semuaBarang = [];
  resetForm();
  $('barang-list').replaceChildren();
  $('list-state').textContent = '';
  tampilkanLogin(
    pesanServer === 'Token expired'
      ? 'Sesi berakhir (token kedaluwarsa). Silakan masuk lagi.'
      : 'Token tidak valid atau tidak ada (' + pesanServer + '). Silakan masuk lagi.'
  );
}

$('login-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target;
  bersihkanErrorField(form);
  $('login-notice').hidden = true;

  const tombol = $('login-btn');
  setSibuk(tombol, true, 'Masuk...');
  try {
    const data = await api('/login', {
      method: 'POST',
      body: { email: form.email.value.trim(), password: form.password.value },
      withAuth: false,
    });
    auth.simpan(data.access_token);
    form.reset();
    tampilkanApp();
    toast('Login berhasil.');
    loadBarang();
  } catch (err) {
    if (err.status === 422) {
      tampilkanErrorField(form, err.errors);
    } else {
      $('login-notice').textContent = err.message;
      $('login-notice').hidden = false;
    }
  } finally {
    setSibuk(tombol, false);
  }
});

$('logout-btn').addEventListener('click', () => {
  auth.hapus();
  resetForm();
  $('barang-list').replaceChildren();
  tampilkanLogin();
  toast('Anda sudah keluar.');
});

/* ====================================================================
 * READ: GET /api/barang -> render daftar secara dinamis
 * ==================================================================== */
const KATEGORI = {
  buku:       { label: 'Buku',        emoji: '📚' },
  elektronik: { label: 'Elektronik',  emoji: '🔌' },
  perabot:    { label: 'Perabot Kos', emoji: '🪑' },
};
const STATUS = { tersedia: 'Tersedia', nego: 'Nego', terjual: 'Terjual' };

let semuaBarang = [];     // hasil terakhir dari API (sumber untuk cari & filter)
let permintaanTerakhir = 0;

const rupiah = (angka) => 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);

async function loadBarang() {
  const nomor = ++permintaanTerakhir;
  $('list-state').textContent = 'Memuat data barang...';
  try {
    const data = await api('/barang');
    if (nomor !== permintaanTerakhir) { return; } // ada pemuatan yang lebih baru
    semuaBarang = Array.isArray(data.data) ? data.data : [];
    terapkanFilter();
  } catch (err) {
    if (nomor !== permintaanTerakhir) { return; }
    if (err.status !== 401) { // 401 sudah dialihkan ke halaman login oleh api()
      semuaBarang = [];
      $('barang-list').replaceChildren();
      $('list-state').textContent = 'Gagal memuat barang: ' + err.message;
    }
  }
}

/** Cari (nama/merk/deskripsi) dan filter kategori dikerjakan di browser dari data yang sudah dimuat. */
function terapkanFilter() {
  const kata = $('cari').value.trim().toLowerCase();
  const kategori = $('filter-kategori').value;
  const cocok = semuaBarang.filter((b) =>
    (!kategori || b.kategori === kategori) &&
    (!kata || [b.nama, b.merk, b.deskripsi].some((t) => String(t).toLowerCase().includes(kata)))
  );
  renderBarangList(cocok);
}

/** Menggambar kartu untuk setiap barang dari JSON (tidak ada data hard-code di HTML). */
function renderBarangList(daftarBarang) {
  const daftar = $('barang-list');
  daftar.replaceChildren();

  if (semuaBarang.length === 0) {
    $('list-state').textContent = 'Belum ada barang. Tambahkan lewat formulir di samping.';
    return;
  }
  if (daftarBarang.length === 0) {
    $('list-state').textContent = 'Tidak ada barang yang cocok dengan pencarian.';
    return;
  }
  $('list-state').textContent = daftarBarang.length === semuaBarang.length
    ? semuaBarang.length + ' barang ditampilkan.'
    : daftarBarang.length + ' dari ' + semuaBarang.length + ' barang ditampilkan.';

  daftarBarang.forEach((b) => daftar.appendChild(buatKartu(b)));
}

function el(tag, kelas, teks) {
  const e = document.createElement(tag);
  if (kelas) { e.className = kelas; }
  if (teks !== undefined) { e.textContent = teks; }
  return e;
}

function buatKartu(b) {
  const kat = KATEGORI[b.kategori] || { label: b.kategori, emoji: '📦' };

  const li = el('li', 'barang-card' + (b.status === 'terjual' ? ' barang-card--terjual' : ''));
  li.dataset.id = b.id;

  let thumb;
  if (typeof b.foto_url === 'string' && /^https?:\/\//.test(b.foto_url)) {
    thumb = document.createElement('img');
    thumb.src = b.foto_url;
    thumb.alt = 'Foto ' + b.nama;
    thumb.loading = 'lazy';
  } else {
    thumb = el('div', '', kat.emoji);
    thumb.setAttribute('aria-hidden', 'true');
  }
  thumb.classList.add('barang-thumb');

  const isi = el('div', 'barang-body');

  const atas = el('div', 'barang-top');
  atas.append(el('h3', '', b.nama), el('span', 'barang-harga', rupiah(b.harga)));

  const lencana = el('div', 'barang-badges');
  lencana.append(
    el('span', 'badge badge-' + b.status, STATUS[b.status] || b.status),
    el('span', 'badge', kat.emoji + ' ' + kat.label)
  );

  const meta = el('p', 'barang-meta', [b.merk, b.ukuran, b.kondisi].filter(Boolean).join(' · '));
  const desk = el('p', 'barang-desc', b.deskripsi);

  const aksi = el('div', 'barang-actions');
  const wa = document.createElement('a');
  wa.className = 'btn btn-wa';
  wa.textContent = 'Hubungi WA';
  wa.href = 'https://wa.me/' + encodeURIComponent(b.wa);
  wa.target = '_blank';
  wa.rel = 'noopener noreferrer';
  aksi.append(wa, buatTombol('Edit', 'btn-edit', 'edit', b.id), buatTombol('Hapus', 'btn-hapus', 'hapus', b.id));

  isi.append(atas, lencana, meta, desk, aksi);
  li.append(thumb, isi);
  return li;
}

function buatTombol(teks, kelas, aksi, id) {
  const b = document.createElement('button');
  b.type = 'button';
  b.className = 'btn ' + kelas;
  b.dataset.action = aksi;
  b.dataset.id = id;
  b.textContent = teks;
  return b;
}

$('refresh-btn').addEventListener('click', loadBarang);
$('cari').addEventListener('input', terapkanFilter);
$('filter-kategori').addEventListener('change', terapkanFilter);

/* ====================================================================
 * CREATE (POST) & UPDATE (PUT) lewat formulir yang sama
 * ==================================================================== */
const formBarang = $('barang-form');
const BIDANG = ['nama', 'merk', 'ukuran', 'kondisi', 'harga', 'kategori', 'status', 'wa', 'deskripsi'];
let sedangEditId = null;

function resetForm() {
  sedangEditId = null;
  formBarang.reset();
  bersihkanErrorField(formBarang);
  $('form-title').textContent = 'Tambah Barang';
  $('submit-btn').textContent = 'Simpan';
  $('cancel-btn').hidden = true;
  $('current-image-note').hidden = true;
}

formBarang.addEventListener('submit', async (e) => {
  e.preventDefault();
  bersihkanErrorField(formBarang);

  const nilai = {};
  BIDANG.forEach((k) => { nilai[k] = formBarang.elements[k].value.trim(); });
  const berkas = formBarang.foto.files[0];
  const edit = sedangEditId !== null;

  // Tanpa foto: JSON. Dengan foto: multipart. PHP tidak membaca multipart pada method PUT asli,
  // jadi update dengan foto dikirim POST + field _method=PUT (didukung Request.php).
  let body;
  let method = edit ? 'PUT' : 'POST';
  if (berkas) {
    body = new FormData();
    BIDANG.forEach((k) => body.append(k, nilai[k]));
    body.append('foto', berkas);
    if (edit) { body.append('_method', 'PUT'); method = 'POST'; }
  } else {
    body = nilai;
  }

  const tombol = $('submit-btn');
  setSibuk(tombol, true, 'Menyimpan...');
  try {
    await api(edit ? '/barang/' + sedangEditId : '/barang', { method, body });
    toast(edit ? 'Barang “' + nilai.nama + '” berhasil diperbarui.' : 'Barang “' + nilai.nama + '” berhasil ditambahkan.');
    resetForm();
    loadBarang();
  } catch (err) {
    if (err.status === 422) {
      tampilkanErrorField(formBarang, err.errors);
      toast('Data belum valid. Periksa isian yang bertanda merah.', 'error');
    } else if (err.status === 404 && edit) {
      toast('Barang sudah tidak ada (mungkin dihapus pengguna lain).', 'error');
      resetForm();
      loadBarang();
    } else if (err.status !== 401) {
      toast(err.message, 'error');
    }
  } finally {
    setSibuk(tombol, false);
    // Label mengikuti mode form saat ini (resetForm() mungkin sudah mengubahnya selama request).
    tombol.textContent = sedangEditId !== null ? 'Simpan Perubahan' : 'Simpan';
  }
});

$('cancel-btn').addEventListener('click', resetForm);

/* ====================================================================
 * EDIT (ambil data: GET /api/barang/{id}) dan DELETE
 * ==================================================================== */
$('barang-list').addEventListener('click', (e) => {
  const tombol = e.target.closest('button[data-action]');
  if (!tombol) { return; }
  const id = tombol.dataset.id;
  if (tombol.dataset.action === 'edit') { mulaiEdit(id, tombol); }
  if (tombol.dataset.action === 'hapus') { hapusBarang(id, tombol); }
});

async function mulaiEdit(id, tombol) {
  tombol.disabled = true;
  try {
    const { data } = await api('/barang/' + id);
    resetForm();
    sedangEditId = data.id;
    // Kondisi dari database bisa bukan salah satu pilihan form (mis. data lama): tambahkan agar tidak kosong.
    if (![...formBarang.kondisi.options].some((o) => o.value === data.kondisi)) {
      formBarang.kondisi.add(new Option(data.kondisi, data.kondisi));
    }
    BIDANG.forEach((k) => { formBarang.elements[k].value = data[k]; });
    $('form-title').textContent = 'Edit Barang #' + data.id;
    $('submit-btn').textContent = 'Simpan Perubahan';
    $('cancel-btn').hidden = false;
    $('current-image-note').hidden = !data.foto;
    formBarang.scrollIntoView({ behavior: 'smooth', block: 'center' });
    formBarang.nama.focus();
  } catch (err) {
    if (err.status === 404) {
      toast('Barang tidak ditemukan. Daftar dimuat ulang.', 'error');
      loadBarang();
    } else if (err.status !== 401) {
      toast(err.message, 'error');
    }
  } finally {
    tombol.disabled = false;
  }
}

async function hapusBarang(id, tombol) {
  const kartu = tombol.closest('.barang-card');
  const nama = kartu ? kartu.querySelector('h3').textContent : 'ini';
  if (!window.confirm('Hapus barang “' + nama + '”? Tindakan ini tidak bisa dibatalkan.')) { return; }

  tombol.disabled = true;
  try {
    await api('/barang/' + id, { method: 'DELETE' });
    toast('Barang “' + nama + '” berhasil dihapus.');
    if (sedangEditId !== null && String(sedangEditId) === String(id)) { resetForm(); }
    loadBarang();
  } catch (err) {
    if (err.status === 404) {
      toast('Barang sudah tidak ada. Daftar dimuat ulang.', 'error');
      loadBarang();
    } else if (err.status !== 401) {
      toast(err.message, 'error');
      tombol.disabled = false;
    }
  }
}

/* ====================================================================
 * Mulai
 * ==================================================================== */
if (auth.token) {
  tampilkanApp();
  loadBarang();
} else {
  tampilkanLogin();
}
