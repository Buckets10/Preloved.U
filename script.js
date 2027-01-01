/**
 * script.js : JavaScript bersama halaman toko (beranda, detail barang, keranjang, pesan, pesanan).
 * Butuh klien.js (dimuat lebih dulu). Isi: data barang, favorit, keranjang, notifikasi (toast), header
 * (menu kategori, saran pencarian, lencana), dan akun PEMBELI (daftar/login lewat API; penjual masuk lewat /penjual).
 */
const namaKategori = { buku: 'Buku', elektronik: 'Elektronik', perabot: 'Perabot Kos' };

function baca(kunci, cadangan) {
  try { return JSON.parse(localStorage.getItem(kunci)) ?? cadangan; }
  catch { return cadangan; }
}
function simpanKe(kunci, nilai) {
  try { localStorage.setItem(kunci, JSON.stringify(nilai)); }
  catch { toast('Penyimpanan browser penuh atau dimatikan, perubahan tidak tersimpan.'); }
}

const dataServer    = JSON.parse(document.getElementById('barang-data').textContent);
const kategoriAktif = document.body.dataset.kategori || 'semua';
const adaGalat      = document.body.dataset.galat === '1';
const urlBeranda    = BASE_BERANDA;

let wishlist  = baca('mk_wishlist', []);   // id barang favorit
let keranjang = baca('mk_cart', []);       // [{ id, qty, pilih }]

const cariBarang = (id) => dataServer.find((b) => b.id === Number(id));
const stokBarang = (item) => Math.max(0, Number(item?.stok) || 0);

const productList  = document.getElementById('product-list');
const hasilInfo    = document.getElementById('hasil-info');
const emptyMessage = document.getElementById('empty-message');

const navKategori = document.getElementById('nav-kategori');
const navDaftar   = document.getElementById('nav-daftar');
const liDaftar    = document.getElementById('li-daftar');
const navLogin    = document.getElementById('nav-login');
const dialogDaftar = document.getElementById('dialog-daftar');
const dialogLogin  = document.getElementById('dialog-login');
const formDaftar   = document.getElementById('form-daftar');
const formLogin    = document.getElementById('form-login');

/* ---------- Bantuan tampilan ---------- */

function altFoto(item) {
  const kondisi = item.kondisi && item.kondisi !== '-' ? `, kondisi ${item.kondisi.toLowerCase()}` : '';
  return `Foto ${item.nama} bekas${kondisi}`;
}

function buatPlaceholder(kategori) {
  return el('div', { class: 'img-placeholder', html: svgIkon(kategori, 44) });
}

/** Gambar yang gagal dimuat diganti placeholder ikon kategori. */
function pasangFallbackGambar(induk) {
  induk.querySelectorAll('.mk-card img, .mk-mini img').forEach((img) => {
    const ganti = () => img.replaceWith(buatPlaceholder(img.closest('[data-kategori]')?.dataset.kategori));
    if (img.complete && img.naturalWidth === 0) ganti();
    else img.addEventListener('error', ganti, { once: true });
  });
}

function maskaWa(wa) {
  const digit = String(wa || '').replace(/\D+/g, '');
  return digit.length < 9 ? 'Nomor tidak tersedia' : `+${digit.slice(0, 2)} ${digit.slice(2, 6)}••••${digit.slice(-3)}`;
}

/** Notifikasi singkat di pojok layar. tautan = { teks, href } (opsional). */
let timerToast;
function toast(pesan, tautan) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.replaceChildren(document.createTextNode(pesan));
  if (tautan) t.append(' ', el('a', { href: tautan.href, text: tautan.teks }));
  t.hidden = false;
  clearTimeout(timerToast);
  timerToast = setTimeout(() => { t.hidden = true; }, 4000);
}

/* ---------- Lencana ---------- */

function setLencana(id, jumlah) {
  const e = document.getElementById(id);
  if (!e) return;
  e.textContent = jumlah > 99 ? '99+' : jumlah;
  e.hidden = jumlah === 0;
}

function perbaruiLencana() {
  setLencana('badge-cart', keranjang.length);
  setLencana('badge-wish', wishlist.length);
}

/** Pesan belum dibaca (hanya pembeli yang sedang masuk). */
async function perbaruiLencanaPesan() {
  if (!Klien.sesi('pembeli')) return setLencana('badge-pesan', 0);
  try { setLencana('badge-pesan', (await Klien.panggil('pembeli', '/pesan/belum-dibaca')).jumlah); } catch { /* lencana tidak kritis */ }
}

/** Negosiasi: lencana kejadian baru; toast bila bertambah sejak pengecekan terakhir (notifikasi tawaran/tawaran balik/persetujuan/penolakan). */
let negoSebelumnya = null;
async function perbaruiLencanaNego() {
  if (!Klien.sesi('pembeli')) { negoSebelumnya = null; return setLencana('badge-nego', 0); }
  try {
    const { jumlah } = await Klien.panggil('pembeli', '/negosiasi/belum-dibaca');
    setLencana('badge-nego', jumlah);
    if (negoSebelumnya !== null && jumlah > negoSebelumnya) toast('Ada pembaruan negosiasi harga.', { teks: 'Lihat', href: urlBeranda + 'negosiasi' });
    negoSebelumnya = jumlah;
  } catch { /* lencana tidak kritis */ }
}

