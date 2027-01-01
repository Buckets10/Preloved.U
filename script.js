<<<<<<< HEAD
/**
 * script.js : JavaScript bersama halaman toko (beranda, detail barang, keranjang, pesan, pesanan).
 * Butuh klien.js (dimuat lebih dulu). Isi: data barang, favorit, keranjang, notifikasi (toast), header
 * (menu kategori, saran pencarian, lencana), dan akun PEMBELI (daftar/login lewat API; penjual masuk lewat /penjual).
 */
const namaKategori = { buku: 'Buku', elektronik: 'Elektronik', perabot: 'Perabot Kos' };
=======
const namaStatus    = { tersedia: 'Tersedia', nego: 'Nego', terjual: 'Terjual' };
const namaKategori  = { buku: 'Buku', elektronik: 'Elektronik', perabot: 'Perabot Kos' };
const emojiKategori = { buku: '📚', elektronik: '🔌', perabot: '🪑' };
const formatRupiah  = (n) => 'Rp ' + new Intl.NumberFormat('id-ID').format(n);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

function baca(kunci, cadangan) {
  try { return JSON.parse(localStorage.getItem(kunci)) ?? cadangan; }
  catch { return cadangan; }
}
function simpanKe(kunci, nilai) {
  try { localStorage.setItem(kunci, JSON.stringify(nilai)); }
<<<<<<< HEAD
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
=======
  catch { alert('Penyimpanan browser penuh, data tidak bisa disimpan permanen.'); }
}

const dataServer = JSON.parse(document.getElementById('barang-data').textContent);

const kategoriAktif = document.body.dataset.kategori || 'semua';
const kataKunci     = (document.body.dataset.q || '').toLowerCase();
const adaGalat      = document.body.dataset.galat === '1';

let postingan  = baca('mk_posts', []);      // barang yang diposting user
let wishlist   = baca('mk_wishlist', []);   // id barang favorit
let userLogin  = baca('mk_user', null);     // nama user yang login
let daftarAkun = baca('mk_accounts', []);   // akun yang sudah terdaftar

const semuaBarang = () => [...dataServer, ...postingan];
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

const productList  = document.getElementById('product-list');
const hasilInfo    = document.getElementById('hasil-info');
const emptyMessage = document.getElementById('empty-message');

const navKategori = document.getElementById('nav-kategori');
<<<<<<< HEAD
const navDaftar   = document.getElementById('nav-daftar');
const liDaftar    = document.getElementById('li-daftar');
const navLogin    = document.getElementById('nav-login');
const dialogDaftar = document.getElementById('dialog-daftar');
const dialogLogin  = document.getElementById('dialog-login');
const formDaftar   = document.getElementById('form-daftar');
const formLogin    = document.getElementById('form-login');

/* ---------- Bantuan tampilan ---------- */
=======
const navPost     = document.getElementById('nav-post');
const navDaftar   = document.getElementById('nav-daftar');
const liDaftar    = document.getElementById('li-daftar');
const navLogin    = document.getElementById('nav-login');

const dialogDetail = document.getElementById('dialog-detail');
const dialogDaftar = document.getElementById('dialog-daftar');
const dialogLogin  = document.getElementById('dialog-login');
const dialogPost   = document.getElementById('dialog-post');
const formDaftar   = document.getElementById('form-daftar');
const formLogin    = document.getElementById('form-login');
const formPost     = document.getElementById('form-post');

class ApiError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

async function apiPost(path, body) {
  const res = await fetch('/api/' + path, {
    method: 'POST',
    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(body),
  });
  const data = await res.json().catch(() => null);
  if (!res.ok) {
    const errors = data && data.errors ? Object.values(data.errors).flat() : [];
    throw new ApiError(errors[0] || (data && data.message) || 'Permintaan gagal.', res.status);
  }
  return data;
}
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

function altFoto(item) {
  const kondisi = item.kondisi && item.kondisi !== '-' ? `, kondisi ${item.kondisi.toLowerCase()}` : '';
  return `Foto ${item.nama} bekas${kondisi}`;
}

function buatPlaceholder(kategori) {
<<<<<<< HEAD
  return el('div', { class: 'img-placeholder', html: svgIkon(kategori, 44) });
}

