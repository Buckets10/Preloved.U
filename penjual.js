/**
 * penjual.js : portal penjual (/penjual). Login penjual terpisah dari login pembeli (sesi "mk_sesi_penjual").
 * Bagian: Ringkasan (dasbor metrik), Barang, Pesanan, Pesan (DM), Pengeluaran. Semua data dari API peran "penjual".
 * Angka metrik dihitung server (app/Services/DasborPenjual.php); halaman ini hanya menampilkannya.
 */
const PERAN = 'penjual';
const BAGIAN = ['ringkasan', 'barang', 'pesanan', 'negosiasi', 'pesan', 'biaya'];
const PERIODE = [['7', '7 hari'], ['30', '30 hari'], ['90', '90 hari'], ['365', '1 tahun'], ['semua', 'Semua']];
const STATUS_PESANAN = { menunggu: 'Menunggu konfirmasi', dikonfirmasi: 'Dikonfirmasi', selesai: 'Selesai', dibatalkan: 'Dibatalkan' };
const JENIS_BIAYA = { modal: 'Modal barang', promosi: 'Promosi', ongkir: 'Ongkir / transport', lainnya: 'Lainnya' };

const $ = (id) => document.getElementById(id);
let periode = '30';
let filterPesanan = '';
let inbox = null;
let inboxNego = null;
let negoSebelumnya = null;
let timerLencana = null;

/* ---------- Notifikasi ---------- */

let timerToast;
function toast(pesan) {
  const t = $('toast');
  t.textContent = pesan;
  t.hidden = false;
  clearTimeout(timerToast);
  timerToast = setTimeout(() => { t.hidden = true; }, 4000);
}
const galat = (e) => toast(e.tampil || e.message);

const persen = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(n) + '%';
const angka = (n) => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n);

/* ---------- Masuk / daftar / keluar ---------- */

function pilihTab(daftar) {
  $('tab-masuk').setAttribute('aria-selected', String(!daftar));
  $('tab-daftar').setAttribute('aria-selected', String(daftar));
  $('form-pj-masuk').hidden = daftar;
  $('form-pj-daftar').hidden = !daftar;
}
$('tab-masuk').addEventListener('click', () => pilihTab(false));
$('tab-daftar').addEventListener('click', () => pilihTab(true));

$('form-pj-masuk').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('pj-error-masuk').textContent = '';
  try {
    await Klien.masuk(PERAN, $('pj-email').value.trim(), $('pj-password').value);
    $('form-pj-masuk').reset();
    tampil();
  } catch (err) { $('pj-error-masuk').textContent = err.tampil || err.message; }
});

$('form-pj-daftar').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('pj-error-daftar').textContent = '';
  try {
    await Klien.daftar(PERAN, $('pj-nama').value.trim(), $('pj-email-daftar').value.trim(), $('pj-password-daftar').value);
    $('form-pj-daftar').reset();
    tampil();
  } catch (err) { $('pj-error-daftar').textContent = err.tampil || err.message; }
});

$('pj-keluar').addEventListener('click', () => { Klien.keluar(PERAN); inbox = null; inboxNego = null; negoSebelumnya = null; tampil(); });
window.addEventListener('sesi-berakhir', (e) => { if (e.detail.peran === PERAN) { toast('Sesi berakhir, silakan masuk lagi.'); tampil(); } });

function tampil() {
  const sesi = Klien.sesi(PERAN);
  $('pj-masuk').hidden = !!sesi;
  $('pj-app').hidden = !sesi;
  $('pj-nav').hidden = !sesi;
  $('pj-keluar').hidden = !sesi;
  $('pj-pengguna').hidden = !sesi;
  clearInterval(timerLencana);
  if (!sesi) { $('pj-pengguna').textContent = ''; return; }

  $('pj-pengguna').textContent = sesi.name;
  timerLencana = setInterval(() => { if (!document.hidden) perbaruiLencana(); }, 30000);
  buka();
}