/* ---------- Keranjang ---------- */

function simpanKeranjang() {
  simpanKe('mk_cart', keranjang);
  perbaruiLencana();
}

/** Tambah ke keranjang. Mengembalikan { ok, pesan }. Jumlah tidak boleh melebihi stok. */
function tambahKeKeranjang(id, qty = 1) {
  id = Number(id);
  const item = cariBarang(id);
  if (!item) return { ok: false, pesan: 'Barang tidak ditemukan.' };
  if (item.status === 'terjual' || stokBarang(item) < 1) return { ok: false, pesan: 'Maaf, barang ini sudah terjual.' };

  const stok = stokBarang(item);
  const ada  = keranjang.find((k) => k.id === id);
  if (ada && ada.qty >= stok) return { ok: false, pesan: `Barang ini sudah ada di keranjang (stok hanya ${stok}).` };

  if (ada) ada.qty = Math.min(stok, ada.qty + qty);
  else keranjang.push({ id, qty: Math.min(stok, qty), pilih: true });

  simpanKeranjang();
  return { ok: true, pesan: 'Ditambahkan ke keranjang.' };
}

/* ---------- Favorit ---------- */

function toggleWish(id) {
  id = Number(id);
  wishlist = wishlist.includes(id) ? wishlist.filter((x) => x !== id) : [...wishlist, id];
  simpanKe('mk_wishlist', wishlist);
  perbaruiLencana();
  return wishlist.includes(id);
}

function setTombolWish(card) {
  const btn = card.querySelector('.btn-wish');
  if (!btn) return;
  const aktif = wishlist.includes(Number(card.dataset.id));
  btn.classList.toggle('active', aktif);
  btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
  btn.setAttribute('aria-label', aktif ? 'Hapus dari favorit' : 'Tambah ke favorit');
}

function sinkronkanFavorit() {
  document.querySelectorAll('.mk-card').forEach((card) => {
    setTombolWish(card);
    if (kategoriAktif === 'favorit' && card.closest('#product-list')) card.hidden = !wishlist.includes(Number(card.dataset.id));
  });
}

// Klik tombol hati pada kartu mana pun (daftar barang atau "barang lainnya" di halaman detail)
document.addEventListener('click', (e) => {
  const tombol = e.target.closest('.mk-card .btn-wish');
  if (!tombol) return;
  const card = tombol.closest('.mk-card');
  const aktif = toggleWish(card.dataset.id);
  setTombolWish(card);
  if (kategoriAktif === 'favorit' && card.closest('#product-list')) {
    card.hidden = !aktif;
    if (typeof perbaruiInfo === 'function') perbaruiInfo();
  }
  toast(aktif ? 'Disimpan ke favorit.' : 'Dihapus dari favorit.');
});

/* ---------- Header: menu kategori ---------- */

const menuKategori = document.getElementById('menu-kategori');
function tutupMenuKategori() {
  menuKategori.hidden = true;
  navKategori.setAttribute('aria-expanded', 'false');
}
navKategori.addEventListener('click', () => {
  const buka = menuKategori.hidden;
  menuKategori.hidden = !buka;
  navKategori.setAttribute('aria-expanded', buka ? 'true' : 'false');
});
document.addEventListener('click', (e) => {
  if (!menuKategori.hidden && !e.target.closest('.mk-kat')) tutupMenuKategori();
});
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') { tutupMenuKategori(); tutupSaran(); }
});

/* ---------- Header: saran pencarian ---------- */

const inputCari  = document.getElementById('search');
const kotakSaran = document.getElementById('search-saran');
let saranAktif = -1;

function tutupSaran() {
  kotakSaran.hidden = true;
  inputCari.setAttribute('aria-expanded', 'false');
  saranAktif = -1;
}

function tampilkanSaran() {
  const teks = inputCari.value.trim();
  if (!teks) return tutupSaran();

  const cocok = dataServer.filter((b) => b.nama.toLowerCase().includes(teks.toLowerCase())).slice(0, 5);
  kotakSaran.replaceChildren(
    ...cocok.map((b) => el('a', { role: 'option', href: b.url },
      b.foto ? el('img', { src: b.foto, alt: '', width: 40, height: 40 }) : el('span', { class: 'mk-saran__ph', html: svgIkon(b.kategori, 20) }),
      el('span', {}, el('strong', { text: b.nama }), el('small', { text: formatRupiah(b.harga) })))),
    el('a', { role: 'option', class: 'mk-saran__semua', href: `${urlBeranda}?q=${encodeURIComponent(teks)}`, text: `Cari "${teks}" di semua barang` }));

  kotakSaran.hidden = false;
  inputCari.setAttribute('aria-expanded', 'true');
  saranAktif = -1;
}

