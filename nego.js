/**
 * nego.js : ruang negosiasi harga (gaya obrolan) untuk pembeli (dialog di halaman barang, /negosiasi) dan penjual (portal).
 *   new RuangNego(root, { peran, onUbah })   satu negosiasi: buka(id) atau untukBarang(barang)
 *   new InboxNego(root, { peran })           daftar negosiasi + RuangNego di sebelahnya
 * Tombol yang muncul mengikuti "bisa" dari server (server yang memutuskan siapa boleh apa). Teks dari data
 * dimasukkan lewat textContent. Pembaruan lawan diambil dengan polling 5 dtk (ruang) / 15 dtk (daftar).
 */
const WAKTU_NEGO = { dateStyle: 'medium', timeStyle: 'short' };
const tglJam = (iso) => new Date(iso).toLocaleString('id-ID', WAKTU_NEGO);
const hargaNego = (n) => formatRupiah(n);

/** Pembeli memakai harga kesepakatan: server yang menghitung harga, klien hanya mengirim id kesepakatan. */
async function beliHargaSepakat(n) {
  if (!confirm(`Beli "${n.barang ? n.barang.nama : 'barang'}" dengan harga kesepakatan ${hargaNego(n.harga_final)}?`)) return;
  try {
    await Klien.panggil('pembeli', '/pesanan', { method: 'POST', body: { items: [{ barang_id: n.barang_id, qty: 1, negosiasi_id: n.id }] } });
    if (typeof toast === 'function') toast('Pesanan dibuat dengan harga kesepakatan.');
    window.location.href = BASE_BERANDA + 'pesanan';
  } catch (e) {
    if (typeof toast === 'function') toast(e.tampil || e.message); else alert(e.tampil || e.message);
  }
}

class RuangNego {
  constructor(root, { peran, onUbah }) {
    this.root = root;
    this.peran = peran;
    this.onUbah = onUbah || (() => {});
    this.n = null;
    this.timer = null;
    this.tanda = '';

    root.classList.add('mk-nego');
    this.ringkas = el('div', { class: 'mk-nego__ringkas' });
    this.tenggat = el('p', { class: 'mk-nego__tenggat' });
    this.riwayat = el('div', { class: 'mk-nego__riwayat', role: 'log', 'aria-live': 'polite', 'aria-label': 'Riwayat negosiasi', tabindex: '0' });
    this.galat = el('p', { class: 'form-error', role: 'alert' });
    this.aksi = el('div', { class: 'mk-nego__aksi' });
    root.replaceChildren(this.ringkas, this.tenggat, this.riwayat, this.galat, this.aksi);
  }

  tutup() { clearInterval(this.timer); this.timer = null; }