async function perbaruiLencana() {
  const set = (id, n) => { $(id).textContent = n; $(id).hidden = n === 0; };
  try {
    set('pj-badge-pesanan', (await Klien.panggil(PERAN, '/penjual/pesanan?status=menunggu')).data.length);
    set('pj-badge-pesan', (await Klien.panggil(PERAN, '/pesan/belum-dibaca')).jumlah);
    const nego = (await Klien.panggil(PERAN, '/negosiasi/belum-dibaca')).jumlah;
    set('pj-badge-nego', nego);
    if (negoSebelumnya !== null && nego > negoSebelumnya) toast('Ada pembaruan negosiasi harga.');
    negoSebelumnya = nego;
  } catch { /* lencana tidak kritis */ }
}

/* ---------- Navigasi antar bagian (hash) ---------- */

function buka() {
  const sesi = Klien.sesi(PERAN);
  if (!sesi) return;
  const bagian = BAGIAN.includes(location.hash.slice(1)) ? location.hash.slice(1) : 'ringkasan';
  BAGIAN.forEach((b) => { $('pj-' + b).hidden = b !== bagian; });
  document.querySelectorAll('#pj-nav a').forEach((a) => {
    if (a.getAttribute('href') === '#' + bagian) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
  });
  perbaruiLencana();   // lencana ikut diperbarui setiap pindah bagian, tidak hanya tiap 30 detik
  ({ ringkasan: muatRingkasan, barang: muatBarang, pesanan: muatPesanan, negosiasi: muatNegosiasi, pesan: muatPesan, biaya: muatBiaya })[bagian]();
}
window.addEventListener('hashchange', buka);

/* ---------- Ringkasan ---------- */

async function muatRingkasan() {
  const root = $('pj-ringkasan');
  if (!root.children.length) root.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat ringkasan…' }));
  try {
    const { data } = await Klien.panggil(PERAN, '/penjual/dasbor?periode=' + periode);
    root.replaceChildren(...isiRingkasan(data));
  } catch (e) {
    root.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message }),
      el('button', { type: 'button', class: 'btn-link', text: 'Coba lagi', onclick: muatRingkasan }));
  }
}