inputCari.addEventListener('input', tampilkanSaran);
inputCari.addEventListener('focus', () => { if (inputCari.value.trim()) tampilkanSaran(); });
inputCari.addEventListener('keydown', (e) => {
  const opsi = [...kotakSaran.querySelectorAll('a')];
  if (kotakSaran.hidden || opsi.length === 0 || !['ArrowDown', 'ArrowUp'].includes(e.key)) return;
  e.preventDefault();
  saranAktif = (saranAktif + (e.key === 'ArrowDown' ? 1 : -1) + opsi.length) % opsi.length;
  opsi.forEach((o, i) => o.classList.toggle('aktif', i === saranAktif));
  opsi[saranAktif].scrollIntoView({ block: 'nearest' });
});
inputCari.form.addEventListener('submit', (e) => {
  const terpilih = kotakSaran.querySelector('a.aktif');
  if (terpilih) { e.preventDefault(); terpilih.click(); }
});
document.addEventListener('click', (e) => { if (!e.target.closest('.mk-search')) tutupSaran(); });

/* ---------- Akun pembeli: daftar, login, logout (API) ---------- */

let setelahLogin = null;   // aksi yang dilanjutkan setelah login berhasil (mis. membuka obrolan)

function updateTombolLogin() {
  const sesi = Klien.sesi('pembeli');
  navLogin.textContent = sesi ? `Logout (${sesi.name})` : 'Login';
  liDaftar.hidden = !!sesi;   // tombol Daftar hilang kalau sudah login
  document.querySelectorAll('[data-hanya-masuk]').forEach((n) => { n.hidden = !sesi; });
  perbaruiLencanaPesan();
  perbaruiLencanaNego();
}

function bukaDaftar() {
  formDaftar.reset();
  document.getElementById('daftar-error').textContent = '';
  dialogDaftar.showModal();
}

function bukaLogin(pesan, emailIsi = '', lanjut = null) {
  setelahLogin = lanjut;
  formLogin.reset();
  document.getElementById('login-info').textContent = pesan;
  document.getElementById('login-error').textContent = '';
  document.getElementById('login-email').value = emailIsi;
  dialogLogin.showModal();
}

function selesaiLogin() {
  dialogLogin.close();
  dialogDaftar.close();
  updateTombolLogin();
  window.dispatchEvent(new Event('sesi-berubah'));
  const lanjut = setelahLogin;
  setelahLogin = null;
  if (lanjut) lanjut();
}

navDaftar.addEventListener('click', bukaDaftar);
navLogin.addEventListener('click', () => {
  if (Klien.sesi('pembeli')) {
    Klien.keluar('pembeli');
    updateTombolLogin();
    window.dispatchEvent(new Event('sesi-berubah'));
    toast('Kamu sudah logout.');
  } else {
    bukaLogin('Masuk sebagai pembeli. Penjual masuk lewat halaman Penjual.');
  }
});
document.getElementById('ke-daftar').addEventListener('click', () => { dialogLogin.close(); bukaDaftar(); });
document.getElementById('ke-login').addEventListener('click', () => { dialogDaftar.close(); bukaLogin('Masuk sebagai pembeli.'); });

formDaftar.addEventListener('submit', async (e) => {
  e.preventDefault();
  const galat = document.getElementById('daftar-error');
  galat.textContent = '';
  try {
    await Klien.daftar('pembeli',
      document.getElementById('daftar-nama').value.trim(),
      document.getElementById('daftar-email').value.trim(),
      document.getElementById('daftar-password').value);
    selesaiLogin();
  } catch (err) {
    galat.textContent = err.tampil || err.message;
  }
});

formLogin.addEventListener('submit', async (e) => {
  e.preventDefault();
  const galat = document.getElementById('login-error');
  galat.textContent = '';
  try {
    await Klien.masuk('pembeli', document.getElementById('login-email').value.trim(), document.getElementById('login-password').value);
    selesaiLogin();
  } catch (err) {
    galat.textContent = err.tampil || err.message;
  }
});

window.addEventListener('sesi-berakhir', (e) => {
  if (e.detail.peran !== 'pembeli') return;
  updateTombolLogin();
  toast('Sesi berakhir, silakan login lagi.');
});

/* ---------- Dialog & sinkronisasi ---------- */

document.querySelectorAll('dialog').forEach((dlg) => {
  dlg.querySelectorAll('[data-close]').forEach((btn) => btn.addEventListener('click', () => dlg.close()));
  dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });   // klik area gelap di luar dialog
});

// Keranjang/favorit/akun diubah di tab lain -> tampilan ikut diperbarui
window.addEventListener('storage', (e) => {
  if (e.key === 'mk_cart') keranjang = baca('mk_cart', []);
  if (e.key === 'mk_wishlist') { wishlist = baca('mk_wishlist', []); sinkronkanFavorit(); }
  if (e.key === 'mk_sesi_pembeli') updateTombolLogin();
  perbaruiLencana();
  if (e.key === 'mk_cart' && typeof renderKeranjang === 'function') renderKeranjang();
});

setInterval(() => { if (!document.hidden) { perbaruiLencanaPesan(); perbaruiLencanaNego(); } }, 30000);

updateTombolLogin();
perbaruiLencana();