/** Gambar yang gagal dimuat diganti placeholder ikon kategori. */
function pasangFallbackGambar(induk) {
  induk.querySelectorAll('.mk-card img, .mk-mini img').forEach((img) => {
    const ganti = () => img.replaceWith(buatPlaceholder(img.closest('[data-kategori]')?.dataset.kategori));
=======
  const kosong = document.createElement('div');
  kosong.className = 'img-placeholder';
  kosong.textContent = emojiKategori[kategori] || '📦';
  return kosong;
}

function pasangFallbackGambar(induk) {
  induk.querySelectorAll('.product-card img').forEach((img) => {
    const ganti = () => img.replaceWith(buatPlaceholder(img.closest('.product-card').dataset.kategori));
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    if (img.complete && img.naturalWidth === 0) ganti();
    else img.addEventListener('error', ganti, { once: true });
  });
}

<<<<<<< HEAD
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
=======
function buatKartu(item) {
  const card = document.createElement('article');
  card.className = 'product-card' + (item.status === 'terjual' ? ' product-card--terjual' : '');
  card.id = 'barang-' + item.id;
  card.dataset.id = item.id;
  card.dataset.kategori = item.kategori;

  if (item.foto) {
    const img = document.createElement('img');
    img.src = item.foto;
    img.alt = altFoto(item);
    img.decoding = 'async';
    img.loading = 'lazy';
    card.appendChild(img);
  } else {
    card.appendChild(buatPlaceholder(item.kategori));
  }

  const wish = document.createElement('button');
  wish.type = 'button';
  wish.className = 'btn-wish';
  wish.textContent = '♡';
  wish.setAttribute('aria-label', 'Tambah ke favorit');
  card.appendChild(wish);

  const judul = document.createElement('h2');
  judul.textContent = item.nama;

  const harga = document.createElement('p');
  harga.className = 'price';
  harga.textContent = formatRupiah(item.harga);

  const status = document.createElement('span');
  status.className = 'status status--' + item.status;
  status.textContent = namaStatus[item.status];

  const tombol = document.createElement('button');
  tombol.type = 'button';
  tombol.className = 'btn-detail';
  tombol.textContent = 'Lihat Detail';

  card.append(judul, harga, status, tombol);
  return card;
}

function cocokFilter(item) {
  const teks = `${item.nama} ${item.deskripsi} ${namaKategori[item.kategori]}`.toLowerCase();
  const cocokKata = teks.includes(kataKunci);
  const cocokKategori = kategoriAktif === 'semua' || kategoriAktif === 'favorit' || item.kategori === kategoriAktif;
  return cocokKata && cocokKategori;
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
}

function setTombolWish(card) {
  const btn = card.querySelector('.btn-wish');
<<<<<<< HEAD
  if (!btn) return;
  const aktif = wishlist.includes(Number(card.dataset.id));
  btn.classList.toggle('active', aktif);
  btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
=======
  const aktif = wishlist.includes(Number(card.dataset.id));
  btn.textContent = aktif ? '♥' : '♡';
  btn.classList.toggle('active', aktif);
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
  btn.setAttribute('aria-label', aktif ? 'Hapus dari favorit' : 'Tambah ke favorit');
}

function sinkronkanFavorit() {
<<<<<<< HEAD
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
=======
  productList.querySelectorAll('.product-card').forEach((card) => {
    setTombolWish(card);
    if (kategoriAktif === 'favorit') card.hidden = !wishlist.includes(Number(card.dataset.id));
  });
}

function perbaruiInfo() {
  const jumlah = productList.querySelectorAll('.product-card:not([hidden])').length;
  hasilInfo.textContent = `Menampilkan ${jumlah} barang`;
  emptyMessage.hidden = jumlah > 0 || adaGalat;
  emptyMessage.textContent = kategoriAktif === 'favorit' && !kataKunci
    ? 'Belum ada barang favorit. Klik ♡ pada barang untuk menyimpannya.'
    : 'Barang tidak ditemukan. Coba kata kunci atau kategori lain.';
}

navKategori.addEventListener('click', (e) => {
  e.preventDefault();
  document.getElementById('kategori').scrollIntoView({ behavior: 'smooth', block: 'center' });
});

productList.addEventListener('click', (e) => {
  const card = e.target.closest('.product-card');
  if (!card) return;
  const id = Number(card.dataset.id);

  if (e.target.closest('.btn-wish')) {
    wishlist = wishlist.includes(id) ? wishlist.filter((x) => x !== id) : [...wishlist, id];
    simpanKe('mk_wishlist', wishlist);
    setTombolWish(card);
    if (kategoriAktif === 'favorit') card.hidden = !wishlist.includes(id);
    perbaruiInfo();
    return;
  }

  if (e.target.closest('.btn-detail')) {
    bukaDetail(semuaBarang().find((b) => b.id === id));
  }
});

function bukaDetail(item) {
  if (!item) return;

  const gambarBox = document.getElementById('detail-gambar');
  gambarBox.replaceChildren();
  if (item.foto) {
    const img = document.createElement('img');
    img.src = item.foto;
    img.alt = altFoto(item);
    img.decoding = 'async';
    img.addEventListener('error', () => img.replaceWith(buatPlaceholder(item.kategori)), { once: true });
    gambarBox.appendChild(img);
  } else {
    gambarBox.appendChild(buatPlaceholder(item.kategori));
  }

  document.getElementById('detail-nama').textContent = item.nama;
  document.getElementById('detail-harga').textContent = formatRupiah(item.harga);
  document.getElementById('detail-merk').textContent = item.merk || '-';
  document.getElementById('detail-ukuran').textContent = item.ukuran || '-';
  document.getElementById('detail-kondisi').textContent = item.kondisi || '-';
  document.getElementById('detail-kategori').textContent = 'Kategori: ' + namaKategori[item.kategori];
  document.getElementById('detail-deskripsi').textContent = item.deskripsi;

  const statusEl = document.getElementById('detail-status');
  statusEl.textContent = namaStatus[item.status];
  statusEl.className = 'status status--' + item.status;

  const pesan = `Halo, saya tertarik dengan "${item.nama}" di Preloved.U. Apakah masih tersedia?`;
  document.getElementById('detail-wa').href = `https://wa.me/${item.wa}?text=${encodeURIComponent(pesan)}`;

  dialogDetail.showModal();
}

function updateTombolLogin() {
  navLogin.textContent = userLogin ? `Logout (${userLogin})` : 'Login';
  liDaftar.hidden = !!userLogin;   // tombol Daftar hilang kalau sudah login
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
}

function bukaDaftar() {
  formDaftar.reset();
  document.getElementById('daftar-error').textContent = '';
  dialogDaftar.showModal();
}

<<<<<<< HEAD
function bukaLogin(pesan, emailIsi = '', lanjut = null) {
  setelahLogin = lanjut;
=======
function bukaLogin(pesan, emailIsi = '') {
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
  formLogin.reset();
  document.getElementById('login-info').textContent = pesan;
  document.getElementById('login-error').textContent = '';
  document.getElementById('login-email').value = emailIsi;
  dialogLogin.showModal();
}

<<<<<<< HEAD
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
=======
navDaftar.addEventListener('click', (e) => {
  e.preventDefault();
  bukaDaftar();
});

navLogin.addEventListener('click', (e) => {
  e.preventDefault();
  if (userLogin) {
    userLogin = null;
    simpanKe('mk_user', null);
    updateTombolLogin();
    alert('Kamu sudah logout.');
  } else {
    bukaLogin('Masuk untuk memposting barang.');
  }
});

document.getElementById('ke-daftar').addEventListener('click', () => { dialogLogin.close(); bukaDaftar(); });
document.getElementById('ke-login').addEventListener('click', () => { dialogDaftar.close(); bukaLogin('Masuk untuk memposting barang.'); });

formDaftar.addEventListener('submit', async (e) => {
  e.preventDefault();
  const tampilError = (pesan) => { document.getElementById('daftar-error').textContent = pesan; };

  const nama  = document.getElementById('daftar-nama').value.trim();
  const email = document.getElementById('daftar-email').value.trim().toLowerCase();
  const pass  = document.getElementById('daftar-password').value;

  if (pass.length < 6) return tampilError('Password minimal 6 karakter.');

  const tombol = e.submitter;
  tombol.disabled = true;
  try {
    await apiPost('register', { name: nama, email, password: pass });
    dialogDaftar.close();
    bukaLogin('Akun berhasil dibuat! Silakan login.', email);
  } catch (err) {
    tampilError(err.message);
  } finally {
    tombol.disabled = false;
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
  }
});

formLogin.addEventListener('submit', async (e) => {
  e.preventDefault();
<<<<<<< HEAD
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
=======
  const tampilError = (pesan) => { document.getElementById('login-error').textContent = pesan; };

  const email = document.getElementById('login-email').value.trim().toLowerCase();
  const pass  = document.getElementById('login-password').value;
  const tombol = e.submitter;
  tombol.disabled = true;
  try {
    let data;
    try {
      data = await apiPost('login', { email, password: pass });
    } catch (err) {
      const akunLama = daftarAkun.find((a) => a.email === email && a.password === pass);
      if (err.status !== 401 || !akunLama) {
        throw err;
      }
      await apiPost('register', { name: akunLama.nama, email, password: pass });
      data = await apiPost('login', { email, password: pass });
    }

    userLogin = data.user.name;
    simpanKe('mk_user', userLogin);
    updateTombolLogin();
    dialogLogin.close();
  } catch (err) {
    tampilError(err.message);
  } finally {
    tombol.disabled = false;
  }
});

navPost.addEventListener('click', (e) => {
  e.preventDefault();
  if (!userLogin) {
    bukaLogin('Kamu harus login dulu untuk memposting barang. Belum punya akun? Daftar dulu.');
    return;
  }
  dialogPost.showModal();
});

formPost.addEventListener('submit', (e) => {
  e.preventDefault();
  const foto = document.getElementById('post-foto').files[0];

  if (foto) {
    const reader = new FileReader();
    reader.onload = () => {
      const terlaluBesar = reader.result.length > 700000;
      if (terlaluBesar) alert('Foto terlalu besar, barang diposting tanpa foto. Pakai foto di bawah ±500 KB.');
      simpanBarang(terlaluBesar ? null : reader.result);
    };
    reader.readAsDataURL(foto);
  } else {
    simpanBarang(null);
  }
});

function simpanBarang(fotoData) {
  const item = {
    id: Date.now(),
    nama: document.getElementById('post-nama').value.trim(),
    merk: document.getElementById('post-merk').value.trim(),
    ukuran: document.getElementById('post-ukuran').value.trim(),
    kondisi: document.getElementById('post-kondisi').value,
    harga: Number(document.getElementById('post-harga').value),
    kategori: document.getElementById('post-kategori').value,
    status: document.getElementById('post-status').value,
    wa: document.getElementById('post-wa').value,
    deskripsi: document.getElementById('post-deskripsi').value.trim(),
    foto: fotoData,
  };

  postingan.push(item);
  simpanKe('mk_posts', postingan);

  formPost.reset();
  dialogPost.close();

  const beranda = document.body.dataset.home || '/';
  if (window.location.search !== '' || window.location.pathname !== beranda) {
    window.location.href = beranda + '#barang-' + item.id;
    return;
  }

  const kartu = buatKartu(item);
  productList.appendChild(kartu);
  pasangFallbackGambar(kartu);
  setTombolWish(kartu);
  perbaruiInfo();
  kartu.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

document.querySelectorAll('dialog').forEach((dlg) => {
  dlg.querySelectorAll('[data-close]').forEach((btn) =>
    btn.addEventListener('click', () => dlg.close())
  );
  dlg.addEventListener('click', (e) => {
    if (e.target === dlg) dlg.close();   // klik area gelap di luar dialog
  });
});

updateTombolLogin();

postingan.filter(cocokFilter).forEach((item) => productList.appendChild(buatKartu(item)));

pasangFallbackGambar(productList);
sinkronkanFavorit();
perbaruiInfo();

if (window.location.hash.startsWith('#barang-')) {
  document.getElementById(window.location.hash.slice(1))?.scrollIntoView({ block: 'center' });
}
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