function isiRingkasan(d) {
  const m = d.metrik, r = d.rincian;
  const namaPeriode = (PERIODE.find((p) => p[0] === d.periode) || ['', ''])[1];
  const bagian = [el('h2', { id: 'h-ringkasan', class: 'sr-only', text: 'Ringkasan penjualan' })];

  // 1. Yang perlu ditindak sekarang
  const tindak = [];
  if (d.perhatian.pesanan_menunggu) tindak.push(el('a', { href: '#pesanan', text: `${d.perhatian.pesanan_menunggu} pesanan menunggu konfirmasimu` }));
  if (d.perhatian.negosiasi_menunggu) tindak.push(el('a', { href: '#negosiasi', text: `${d.perhatian.negosiasi_menunggu} tawaran harga menunggu responsmu` }));
  if (d.perhatian.pesan_belum_dibaca) tindak.push(el('a', { href: '#pesan', text: `${d.perhatian.pesan_belum_dibaca} pesan belum dibaca` }));
  bagian.push(el('div', { class: 'pj-perhatian' + (tindak.length ? '' : ' beres') }, tindak.length ? el('strong', { text: 'Perlu ditindak' }) : el('span', { text: 'Tidak ada pesanan atau pesan yang menunggu. Semua beres.' }), ...tindak));

  // 2. Pilih periode
  bagian.push(el('div', { class: 'pj-kepala' },
    el('p', { class: 'detail-meta', text: d.periode === 'semua' ? 'Sejak awal berjualan' : `${namaPeriode} terakhir` }),
    el('div', { class: 'pj-segmen', role: 'group', 'aria-label': 'Periode' },
      ...PERIODE.map(([k, label]) => el('button', { type: 'button', 'aria-pressed': String(k === d.periode), text: label, onclick: () => { periode = k; muatRingkasan(); } })))));

  // 3. Pendapatan + grafik
  const banding = d.perbandingan;
  let ket = '';
  if (banding) {
    if (banding.pendapatan_delta_persen !== null) ket = `${banding.pendapatan_delta_persen >= 0 ? 'Naik' : 'Turun'} ${persen(Math.abs(banding.pendapatan_delta_persen))} dibanding ${namaPeriode} sebelumnya (${formatRupiah(banding.pendapatan_lalu)})`;
    else ket = m.pendapatan > 0 ? `Belum ada penjualan di ${namaPeriode} sebelumnya untuk dibandingkan.` : '';
  }
  bagian.push(el('section', { class: 'pj-hero', 'aria-labelledby': 'h-pendapatan' },
    el('div', { class: 'pj-hero__angka' },
      el('h3', { id: 'h-pendapatan', text: 'Pendapatan penjualan' }),
      el('p', { class: 'pj-besar', text: formatRupiah(m.pendapatan) }),
      el('p', { class: 'detail-meta', text: `${m.pesanan_selesai} pesanan selesai` }),
      ket ? el('p', { class: 'detail-meta', text: ket }) : ''),
    grafik(d.seri, m.pendapatan)));

  // 4. Metrik lain: daftar berdefinisi (bukan deretan kartu)
  const baris = (nama, rumus, nilai, rincian, kosong) => el('div', { class: 'pj-baris' + (nilai === null ? ' kosong' : '') },
    el('dt', {}, el('strong', { text: nama }), el('span', { text: rumus })),
    el('dd', {}, el('span', { class: 'pj-nilai', text: nilai === null ? '—' : nilai }), el('span', { class: 'detail-meta', text: nilai === null ? kosong : rincian })));

  bagian.push(el('div', { class: 'pj-ledger' },
    el('section', { 'aria-labelledby': 'h-hasil' }, el('h3', { id: 'h-hasil', text: 'Hasil' }), el('dl', {},
      baris('Laba bersih', 'Pendapatan dikurangi semua pengeluaran yang kamu catat', formatRupiah(m.laba_bersih),
        `${formatRupiah(m.pendapatan)} − ${formatRupiah(m.total_pengeluaran)} pengeluaran`, ''),
      baris('Ukuran transaksi rata-rata', 'Pendapatan dibagi jumlah pesanan selesai', m.ukuran_transaksi_rata === null ? null : formatRupiah(m.ukuran_transaksi_rata),
        `dari ${m.pesanan_selesai} pesanan`, 'Belum ada pesanan selesai pada periode ini.'))),
    el('section', { 'aria-labelledby': 'h-pelanggan' }, el('h3', { id: 'h-pelanggan', text: 'Pelanggan' }), el('dl', {},
      baris('Tingkat konversi', 'Calon pembeli (chat atau pesan) yang akhirnya membeli', m.tingkat_konversi === null ? null : persen(m.tingkat_konversi),
        `${r.prospek_membeli} dari ${r.prospek} calon pembeli`, 'Belum ada calon pembeli pada periode ini.'),
      baris('Biaya akuisisi pelanggan (CAC)', 'Biaya promosi dibagi pelanggan baru', m.cac === null ? null : formatRupiah(m.cac),
        `${formatRupiah(r.biaya_promosi)} promosi untuk ${r.pelanggan_baru} pelanggan baru`, 'Belum ada pelanggan baru pada periode ini.'),
      baris('Nilai seumur hidup pelanggan (CLV)', 'Rata-rata total belanja per pelanggan sejak awal (riwayat nyata, bukan prediksi)', m.clv === null ? null : formatRupiah(m.clv),
        `${r.pelanggan_total} pelanggan, rata-rata ${angka(r.frekuensi_beli)}× beli`, 'Belum ada pelanggan yang menyelesaikan pesanan.'),
      baris('Tingkat churn', `Pelanggan yang terakhir membeli lebih dari ${r.hari_churn} hari lalu`, m.churn === null ? null : persen(m.churn),
        `${r.pelanggan_tidak_aktif} dari ${r.pelanggan_total} pelanggan tidak aktif`,
        r.pelanggan_total === 0 ? 'Belum ada pelanggan.' : `Butuh riwayat penjualan lebih dari ${r.hari_churn} hari.`)))));

  // 5. Barang terlaris + rating
  const rating = d.rating;
  bagian.push(el('div', { class: 'pj-dua' },
    el('section', { 'aria-labelledby': 'h-laris' }, el('h3', { id: 'h-laris', text: 'Barang terlaris' }),
      d.terlaris.length
        ? el('ol', { class: 'pj-daftar' }, ...d.terlaris.map((b) => el('li', {}, el('span', { text: `${b.nama} × ${b.qty}` }), el('strong', { text: formatRupiah(b.pendapatan) }))))
        : el('p', { class: 'detail-meta', text: 'Belum ada barang terjual pada periode ini.' })),
    el('section', { 'aria-labelledby': 'h-rating' }, el('h3', { id: 'h-rating', text: 'Rating dari pembeli' }),
      rating.jumlah
        ? el('div', {}, el('p', { class: 'pj-besar kecil', text: angka(rating.rata_rata) + ' / 5' }), elBintang(rating.rata_rata, rating.jumlah),
            el('ul', { class: 'pj-sebaran', 'aria-label': 'Sebaran bintang' }, ...[5, 4, 3, 2, 1].map((b) => el('li', {},
              el('span', { text: b + ' bintang' }),
              el('span', { class: 'pj-sebaran__batang' }, el('i', { style: `width:${Math.round(rating.sebaran[b] / rating.jumlah * 100)}%` })),
              el('span', { text: rating.sebaran[b] })))))
        : el('p', { class: 'detail-meta', text: 'Belum ada ulasan. Rating muncul setelah pembeli menyelesaikan pesanan dan menilai.' }))));

  return bagian;
}

