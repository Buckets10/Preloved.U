/**
 * keranjang.js : halaman keranjang. Isi keranjang disimpan di browser (localStorage "mk_cart").
 * Barang dikelompokkan per penjual (nomor WhatsApp); checkout = kirim pesan terisi ke tiap penjual.
 * Semua teks dari data barang dimasukkan lewat textContent (aman dari XSS, karena barang posting user bebas diisi).
 */
const elKosong     = document.getElementById('cart-kosong');
const elIsi        = document.getElementById('cart-isi');
const elRingkasan  = document.getElementById('cart-ringkasan');
const elGrup       = document.getElementById('cart-grup');
const dialogCheckout = document.getElementById('dialog-checkout');

/** Baris keranjang beserta datanya; item yang sudah tidak ada dibuang. */
function barisKeranjang() {
  return keranjang
    .map((k) => ({ k, b: cariBarang(k.id) }))
    .filter((x) => x.b);
}

const bisaDipilih = ({ b }) => b.status !== 'terjual';

function barisPilih() {
  return barisKeranjang().filter((x) => x.k.pilih && bisaDipilih(x));
}

function kelompokPenjual(baris) {
  const peta = new Map();
  baris.forEach((x) => {
    const kunci = x.b.penjual_id || 0;
    if (!peta.has(kunci)) peta.set(kunci, []);
    peta.get(kunci).push(x);
  });
  return peta;
}

function renderKeranjang() {
  keranjang = keranjang.filter((k) => cariBarang(k.id));   // buang barang yang sudah tidak ada
  simpanKeranjang();

  const baris = barisKeranjang();
  const kosong = baris.length === 0;
  elKosong.hidden = !kosong;
  elIsi.hidden = kosong;
  elRingkasan.hidden = kosong;
  elGrup.replaceChildren();
  if (kosong) return;

  kelompokPenjual(baris).forEach((daftar, penjualId) => {
    const semuaDipilih = daftar.filter(bisaDipilih).every((x) => x.k.pilih) && daftar.some(bisaDipilih);

    const kepala = el('div', { class: 'mk-penjual-kepala' },
      el('label', { class: 'mk-cek' },
        el('input', { type: 'checkbox', 'data-penjual': penjualId, checked: semuaDipilih, disabled: !daftar.some(bisaDipilih) }),
        el('strong', { text: daftar[0].b.penjual_nama || 'Penjual Preloved.U' }),
        el('span', { class: 'detail-meta', text: ' · WhatsApp ' + maskaWa(daftar[0].b.wa) })));

    const grup = el('section', { class: 'mk-grup', 'aria-label': 'Barang dari ' + (daftar[0].b.penjual_nama || 'penjual') }, kepala);

    daftar.forEach(({ k, b }) => {
      const stok = stokBarang(b);
      const terjual = b.status === 'terjual';

      const foto = el('div', { class: 'mk-baris__foto' });
      if (b.foto) {
        const img = el('img', { src: b.foto, alt: altFoto(b), width: 80, height: 80, loading: 'lazy', decoding: 'async' });
        img.addEventListener('error', () => img.replaceWith(buatPlaceholder(b.kategori)), { once: true });
        foto.append(img);
      } else {
        foto.append(buatPlaceholder(b.kategori));
      }

      const namaEl = b.url
        ? el('a', { class: 'mk-baris__nama', href: b.url, text: b.nama })
        : el('span', { class: 'mk-baris__nama', text: b.nama });

      const info = el('div', { class: 'mk-baris__info' },
        namaEl,
        el('p', { class: 'mk-card__label' },
          b.kondisi && b.kondisi !== '-' ? el('span', { class: 'mk-tag', text: b.kondisi }) : '',
          terjual ? el('span', { class: 'mk-tag mk-tag--habis', text: 'Terjual' }) : ''),
        el('p', { class: 'mk-harga-teks', text: formatRupiah(b.harga) }));

      const stepper = el('div', { class: 'mk-stepper', role: 'group', 'aria-label': 'Jumlah ' + b.nama },
        el('button', { type: 'button', 'data-aksi': 'kurang', 'data-id': b.id, 'aria-label': 'Kurangi jumlah', disabled: terjual || k.qty <= 1, text: '−' }),
        el('input', { type: 'number', value: k.qty, min: 1, max: stok, 'data-aksi': 'qty', 'data-id': b.id, 'aria-label': 'Jumlah', disabled: terjual }),
        el('button', { type: 'button', 'data-aksi': 'tambah', 'data-id': b.id, 'aria-label': 'Tambah jumlah', disabled: terjual || k.qty >= stok, text: '+' }));

      const aksi = el('div', { class: 'mk-baris__aksi' },
        stepper,
        el('p', { class: 'detail-meta', text: terjual ? 'Stok habis' : `Stok: sisa ${stok}` }),
        el('button', { type: 'button', class: 'btn-link', 'data-aksi': 'hapus', 'data-id': b.id, text: 'Hapus' }));

      grup.append(el('div', { class: 'mk-baris' + (terjual ? ' mk-baris--habis' : '') },
        el('input', { type: 'checkbox', 'data-aksi': 'pilih', 'data-id': b.id, checked: !!k.pilih && !terjual, disabled: terjual, 'aria-label': 'Pilih ' + b.nama }),
        foto, info, aksi));
    });

    elGrup.append(grup);
  });

  perbaruiRingkasan(baris);
}

