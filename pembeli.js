/**
 * pembeli.js : halaman akun pembeli. /pesan = kotak pesan (Inbox), /pesanan = pesanan + beri rating.
 * Bergantung pada klien.js, script.js, dan (untuk /pesan) pesan.js.
 */
const STATUS_PESANAN = {
  menunggu:     'Menunggu konfirmasi',
  dikonfirmasi: 'Dikonfirmasi, siap ketemu',
  selesai:      'Selesai',
  dibatalkan:   'Dibatalkan',
};

const perluLogin = document.getElementById('perlu-login');
const inboxRoot  = document.getElementById('inbox-root');
const negoRoot   = document.getElementById('nego-inbox');
const pesananRoot = document.getElementById('pesanan-root');
let inbox = null;
let inboxNego = null;

document.getElementById('btn-masuk').addEventListener('click', () => bukaLogin('Masuk sebagai pembeli.', '', mulai));

function mulai() {
  const sesi = Klien.sesi('pembeli');
  perluLogin.hidden = !!sesi;
  if (!sesi) { [inboxRoot, pesananRoot, negoRoot].forEach((r) => { if (r) r.hidden = true; }); return; }

  if (inboxRoot) {
    inboxRoot.hidden = false;
    if (!inbox) { inbox = new Inbox(inboxRoot, { peran: 'pembeli' }); inbox.mulai(); }
  }
  if (pesananRoot) { pesananRoot.hidden = false; muatPesanan(); }
  if (negoRoot) {
    negoRoot.hidden = false;
    if (!inboxNego) { inboxNego = new InboxNego(negoRoot, { peran: 'pembeli' }); inboxNego.mulai(); }
  }
}
window.addEventListener('sesi-berubah', () => { inbox = null; inboxNego = null; mulai(); });
window.addEventListener('sesi-berakhir', mulai);

/* ---------- Pesanan ---------- */

async function muatPesanan() {
  pesananRoot.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat pesanan…' }));
  try {
    const { data } = await Klien.panggil('pembeli', '/pesanan');
    if (!data.length) {
      pesananRoot.replaceChildren(el('div', { class: 'mk-kosong mk-kosong--besar' },
        el('h2', { text: 'Belum ada pesanan' }), el('p', { text: 'Pesanan yang kamu buat dari keranjang akan muncul di sini.' }),
        el('a', { class: 'mk-btn', href: BASE_BERANDA, text: 'Mulai belanja' })));
      return;
    }
    pesananRoot.replaceChildren(...data.map(kartuPesanan));
  } catch (e) {
    pesananRoot.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message }),
      el('button', { type: 'button', class: 'btn-link', text: 'Coba lagi', onclick: muatPesanan }));
  }
}

function kartuPesanan(p) {
  const aksi = el('div', { class: 'mk-pesanan__aksi' });
  if (['menunggu', 'dikonfirmasi'].includes(p.status)) {
    aksi.append(el('button', { type: 'button', class: 'mk-btn mk-btn--garis mk-btn--kecil', text: 'Batalkan', onclick: () => ubahStatus(p.id, 'dibatalkan') }));
  }
  if (p.bisa_diulas) {
    aksi.append(el('button', { type: 'button', class: 'mk-btn mk-btn--kecil', text: 'Beri rating', onclick: () => bukaRating(p) }));
  }
  if (p.ulasan) {
    aksi.append(el('div', { class: 'mk-pesanan__ulasan' }, elBintang(p.ulasan.bintang, 1, { tanpaTeks: true }), p.ulasan.komentar ? el('span', { text: p.ulasan.komentar }) : ''));
  }

  return el('article', { class: 'mk-pesanan' },
    el('header', {},
      el('div', {}, el('strong', { text: `Pesanan #${p.id}` }), el('span', { class: 'detail-meta', text: ` · ${p.penjual.name} · ${formatTanggal(p.created_at)}` })),
      el('span', { class: 'mk-status mk-status--' + p.status, text: STATUS_PESANAN[p.status] || p.status })),
    el('ul', {}, ...p.items.map((i) => el('li', {}, el('span', { text: `${i.nama} × ${i.qty}` }), el('span', { text: formatRupiah(i.harga * i.qty) })))),
    el('footer', {}, el('strong', { text: 'Total ' + formatRupiah(p.total) }), aksi));
}

async function ubahStatus(id, status) {
  if (!confirm('Batalkan pesanan ini?')) return;
  try {
    await Klien.panggil('pembeli', `/pesanan/${id}/status`, { method: 'PATCH', body: { status } });
    toast('Pesanan dibatalkan.');
    muatPesanan();
  } catch (e) { toast(e.tampil || e.message); }
}

/* ---------- Rating ---------- */

const dialogRating = document.getElementById('dialog-rating');
const formRating = document.getElementById('form-rating');
let pesananDinilai = null;

function bukaRating(p) {
  pesananDinilai = p;
  formRating.reset();
  document.getElementById('rating-error').textContent = '';
  document.getElementById('rating-info').textContent = `Pesanan #${p.id} dari ${p.penjual.name}`;
  dialogRating.showModal();
}

formRating?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const galat = document.getElementById('rating-error');
  galat.textContent = '';
  try {
    await Klien.panggil('pembeli', `/pesanan/${pesananDinilai.id}/ulasan`, { method: 'POST', body: {
      bintang: Number(formRating.bintang.value),
      komentar: document.getElementById('rating-komentar').value.trim(),
    } });
    dialogRating.close();
    toast('Terima kasih, rating terkirim.');
    muatPesanan();
  } catch (err) { galat.textContent = err.tampil || err.message; }
});

mulai();