/** Grafik batang pendapatan (SVG). Tinggi batang = pendapatan di titik itu; setiap batang punya <title> untuk pembaca layar/hover. */
function grafik(seri, total) {
  const wadah = el('div', { class: 'pj-grafik' });
  if (total === 0) {
    wadah.append(el('p', { class: 'detail-meta', text: 'Belum ada penjualan selesai pada periode ini.' }));
    return wadah;
  }
  const NS = 'http://www.w3.org/2000/svg';
  const L = 640, T = 170, ATAS = 8, BAWAH = 22;
  const maks = Math.max(...seri.titik.map((t) => t.nilai), 1);
  const lebar = L / seri.titik.length;
  const svg = document.createElementNS(NS, 'svg');
  svg.setAttribute('viewBox', `0 0 ${L} ${T}`);
  svg.setAttribute('role', 'img');
  svg.setAttribute('aria-label', `Pendapatan per ${seri.mode}, total ${formatRupiah(total)}`);

  const label = (kunci) => new Date(kunci.length === 7 ? kunci + '-01' : kunci).toLocaleDateString('id-ID', seri.mode === 'bulan' ? { month: 'short', year: '2-digit' } : { day: 'numeric', month: 'short' });
  seri.titik.forEach((t, i) => {
    const tinggi = Math.round((t.nilai / maks) * (T - ATAS - BAWAH));
    const g = document.createElementNS(NS, 'rect');
    g.setAttribute('x', String(i * lebar + lebar * 0.15));
    g.setAttribute('width', String(Math.max(2, lebar * 0.7)));
    g.setAttribute('y', String(T - BAWAH - tinggi));
    g.setAttribute('height', String(Math.max(tinggi, t.nilai > 0 ? 2 : 0)));
    g.setAttribute('rx', '2');
    const judul = document.createElementNS(NS, 'title');
    judul.textContent = `${label(t.kunci)}: ${formatRupiah(t.nilai)} (${t.pesanan} pesanan)`;
    g.append(judul);
    svg.append(g);
  });
  [0, Math.floor((seri.titik.length - 1) / 2), seri.titik.length - 1].forEach((i, n) => {
    const tx = document.createElementNS(NS, 'text');
    tx.textContent = label(seri.titik[i].kunci);
    tx.setAttribute('x', String(n === 0 ? 0 : n === 2 ? L : i * lebar + lebar / 2));
    tx.setAttribute('y', String(T - 5));
    tx.setAttribute('text-anchor', n === 0 ? 'start' : n === 2 ? 'end' : 'middle');
    svg.append(tx);
  });
  wadah.append(svg);
  return wadah;
}

/* ---------- Barang: tambah, ubah, hapus (hanya barang milik sendiri) ---------- */

let daftarBarang = [];
const dialogBarang = $('dialog-barang');
const formBarang = $('form-barang');
let barangDiedit = null;
const FOTO_MAKS = 2 * 1024 * 1024;

