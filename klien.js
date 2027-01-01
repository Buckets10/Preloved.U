/**
 * klien.js : pondasi JavaScript bersama (toko, portal penjual).
 * Isi: klien API dengan sesi JWT per peran, pembantu DOM, ikon SVG, format angka/waktu, dan bintang rating.
 * Sesi pembeli dan penjual disimpan terpisah (mk_sesi_pembeli / mk_sesi_penjual) sehingga satu browser bisa
 * masuk sebagai keduanya sekaligus tanpa saling menimpa. Semua teks dari data dimasukkan lewat textContent.
 */
const BASE_BERANDA = document.body.dataset.home || '/';
const BASE_API = BASE_BERANDA + 'api';

class ApiError extends Error {
  constructor(pesan, status, errors) {
    super(pesan);
    this.status = status;
    this.errors = errors || {};
  }
  /** Pesan paling berguna untuk ditampilkan: galat bidang pertama, kalau tidak ada pesan umum. */
  get tampil() {
    const pertama = Object.values(this.errors)[0];
    return (Array.isArray(pertama) && pertama[0]) || this.message;
  }
}

const Klien = {
  kunci: { pembeli: 'mk_sesi_pembeli', penjual: 'mk_sesi_penjual' },

  sesi(peran) {
    let s = null;
    try { s = JSON.parse(localStorage.getItem(this.kunci[peran])); } catch { s = null; }
    if (!s || !s.token) return null;
    if (s.exp && s.exp * 1000 <= Date.now()) { this.keluar(peran); return null; }
    return s;
  },

  keluar(peran) {
    try { localStorage.removeItem(this.kunci[peran]); } catch { /* abaikan */ }
  },

  simpan(peran, token, user) {
    let exp = 0;
    try { exp = JSON.parse(atob(token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/'))).exp || 0; } catch { exp = 0; }
    try { localStorage.setItem(this.kunci[peran], JSON.stringify({ token, exp, id: user.id, name: user.name, email: user.email, role: user.role })); }
    catch { throw new ApiError('Penyimpanan browser penuh atau dimatikan, sesi tidak bisa disimpan.', 0); }
  },

  async masuk(peran, email, password) {
    const r = await this.panggil(null, '/login', { method: 'POST', body: { email, password, role: peran } });
    this.simpan(peran, r.access_token, r.user);
    return r.user;
  },

  async daftar(peran, name, email, password) {
    await this.panggil(null, '/register', { method: 'POST', body: { name, email, password, role: peran } });
    return this.masuk(peran, email, password);
  },

  /** Panggil API. peran = null untuk endpoint publik. 401 pada endpoint ber-token menghapus sesi dan memberi tahu halaman. */
  async panggil(peran, path, { method = 'GET', body } = {}) {
    const header = { Accept: 'application/json' };
    const form = typeof FormData !== 'undefined' && body instanceof FormData;   // multipart: browser mengisi Content-Type sendiri
    if (body !== undefined && !form) header['Content-Type'] = 'application/json';
    const s = peran ? this.sesi(peran) : null;
    if (peran && !s) throw new ApiError('Silakan masuk dulu.', 401);
    if (s) header.Authorization = 'Bearer ' + s.token;

    let res;
    try {
      res = await fetch(BASE_API + path, { method, headers: header, body: body === undefined ? undefined : (form ? body : JSON.stringify(body)) });
    } catch {
      throw new ApiError('Tidak bisa terhubung ke server. Periksa koneksi lalu coba lagi.', 0);
    }

    let data = null;
    try { data = await res.json(); } catch { data = null; }

    if (!res.ok) {
      if (res.status === 401 && peran) {
        this.keluar(peran);
        window.dispatchEvent(new CustomEvent('sesi-berakhir', { detail: { peran } }));
      }
      throw new ApiError((data && data.message) || 'Terjadi kesalahan (' + res.status + ').', res.status, data && data.errors);
    }
    return data;
  },
};

/* ---------- Pembantu DOM ---------- */

function el(tag, atribut = {}, ...anak) {
  const e = document.createElement(tag);
  Object.entries(atribut).forEach(([k, v]) => {
    if (k.startsWith('on') && typeof v === 'function') e.addEventListener(k.slice(2), v);
    else if (k === 'class') e.className = v;
    else if (k === 'text') e.textContent = v;
    else if (k === 'html') e.innerHTML = v;   // hanya untuk string tetap milik aplikasi (mis. SVG ikon)
    else if (v === true) e.setAttribute(k, '');
    else if (v !== false && v !== null && v !== undefined) e.setAttribute(k, v);
  });
  anak.forEach((a) => { if (a !== null && a !== undefined && a !== '') e.append(a); });
  return e;
}

/* ---------- Ikon (set yang sama dengan ikon() di PHP) ---------- */

const IKON_PATH = {
  buku:       '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M5 17a3 3 0 0 1 3-3h11"/>',
  elektronik: '<path d="M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0V8zM12 17v4"/>',
  perabot:    '<path d="M7 11V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v6M5 11h14v4H5zM7 15v6M17 15v6"/>',
  bag:        '<path d="M5 8h14l-1 12H6L5 8z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
  heart:      '<path d="M12 20.5s-7.5-4.6-9.2-9.3C1.6 7.8 3.6 4.8 6.6 4.8c1.9 0 3.5 1 5.4 3.2 1.9-2.2 3.5-3.2 5.4-3.2 3 0 5 3 3.8 6.4-1.7 4.7-9.2 9.3-9.2 9.3z"/>',
  star:       '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z"/>',
  send:       '<path d="M21 3 10 14M21 3l-7 18-4-7-7-4 18-7z"/>',
  back:       '<path d="m15 6-6 6 6 6"/>',
};
function svgIkon(nama, ukuran = 20) {
  return `<svg class="ikon" width="${ukuran}" height="${ukuran}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">${IKON_PATH[nama] || IKON_PATH.bag}</svg>`;
}

/* ---------- Format ---------- */

const formatRupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(n);
const formatJam = (iso) => new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

function labelHari(iso) {
  const d = new Date(iso);
  const mulaiHari = (x) => new Date(x.getFullYear(), x.getMonth(), x.getDate()).getTime();
  const selisih = Math.round((mulaiHari(new Date()) - mulaiHari(d)) / 86400000);
  if (selisih === 0) return 'Hari ini';
  if (selisih === 1) return 'Kemarin';
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: d.getFullYear() === new Date().getFullYear() ? undefined : 'numeric' });
}

function formatTanggal(iso) {
  return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

/** Waktu singkat untuk daftar: jam bila hari ini, selain itu tanggal. */
function waktuSingkat(iso) {
  return labelHari(iso) === 'Hari ini' ? formatJam(iso) : new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

/** Deretan 5 bintang (terisi sesuai rata-rata) + teks "4,8 (12 ulasan)". Rata-rata null = "Belum ada ulasan". */
function elBintang(rata, jumlah, { ukuran = 16, tanpaTeks = false } = {}) {
  const baris = el('span', { class: 'mk-bintang', role: 'img', 'aria-label': rata === null ? 'Belum ada ulasan' : `Rating ${String(rata).replace('.', ',')} dari 5, ${jumlah} ulasan` });
  const penuh = rata === null ? 0 : Math.round(rata);
  for (let i = 1; i <= 5; i++) baris.append(el('span', { class: 'mk-bintang__b' + (i <= penuh ? ' isi' : ''), html: svgIkon('star', ukuran) }));
  if (!tanpaTeks) {
    baris.append(el('span', { class: 'mk-bintang__teks', text: rata === null ? 'Belum ada ulasan' : `${String(rata).replace('.', ',')} (${jumlah})` }));
  }
  return baris;
}