function perbaruiRingkasan(baris = barisKeranjang()) {
  const dipilih = baris.filter((x) => x.k.pilih && bisaDipilih(x));
  const jumlah  = dipilih.reduce((n, x) => n + x.k.qty, 0);
  const total   = dipilih.reduce((n, x) => n + x.k.qty * x.b.harga, 0);

  document.getElementById('jml-item').textContent = baris.length;
  document.getElementById('ring-jumlah').textContent = jumlah;
  document.getElementById('ring-total').textContent = formatRupiah(total);
  document.getElementById('ring-penjual').textContent = kelompokPenjual(dipilih).size;

  const tombol = document.getElementById('btn-checkout');
  tombol.disabled = dipilih.length === 0;
  tombol.textContent = dipilih.length ? `Buat Pesanan (${jumlah})` : 'Buat Pesanan';

  const bisa = baris.filter(bisaDipilih);
  const semua = document.getElementById('pilih-semua');
  semua.checked = bisa.length > 0 && bisa.every((x) => x.k.pilih);
  semua.disabled = bisa.length === 0;
}

function ubahQty(id, qty) {
  const k = keranjang.find((x) => x.id === Number(id));
  if (!k) return;
  k.qty = Math.min(stokBarang(cariBarang(id)), Math.max(1, Math.floor(Number(qty)) || 1));
  simpanKeranjang();
  renderKeranjang();
}

elGrup.addEventListener('click', (e) => {
  const tombol = e.target.closest('[data-aksi]');
  if (!tombol) return;
  const id = Number(tombol.dataset.id);
  const k = keranjang.find((x) => x.id === id);
  if (!k) return;

  if (tombol.dataset.aksi === 'kurang') ubahQty(id, k.qty - 1);
  if (tombol.dataset.aksi === 'tambah') ubahQty(id, k.qty + 1);
  if (tombol.dataset.aksi === 'hapus') {
    keranjang = keranjang.filter((x) => x.id !== id);
    simpanKeranjang();
    renderKeranjang();
    toast('Barang dihapus dari keranjang.');
  }
});

elGrup.addEventListener('change', (e) => {
  const t = e.target;
  if (t.dataset.aksi === 'qty') return ubahQty(t.dataset.id, t.value);

  if (t.dataset.aksi === 'pilih') {
    const k = keranjang.find((x) => x.id === Number(t.dataset.id));
    if (k) k.pilih = t.checked;
  } else if (t.dataset.penjual !== undefined) {
    barisKeranjang().filter((x) => String(x.b.penjual_id || 0) === t.dataset.penjual && bisaDipilih(x)).forEach((x) => { x.k.pilih = t.checked; });
  } else {
    return;
  }
  simpanKeranjang();
  renderKeranjang();
});

document.getElementById('pilih-semua').addEventListener('change', (e) => {
  barisKeranjang().filter(bisaDipilih).forEach((x) => { x.k.pilih = e.target.checked; });
  simpanKeranjang();
  renderKeranjang();
});

document.getElementById('hapus-terpilih').addEventListener('click', () => {
  const dipilih = barisPilih();
  if (dipilih.length === 0) return toast('Pilih barang yang ingin dihapus dulu.');
  const id = new Set(dipilih.map((x) => x.k.id));
  keranjang = keranjang.filter((k) => !id.has(k.id));
  simpanKeranjang();
  renderKeranjang();
  toast(`${id.size} barang dihapus dari keranjang.`);
});

/* ---------- Checkout: buat pesanan di server, penjual mengonfirmasi ---------- */

function pesanWa(pesanan) {
  const baris = pesanan.items.map((i, n) => `${n + 1}. ${i.nama} - ${i.qty} x ${formatRupiah(i.harga)}`);
  return ['Halo, saya baru membuat pesanan #' + pesanan.id + ' di Preloved.U:', ...baris, `Total: ${formatRupiah(pesanan.total)}`, 'Mohon konfirmasinya, dan kita atur waktu ketemuan ya.'].join('\n');
}

function tampilkanHasilPesanan(daftar) {
  const wadah = document.getElementById('checkout-daftar');
  wadah.replaceChildren(...daftar.map((p) => {
    const wa = cariBarang(p.items[0].barang_id)?.wa;
    return el('section', { class: 'mk-checkout' },
      el('h3', { text: `Pesanan #${p.id} · ${p.penjual.name}` }),
      el('ul', { class: 'mk-checkout__baris' }, ...p.items.map((i) => el('li', { text: `${i.nama} × ${i.qty} — ${formatRupiah(i.harga * i.qty)}` }))),
      el('p', { class: 'mk-harga-teks', text: 'Total ' + formatRupiah(p.total) }),
      el('p', { class: 'detail-meta', text: 'Menunggu konfirmasi penjual. Pembayaran dan pengambilan barang disepakati langsung (COD).' }),
      wa ? el('a', { class: 'btn btn-ghost', target: '_blank', rel: 'noopener', text: 'Kabari penjual via WhatsApp', href: `https://wa.me/${wa}?text=${encodeURIComponent(pesanWa(p))}` }) : '');
  }));
  dialogCheckout.showModal();
}

document.getElementById('btn-checkout').addEventListener('click', async () => {
  const dipilih = barisPilih();
  if (dipilih.length === 0) return;
  if (!Klien.sesi('pembeli')) {
    return bukaLogin('Masuk sebagai pembeli untuk membuat pesanan.', '', () => document.getElementById('btn-checkout').click());
  }

  const tombol = document.getElementById('btn-checkout');
  tombol.disabled = true;
  try {
    const { data } = await Klien.panggil('pembeli', '/pesanan', { method: 'POST', body: { items: dipilih.map((x) => ({ barang_id: x.k.id, qty: x.k.qty })) } });
    const id = new Set(dipilih.map((x) => x.k.id));
    keranjang = keranjang.filter((k) => !id.has(k.id));
    simpanKeranjang();
    renderKeranjang();
    tampilkanHasilPesanan(data);
  } catch (err) {
    toast(err.tampil || err.message);
    perbaruiRingkasan();
  }
});

renderKeranjang();