  /** Buka negosiasi yang ada. */
  async buka(id) {
    this.tutup();
    this.galat.textContent = '';
    this.riwayat.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat negosiasi…' }));
    try {
      const { data } = await Klien.panggil(this.peran, '/negosiasi/' + id);
      this.render(data);
      this.timer = setInterval(() => this.segarkan(), 5000);
      this.onUbah();
    } catch (e) {
      this.riwayat.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message }),
        el('button', { type: 'button', class: 'btn-link', text: 'Coba lagi', onclick: () => this.buka(id) }));
    }
  }

  /** Pembeli, halaman barang: buka negosiasi terbaru untuk barang ini, atau tampilkan form tawaran pertama. */
  async untukBarang(barang) {
    this.tutup();
    this.galat.textContent = '';
    this.riwayat.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat…' }));
    this.aksi.replaceChildren();
    try {
      const { data } = await Klien.panggil(this.peran, '/negosiasi?barang_id=' + barang.id);
      if (data.length) return this.buka(data[0].id);
    } catch (e) { /* tetap bisa memulai yang baru */ }
    this.tampilBaru(barang);
  }

  tampilBaru(barang) {
    this.n = null;
    this.ringkas.replaceChildren(
      this.kartuBarang(barang),
      el('dl', { class: 'mk-nego__angka' },
        this.angka('Harga awal', hargaNego(barang.harga)),
        this.angka('Penawaran terbaru', '—', true),
        this.angka('Status', 'Belum ada penawaran')));
    this.tenggat.textContent = 'Harga barang tidak berubah sampai penjual setuju. Penawaran berlaku 48 jam.';
    this.riwayat.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Ajukan harga yang menurutmu pas. Penjual bisa menerima, menolak, atau mengajukan tawaran balik.' }));
    this.aksi.replaceChildren(this.formHarga('Ajukan Nego', `di bawah ${hargaNego(barang.harga)}`, async (harga) => {
      const { data } = await Klien.panggil(this.peran, '/negosiasi', { method: 'POST', body: { barang_id: barang.id, harga } });
      this.render(data);
      this.timer = setInterval(() => this.segarkan(), 5000);
      this.onUbah();
    }));
  }

  async segarkan() {
    if (document.hidden || !this.n) return;
    try {
      const { data } = await Klien.panggil(this.peran, '/negosiasi/' + this.n.id);
      const tanda = data.status + ':' + data.riwayat.length + ':' + data.harga_terakhir;
      if (tanda !== this.tanda) { this.render(data); this.onUbah(); }
    } catch (e) { /* percobaan berikutnya */ }
  }

  /* ---------- Tampilan ---------- */

  angka(label, nilai, utama = false, ket = '') {
    return el('div', { class: utama ? 'utama' : '' }, el('dt', { text: label }), el('dd', { text: nilai }), ket ? el('small', { text: ket }) : '');
  }

  kartuBarang(b) {
    const foto = b.foto_url ? el('img', { src: b.foto_url, alt: '', width: 44, height: 44 }) : el('span', { class: 'mk-chat__ph', html: svgIkon('bag', 20) });
    return el('div', { class: 'mk-nego__barang' }, foto,
      el('a', { href: `${BASE_BERANDA}barang/${b.id}`, text: b.nama }));
  }

  render(n) {
    this.n = n;
    this.tanda = n.status + ':' + n.riwayat.length + ':' + n.harga_terakhir;
    this.galat.textContent = '';

    const penawar = [...n.riwayat].reverse().find((r) => r.aksi === 'tawar' || r.aksi === 'tawar_balik');
    const sepakat = n.status === 'disepakati' || n.harga_final !== null;
    this.ringkas.replaceChildren(
      n.barang ? this.kartuBarang(n.barang) : el('p', { class: 'detail-meta', text: 'Barang sudah dihapus penjual' }),
      el('dl', { class: 'mk-nego__angka' },
        this.angka('Harga awal', hargaNego(n.harga_awal)),
        this.angka(sepakat ? 'Harga kesepakatan' : 'Penawaran terbaru', hargaNego(sepakat ? n.harga_final : n.harga_terakhir), true,
          sepakat ? '' : (penawar ? 'oleh ' + (penawar.pelaku.peran === 'penjual' ? 'penjual' : 'pembeli') : '')),
        el('div', {}, el('dt', { text: 'Status' }), el('dd', {}, el('span', { class: 'mk-nego-status mk-nego-status--' + n.status, text: n.label })))));

    this.tenggat.textContent = this.teksTenggat(n);
    this.gambarRiwayat(n);
    this.gambarAksi(n);
  }

  teksTenggat(n) {
    const sampai = n.berlaku_sampai ? tglJam(n.berlaku_sampai) : '';
    if (n.aktif) return `Tawaran berlaku sampai ${sampai}. Jika tidak direspons, negosiasi kedaluwarsa.`;
    if (n.status === 'disepakati') {
      return n.dipakai ? 'Kesepakatan ini sudah dipakai untuk sebuah pesanan.'
        : `Harga kesepakatan berlaku sampai ${sampai}. Selesaikan checkout sebelum batas waktu.`;
    }
    return {
      ditolak: 'Penawaran ditolak, negosiasi berakhir. Penawaran yang ditolak tidak bisa dipakai untuk checkout.',
      berakhir: 'Negosiasi dihentikan. Tidak ada kesepakatan harga.',
      kedaluwarsa: 'Batas waktu habis. Tidak ada kesepakatan harga.',
    }[n.status] || '';
  }

  gambarRiwayat(n) {
    const saya = Klien.sesi(this.peran)?.id;
    const dekat = this.riwayat.scrollHeight - this.riwayat.scrollTop - this.riwayat.clientHeight < 80;
    const nama = (r) => (r.pelaku.name ? r.pelaku.name : (r.pelaku.peran === 'penjual' ? 'Penjual' : 'Pembeli'));
    const waktu = (r) => el('time', { datetime: r.created_at, text: tglJam(r.created_at) });

    this.riwayat.replaceChildren(...n.riwayat.map((r) => {
      if (r.aksi === 'tawar' || r.aksi === 'tawar_balik') {
        const milikku = r.pelaku.id === saya;
        return el('div', { class: `mk-tawaran mk-tawaran--${r.pelaku.peran} ${milikku ? 'saya' : 'lawan'}` },
          el('span', { class: 'mk-tawaran__siapa', text: `${r.pelaku.peran === 'penjual' ? 'Penjual' : 'Pembeli'} · ${nama(r)}` }),
          el('span', { class: 'mk-tawaran__aksi', text: r.aksi === 'tawar_balik' ? 'mengajukan tawaran balik' : 'mengajukan penawaran' }),
          el('strong', { class: 'mk-tawaran__harga', text: hargaNego(r.harga) }),
          waktu(r));
      }
      const teks = {
        terima: `${nama(r)} menerima tawaran ${hargaNego(r.harga)}. Kesepakatan tercapai.`,
        tolak: `${nama(r)} menolak tawaran ${hargaNego(r.harga)}.`,
        hentikan: `${nama(r)} mengakhiri negosiasi.`,
        kedaluwarsa: 'Batas waktu habis. Negosiasi kedaluwarsa.',
        barang_habis: 'Barang sudah tidak tersedia. Negosiasi berakhir.',
      }[r.aksi] || r.aksi;
      return el('div', { class: 'mk-nego__sistem' + (r.aksi === 'terima' ? ' sukses' : '') }, el('span', { text: teks }), waktu(r));
    }));
    if (dekat || this.riwayat.scrollTop === 0) this.riwayat.scrollTop = this.riwayat.scrollHeight;
  }

  gambarAksi(n) {
    const b = n.bisa;
    const isi = [];
    const milikPenjual = this.peran === 'penjual';

    if (n.status === 'disepakati') {
      isi.push(el('div', { class: 'mk-nego__sepakat' },
        el('strong', { text: 'Kesepakatan tercapai' }),
        el('span', { text: `Pembeli dan penjual setuju pada harga final ${hargaNego(n.harga_final)}.` })));
    }

    if (b.terima) {
      const sebutan = milikPenjual ? 'Penawaran' : 'Tawaran';
      isi.push(el('div', { class: 'mk-nego__tombol' },
        el('button', { type: 'button', class: 'mk-btn', text: `Terima ${sebutan}`, onclick: () => this.kirim('terima', { harga: n.harga_terakhir }, `Terima harga ${hargaNego(n.harga_terakhir)}? Harga ini akan menjadi harga kesepakatan.`) }),
        el('button', { type: 'button', class: 'mk-btn mk-btn--garis', text: `Tolak ${sebutan}`, onclick: () => this.kirim('tolak', {}, `Tolak ${sebutan.toLowerCase()} ${hargaNego(n.harga_terakhir)}? Negosiasi akan berakhir.`) })));
    }
    if (b.tawar) {
      const petunjuk = milikPenjual ? `antara ${hargaNego(n.harga_terakhir + 1)} dan ${hargaNego(n.harga_awal)}` : `di bawah ${hargaNego(n.harga_terakhir)}`;
      isi.push(this.formHarga(milikPenjual ? 'Ajukan Tawaran Balik' : 'Ajukan Harga Baru', petunjuk, async (harga) => {
        const { data } = await Klien.panggil(this.peran, `/negosiasi/${n.id}/tawar`, { method: 'POST', body: { harga } });
        this.render(data); this.onUbah();
      }));
    }
    if (b.beli) {
      isi.push(el('button', { type: 'button', class: 'mk-btn mk-btn--besar', text: 'Beli dengan Harga Kesepakatan', onclick: () => beliHargaSepakat(n) }));
    } else if (n.status === 'disepakati' && milikPenjual && !n.dipakai) {
      isi.push(el('p', { class: 'detail-meta', text: 'Menunggu pembeli menyelesaikan checkout dengan harga kesepakatan.' }));
    }
    if (n.aktif && !b.terima) {
      isi.push(el('p', { class: 'detail-meta', text: `Menunggu respons ${n.lawan.name}…` }));
    }
    if (b.ulang) {
      isi.push(el('button', { type: 'button', class: 'mk-btn mk-btn--garis', text: 'Mulai negosiasi baru', onclick: () => this.tampilBaru(n.barang) }));
    }
    if (b.hentikan) {
      isi.push(el('button', { type: 'button', class: 'btn-link mk-nego__hentikan', text: 'Hentikan negosiasi', onclick: () => this.kirim('hentikan', {}, 'Hentikan negosiasi ini? Tidak ada harga yang disepakati.') }));
    }
    this.aksi.replaceChildren(...isi);
  }

  formHarga(tombol, petunjuk, kirim) {
    const input = el('input', { type: 'number', min: 1, step: 1, inputmode: 'numeric', placeholder: petunjuk, 'aria-label': 'Harga dalam rupiah', required: true });
    const btn = el('button', { type: 'submit', class: 'mk-btn', text: tombol });
    const form = el('form', { class: 'mk-nego__form' },
      el('label', {}, el('span', { text: 'Harga (Rp)' }), input), btn);
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      this.galat.textContent = '';
      btn.disabled = true;
      try { await kirim(Number(input.value)); }
      catch (err) { this.galat.textContent = err.tampil || err.message; btn.disabled = false; }
    });
    return form;
  }

  async kirim(aksi, body, konfirmasi) {
    if (konfirmasi && !confirm(konfirmasi)) return;
    this.galat.textContent = '';
    try {
      const { data } = await Klien.panggil(this.peran, `/negosiasi/${this.n.id}/${aksi}`, { method: 'POST', body });
      this.render(data);
      this.onUbah();
    } catch (e) {
      this.galat.textContent = e.tampil || e.message;
    }
  }
}