async function muatBarang() {
  const root = $('pj-barang-isi');
  root.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat barang…' }));
  try {
    const { data } = await Klien.panggil(PERAN, '/penjual/barang');
    daftarBarang = data;
    if (!data.length) {
      root.replaceChildren(el('div', { class: 'mk-kosong mk-kosong--besar' }, el('h3', { text: 'Belum ada barang' }),
        el('p', { text: 'Pasang barang pertamamu. Begitu disimpan, langsung tampil di toko.' }),
        el('button', { type: 'button', class: 'mk-btn', text: 'Tambah barang pertama', onclick: () => bukaFormBarang() })));
      return;
    }
    const kepala = ['Barang', 'Harga', 'Stok', 'Status', 'Chat', 'Terjual', 'Pendapatan', 'Aksi'].map((t, i) => el('th', { scope: 'col', class: i > 0 && i !== 3 && i !== 7 ? 'angka' : '', text: t }));
    const tabel = el('table', { class: 'pj-tabel' }, el('caption', { class: 'sr-only', text: 'Barang yang kamu jual' }),
      el('thead', {}, el('tr', {}, ...kepala)),
      el('tbody', {}, ...data.map((b) => el('tr', {},
        el('th', { scope: 'row' }, el('div', { class: 'pj-barang' },
          b.foto_url ? el('img', { src: b.foto_url, alt: '', width: 40, height: 40 }) : el('span', { class: 'mk-chat__ph', html: svgIkon(b.kategori, 18) }),
          el('div', {}, el('a', { href: `${BASE_BERANDA}barang/${b.id}`, target: '_blank', rel: 'noopener', text: b.nama }), el('span', { class: 'detail-meta', text: b.kategori })))),
        el('td', { class: 'angka', text: formatRupiah(b.harga) }),
        el('td', { class: 'angka', text: String(b.stok) }),
        el('td', {}, el('span', { class: 'mk-status mk-status--' + (b.status === 'terjual' ? 'dibatalkan' : 'selesai'), text: b.status === 'nego' ? 'Bisa nego' : b.status === 'terjual' ? 'Terjual' : 'Tersedia' })),
        el('td', { class: 'angka', text: String(b.statistik.jumlah_percakapan) }),
        el('td', { class: 'angka', text: String(b.statistik.terjual_qty) }),
        el('td', { class: 'angka', text: formatRupiah(b.statistik.pendapatan) }),
        el('td', { class: 'pj-aksi' },
          el('button', { type: 'button', class: 'btn-link', text: 'Ubah', 'aria-label': 'Ubah ' + b.nama, onclick: () => bukaFormBarang(b) }),
          el('button', { type: 'button', class: 'btn-link pj-hapus', text: 'Hapus', 'aria-label': 'Hapus ' + b.nama, onclick: () => hapusBarang(b) }))))));
    root.replaceChildren(el('div', { class: 'pj-gulir' }, tabel));
  } catch (e) {
    root.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message }));
  }
}

function bukaFormBarang(b = null) {
  barangDiedit = b;
  formBarang.reset();
  $('barang-error').textContent = '';
  $('judul-barang').textContent = b ? 'Ubah barang' : 'Tambah barang';
  const isi = { nama: b?.nama, merk: b && b.merk !== 'Tanpa merk' ? b.merk : '', ukuran: b && b.ukuran !== '-' ? b.ukuran : '', kondisi: b?.kondisi, harga: b?.harga, kategori: b?.kategori, status: b?.status, stok: b?.stok, wa: b ? b.wa : (daftarBarang[0]?.wa || ''), deskripsi: b?.deskripsi };
  Object.entries(isi).forEach(([k, v]) => { if (v !== undefined && v !== null) $('b-' + k).value = v; });
  tampilkanPratinjau(b?.foto_url || '', b?.foto_url ? 'Foto saat ini. Pilih file baru untuk menggantinya.' : '');
  dialogBarang.showModal();
}

function tampilkanPratinjau(src, ket) {
  $('b-pratinjau').hidden = !src;
  if (src) $('b-pratinjau').querySelector('img').src = src;
  $('b-foto-ket').textContent = ket;
}

$('pj-tambah').addEventListener('click', () => bukaFormBarang());

$('b-foto').addEventListener('change', () => {
  const f = $('b-foto').files[0];
  if (!f) return tampilkanPratinjau(barangDiedit?.foto_url || '', barangDiedit?.foto_url ? 'Foto saat ini.' : '');
  if (f.size > FOTO_MAKS) { $('b-foto').value = ''; $('barang-error').textContent = 'Foto terlalu besar. Maksimal 2 MB.'; return; }
  $('barang-error').textContent = '';
  tampilkanPratinjau(URL.createObjectURL(f), f.name);
});

