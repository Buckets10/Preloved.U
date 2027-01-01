/**
 * produk.js : logika halaman detail barang (/barang/{id}-{slug}): jumlah, keranjang, beli langsung,
 * wishlist, dan bagikan. Bergantung pada script.js.
 */
const produk   = document.getElementById('produk');
const idProduk = Number(produk.dataset.id);
const stok     = Number(produk.dataset.stok);
const harga    = Number(produk.dataset.harga);
const terjual  = produk.dataset.terjual === '1';
const urlCart  = document.getElementById('nav-cart').href;

const inputQty = document.getElementById('qty');
const subtotal = document.getElementById('subtotal');

const qtySekarang = () => Math.min(stok, Math.max(1, Math.floor(Number(inputQty.value)) || 1));

function perbaruiSubtotal() {
  inputQty.value = qtySekarang();
  subtotal.textContent = formatRupiah(harga * qtySekarang());
  document.getElementById('qty-kurang').disabled = terjual || qtySekarang() <= 1;
  document.getElementById('qty-tambah').disabled = terjual || qtySekarang() >= stok;
}

document.getElementById('qty-kurang').addEventListener('click', () => { inputQty.value = qtySekarang() - 1; perbaruiSubtotal(); });
document.getElementById('qty-tambah').addEventListener('click', () => { inputQty.value = qtySekarang() + 1; perbaruiSubtotal(); });
inputQty.addEventListener('change', perbaruiSubtotal);

document.getElementById('btn-keranjang').addEventListener('click', () => {
  const hasil = tambahKeKeranjang(idProduk, qtySekarang());
  toast(hasil.pesan, hasil.ok ? { teks: 'Lihat keranjang', href: urlCart } : null);
});

// Beli langsung: masukkan ke keranjang, pilih hanya barang ini, lalu buka keranjang.
document.getElementById('btn-beli').addEventListener('click', () => {
  const ada = keranjang.find((k) => k.id === idProduk);
  if (ada) ada.qty = qtySekarang();
  else keranjang.push({ id: idProduk, qty: qtySekarang(), pilih: true });
  keranjang.forEach((k) => { k.pilih = k.id === idProduk; });
  simpanKeranjang();
  window.location.href = urlCart;
});

const tombolWish = document.getElementById('btn-wish');
function tampilkanWish() {
  const aktif = wishlist.includes(idProduk);
  tombolWish.classList.toggle('active', aktif);
  tombolWish.setAttribute('aria-pressed', aktif ? 'true' : 'false');
  document.getElementById('wish-teks').textContent = aktif ? 'Tersimpan' : 'Wishlist';
}
tombolWish.addEventListener('click', () => {
  const aktif = toggleWish(idProduk);
  tampilkanWish();
  toast(aktif ? 'Disimpan ke favorit.' : 'Dihapus dari favorit.');
});

document.getElementById('btn-bagikan').addEventListener('click', async () => {
  const data = { title: document.title, url: window.location.href };
  try {
    if (navigator.share) { await navigator.share(data); return; }
    await navigator.clipboard.writeText(data.url);
    toast('Tautan disalin.');
  } catch (err) {
    if (err?.name !== 'AbortError') toast('Tidak bisa menyalin tautan. Salin dari bilah alamat.');
  }
});

perbaruiSubtotal();
tampilkanWish();
pasangFallbackGambar(document);
sinkronkanFavorit();

// Gambar utama yang gagal dimuat diganti placeholder
const fotoUtama = document.querySelector('.mk-produk__foto img');
if (fotoUtama) {
  const kategori = document.body.dataset.kategori;
  const gantiFoto = () => fotoUtama.replaceWith(buatPlaceholder(kategori));
  if (fotoUtama.complete && fotoUtama.naturalWidth === 0) gantiFoto();   // gagal dimuat sebelum skrip ini jalan
  else fotoUtama.addEventListener('error', gantiFoto, { once: true });
}

/* ---------- Kirim pesan ke penjual (direct message) ---------- */

const btnPesan = document.getElementById('btn-pesan');
if (btnPesan) {
  const dialogPesan = document.getElementById('dialog-pesan');
  const thread = new Thread(document.getElementById('chat-root'), { peran: 'pembeli', onUbah: perbaruiLencanaPesan });
  const barangChat = {
    id: idProduk,
    nama: produk.dataset.barangNama,
    harga: Number(produk.dataset.barangHarga),
    foto_url: document.querySelector('.mk-produk__foto img')?.src || '',
  };
  const bukaChat = () => { dialogPesan.showModal(); thread.baru(barangChat, produk.dataset.penjualNama); };

  btnPesan.addEventListener('click', () => (Klien.sesi('pembeli') ? bukaChat() : bukaLogin('Masuk sebagai pembeli untuk mengirim pesan.', '', bukaChat)));
  dialogPesan.addEventListener('close', () => thread.tutup());
}

/* ---------- Negosiasi harga (barang berlabel "Bisa nego") ---------- */

const btnNego = document.getElementById('btn-nego');
const panelSepakat = document.getElementById('nego-sepakat');
let ruangNego = null;

/** Tampilkan kesepakatan yang masih berlaku (tombol beli dengan harga kesepakatan) dan ubah teks tombol bila negosiasi sudah ada. */
async function muatSepakat() {
  panelSepakat.hidden = true;
  if (!Klien.sesi('pembeli') || !Number(produk.dataset.penjualId)) return;
  try {
    const { data } = await Klien.panggil('pembeli', '/negosiasi?barang_id=' + idProduk);
    const sepakat = data.find((n) => n.status === 'disepakati' && !n.dipakai);
    const label = document.getElementById('nego-label');
    if (label) label.textContent = sepakat || data.some((n) => n.aktif) ? 'Lihat Negosiasi' : 'Ajukan Nego';
    if (!sepakat) return;
    panelSepakat.replaceChildren(
      el('span', { text: 'Kesepakatan harga tercapai dengan penjual' }),
      el('strong', { text: formatRupiah(sepakat.harga_final) }),
      el('span', { text: `Berlaku sampai ${tglJam(sepakat.berlaku_sampai)}` }),
      el('button', { type: 'button', class: 'mk-btn mk-btn--besar', text: 'Beli dengan Harga Kesepakatan', onclick: () => beliHargaSepakat(sepakat) }));
    panelSepakat.hidden = false;
  } catch { /* panel opsional */ }
}

if (btnNego) {
  const dialogNego = document.getElementById('dialog-nego');
  ruangNego = new RuangNego(document.getElementById('nego-root'), { peran: 'pembeli', onUbah: () => { perbaruiLencanaNego(); muatSepakat(); } });
  const barangNego = {
    id: idProduk, nama: produk.dataset.barangNama, harga: Number(produk.dataset.barangHarga),
    foto_url: document.querySelector('.mk-produk__foto img')?.src || '',
  };
  const bukaNego = () => { dialogNego.showModal(); ruangNego.untukBarang(barangNego); };
  btnNego.addEventListener('click', () => (Klien.sesi('pembeli') ? bukaNego() : bukaLogin('Masuk sebagai pembeli untuk mengajukan nego.', '', bukaNego)));
  dialogNego.addEventListener('close', () => { ruangNego.tutup(); muatSepakat(); });
}

window.addEventListener('sesi-berubah', muatSepakat);
muatSepakat();