class InboxNego {
  constructor(root, { peran }) {
    this.peran = peran;
    this.aktif = null;
    this.root = root;
    this.daftarEl = el('ul', { class: 'mk-inbox__daftar', 'aria-label': 'Negosiasi' });
    this.kosong = el('p', { class: 'mk-chat__info', hidden: true });
    this.panel = el('div', { class: 'mk-inbox__panel' });
    this.kembali = el('button', { type: 'button', class: 'btn-link mk-inbox__kembali', html: svgIkon('back', 16) + ' Semua negosiasi', onclick: () => this.root.classList.remove('mk-inbox--thread') });
    this.isiRuang = el('div');
    this.panel.append(this.kembali, this.isiRuang);
    this.ruang = new RuangNego(this.isiRuang, { peran, onUbah: () => this.muatDaftar() });

    root.classList.add('mk-inbox');
    root.replaceChildren(el('div', { class: 'mk-inbox__kiri' }, this.daftarEl, this.kosong), this.panel);
    this.pilihanAwal = Number(new URLSearchParams(location.search).get('n')) || null;
  }

  async mulai() {
    await this.muatDaftar();
    if (this.pilihanAwal) this.pilih(this.pilihanAwal);
    setInterval(() => { if (!document.hidden) this.muatDaftar(); }, 15000);
  }