formBarang.addEventListener('submit', async (e) => {
  e.preventDefault();
  const galatEl = $('barang-error');
  galatEl.textContent = '';
  const ambil = (id) => $(id).value.trim();

  const fd = new FormData();
  fd.append('nama', ambil('b-nama'));
  fd.append('merk', ambil('b-merk') || 'Tanpa merk');
  fd.append('ukuran', ambil('b-ukuran') || '-');
  fd.append('kondisi', $('b-kondisi').value);
  fd.append('harga', ambil('b-harga'));
  fd.append('kategori', $('b-kategori').value);
  fd.append('status', $('b-status').value);
  fd.append('stok', ambil('b-stok') || '1');
  fd.append('wa', ambil('b-wa'));
  fd.append('deskripsi', ambil('b-deskripsi'));
  const foto = $('b-foto').files[0];
  if (foto) fd.append('foto', foto);

  // PHP tidak membaca multipart pada method PUT asli: update dikirim POST + _method=PUT (didukung Request.php).
  let path = '/barang';
  if (barangDiedit) { fd.append('_method', 'PUT'); path += '/' + barangDiedit.id; }

  $('b-simpan').disabled = true;
  try {
    await Klien.panggil(PERAN, path, { method: 'POST', body: fd });
    dialogBarang.close();
    toast(barangDiedit ? 'Perubahan disimpan.' : 'Barang ditambahkan dan sudah tampil di toko.');
    muatBarang();
  } catch (err) {
    galatEl.textContent = Object.values(err.errors || {}).flat().join(' ') || err.message;
  } finally {
    $('b-simpan').disabled = false;
  }
});

dialogBarang.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', () => dialogBarang.close()));
dialogBarang.addEventListener('click', (e) => { if (e.target === dialogBarang) dialogBarang.close(); });

async function hapusBarang(b) {
  if (!confirm(`Hapus "${b.nama}" dari tokomu? Barang akan hilang dari toko. Riwayat pesanan tetap tersimpan.`)) return;
  try {
    await Klien.panggil(PERAN, '/barang/' + b.id, { method: 'DELETE' });
    toast('Barang dihapus.');
    muatBarang();
  } catch (e) { galat(e); }
}

/* ---------- Pesanan ---------- */

$('pj-saring-pesanan').addEventListener('click', (e) => {
  const b = e.target.closest('button');
  if (!b) return;
  filterPesanan = b.dataset.status;
  $('pj-saring-pesanan').querySelectorAll('button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
  muatPesanan();
});

async function muatPesanan() {
  const root = $('pj-pesanan-isi');
  root.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat pesanan…' }));
  try {
    const { data } = await Klien.panggil(PERAN, '/penjual/pesanan' + (filterPesanan ? '?status=' + filterPesanan : ''));
    root.replaceChildren(...(data.length ? data.map(kartuPesanan) : [el('p', { class: 'mk-chat__info', text: 'Belum ada pesanan pada filter ini.' })]));
    perbaruiLencana();
  } catch (e) { root.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message })); }
}

function kartuPesanan(p) {
  const tombol = (teks, status, garis) => el('button', { type: 'button', class: 'mk-btn mk-btn--kecil' + (garis ? ' mk-btn--garis' : ''), text: teks, onclick: () => ubahStatus(p, status) });
  const aksi = el('div', { class: 'mk-pesanan__aksi' });
  if (p.status === 'menunggu') aksi.append(tombol('Konfirmasi', 'dikonfirmasi'), tombol('Tolak', 'dibatalkan', true));
  if (p.status === 'dikonfirmasi') aksi.append(tombol('Tandai selesai', 'selesai'), tombol('Batalkan', 'dibatalkan', true));
  if (p.ulasan) aksi.append(el('div', { class: 'mk-pesanan__ulasan' }, elBintang(p.ulasan.bintang, 1, { tanpaTeks: true }), p.ulasan.komentar ? el('span', { text: p.ulasan.komentar }) : ''));

  return el('article', { class: 'mk-pesanan' },
    el('header', {},
      el('div', {}, el('strong', { text: `Pesanan #${p.id}` }), el('span', { class: 'detail-meta', text: ` · ${p.pembeli.name} · ${formatTanggal(p.created_at)}` })),
      el('span', { class: 'mk-status mk-status--' + p.status, text: STATUS_PESANAN[p.status] })),
    el('ul', {}, ...p.items.map((i) => el('li', {}, el('span', { text: `${i.nama} × ${i.qty}` }), el('span', { text: formatRupiah(i.harga * i.qty) })))),
    p.catatan ? el('p', { class: 'detail-meta', text: 'Catatan pembeli: ' + p.catatan }) : '',
    el('footer', {}, el('strong', { text: 'Total ' + formatRupiah(p.total) }), aksi));
}

async function ubahStatus(p, status) {
  const nama = { dikonfirmasi: 'mengonfirmasi (stok barang akan berkurang)', selesai: 'menandai selesai', dibatalkan: 'membatalkan' }[status];
  if (!confirm(`Yakin ${nama} pesanan #${p.id}?`)) return;
  try {
    await Klien.panggil(PERAN, `/pesanan/${p.id}/status`, { method: 'PATCH', body: { status } });
    toast('Status pesanan diperbarui.');
    muatPesanan();
  } catch (e) { galat(e); }
}

/* ---------- Negosiasi harga ---------- */

function muatNegosiasi() {
  if (!inboxNego) { inboxNego = new InboxNego($('pj-nego-inbox'), { peran: PERAN }); inboxNego.mulai(); }
  else inboxNego.muatDaftar();
}

/* ---------- Pesan (DM) ---------- */

function muatPesan() {
  if (!inbox) { inbox = new Inbox($('pj-inbox'), { peran: PERAN }); inbox.mulai(); }
  else inbox.muatDaftar();
}

/* ---------- Pengeluaran ---------- */

$('biaya-tanggal').value = new Date().toISOString().slice(0, 10);

async function muatBiaya() {
  const root = $('pj-biaya-isi');
  try {
    const { data } = await Klien.panggil(PERAN, '/penjual/pengeluaran');
    if (!data.length) { root.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Belum ada pengeluaran tercatat.' })); return; }
    root.replaceChildren(el('div', { class: 'pj-gulir' }, el('table', { class: 'pj-tabel' }, el('caption', { class: 'sr-only', text: 'Pengeluaran' }),
      el('thead', {}, el('tr', {}, ...['Tanggal', 'Jenis', 'Catatan', 'Jumlah', ''].map((t, i) => el('th', { scope: 'col', class: i === 3 ? 'angka' : '', text: t })))),
      el('tbody', {}, ...data.map((b) => el('tr', {},
        el('td', { text: formatTanggal(b.tanggal) }), el('td', { text: JENIS_BIAYA[b.jenis] }), el('td', { text: b.catatan || '—' }),
        el('td', { class: 'angka', text: formatRupiah(b.jumlah) }),
        el('td', {}, el('button', { type: 'button', class: 'btn-link', text: 'Hapus', onclick: () => hapusBiaya(b) }))))))));
  } catch (e) { root.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message })); }
}

$('form-biaya').addEventListener('submit', async (e) => {
  e.preventDefault();
  $('biaya-error').textContent = '';
  try {
    await Klien.panggil(PERAN, '/penjual/pengeluaran', { method: 'POST', body: {
      jenis: $('biaya-jenis').value, jumlah: Number($('biaya-jumlah').value), tanggal: $('biaya-tanggal').value, catatan: $('biaya-catatan').value.trim(),
    } });
    $('biaya-jumlah').value = '';
    $('biaya-catatan').value = '';
    toast('Pengeluaran dicatat.');
    muatBiaya();
  } catch (err) { $('biaya-error').textContent = err.tampil || err.message; }
});

async function hapusBiaya(b) {
  if (!confirm(`Hapus pengeluaran ${formatRupiah(b.jumlah)} (${JENIS_BIAYA[b.jenis]})?`)) return;
  try { await Klien.panggil(PERAN, '/penjual/pengeluaran/' + b.id, { method: 'DELETE' }); muatBiaya(); } catch (e) { galat(e); }
}

tampil();