  async muatDaftar() {
    try {
      const { data } = await Klien.panggil(this.peran, '/negosiasi');
      this.kosong.hidden = data.length > 0;
      this.kosong.textContent = this.peran === 'pembeli' ? 'Belum ada negosiasi. Buka barang berlabel "Bisa nego" lalu tekan "Ajukan Nego".' : 'Belum ada penawaran. Tawaran dari pembeli akan muncul di sini.';
      this.daftarEl.replaceChildren(...data.map((n) => this.baris(n)));
      if (typeof perbaruiLencanaNego === 'function') perbaruiLencanaNego();
    } catch (e) {
      this.kosong.hidden = false;
      this.kosong.textContent = e.tampil || e.message;
    }
  }

  baris(n) {
    const unread = n.belum_dibaca > 0 && n.id !== this.aktif;
    const foto = n.barang && n.barang.foto_url ? el('img', { src: n.barang.foto_url, alt: '', width: 44, height: 44 }) : el('span', { class: 'mk-chat__ph', html: svgIkon('bag', 20) });
    const harga = n.status === 'disepakati' ? `Sepakat ${hargaNego(n.harga_final)}` : `Terakhir ${hargaNego(n.harga_terakhir)} (awal ${hargaNego(n.harga_awal)})`;
    return el('li', {}, el('button', { type: 'button', class: 'mk-inbox__item' + (n.id === this.aktif ? ' aktif' : '') + (unread ? ' baru' : ''), onclick: () => this.pilih(n.id) },
      foto,
      el('span', { class: 'mk-inbox__teks' },
        el('strong', { text: n.lawan.name }),
        el('span', { class: 'mk-inbox__barang', text: n.barang ? n.barang.nama : 'Barang dihapus' }),
        el('span', { class: 'mk-inbox__cuplikan', text: harga }),
        el('span', { class: 'mk-nego-status mk-nego-status--' + n.status, text: n.label })),
      el('span', { class: 'mk-inbox__meta' }, el('time', { text: waktuSingkat(n.diperbarui) }),
        unread ? el('span', { class: 'mk-lencana mk-lencana--inline', text: n.belum_dibaca }) : '')));
  }

  async pilih(id) {
    this.aktif = id;
    this.root.classList.add('mk-inbox--thread');
    await this.ruang.buka(id);
    this.muatDaftar();
  }
}
