/**
 * pesan.js : komponen direct message, dipakai pembeli (dialog di halaman barang, halaman /pesan) dan penjual (portal).
 *   new Thread(root, { peran, onUbah })  satu percakapan: buka(id) atau baru(barang, namaPenjual)
 *   new Inbox(root, { peran })           daftar percakapan + Thread di sebelahnya
 * Pesan baru diambil dengan polling 4 dtk (thread) dan 15 dtk (daftar), hanya saat tab terlihat.
 */
const PESAN_CEPAT = ['Apakah masih tersedia?', 'Boleh nego harganya?', 'Bisa COD di kampus?'];

class Thread {
  constructor(root, { peran, onUbah }) {
    this.root = root;
    this.peran = peran;
    this.onUbah = onUbah || (() => {});
    this.id = null;
    this.barang = null;
    this.terakhir = 0;
    this.hari = '';
    this.timer = null;

    this.kepala = el('div', { class: 'mk-chat__kepala' });
    this.isi = el('div', { class: 'mk-chat__isi', role: 'log', 'aria-live': 'polite', 'aria-label': 'Isi percakapan', tabindex: '0' });
    this.cepat = el('div', { class: 'mk-chat__cepat' });
    this.galat = el('p', { class: 'form-error', role: 'alert' });
    this.input = el('textarea', { rows: 1, maxlength: 1000, placeholder: 'Tulis pesan…', 'aria-label': 'Tulis pesan' });
    this.kirim = el('button', { type: 'submit', class: 'mk-btn mk-chat__kirim', 'aria-label': 'Kirim', html: svgIkon('send', 18), disabled: true });
    this.form = el('form', { class: 'mk-chat__tulis' }, this.input, this.kirim);

    root.replaceChildren(this.kepala, this.isi, this.cepat, this.galat, this.form);

    this.input.addEventListener('input', () => { this.kirim.disabled = this.input.value.trim() === ''; });
    this.input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); if (!this.kirim.disabled) this.form.requestSubmit(); }
    });
    this.form.addEventListener('submit', (e) => { e.preventDefault(); this.kirimPesan(); });
  }

  /** Buka percakapan yang sudah ada. */
  async buka(id) {
    this.reset();
    this.id = id;
    this.isi.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat percakapan…' }));
    try {
      const { data } = await Klien.panggil(this.peran, '/percakapan/' + id);
      this.isi.replaceChildren();
      this.pasangKepala(data.barang, data.lawan.name);
      this.tambah(data.pesan);
      this.mulaiPolling();
      this.onUbah();
    } catch (e) {
      this.isi.replaceChildren(el('p', { class: 'mk-chat__info', text: e.tampil || e.message }),
        el('button', { type: 'button', class: 'btn-link', text: 'Coba lagi', onclick: () => this.buka(id) }));
    }
  }

  /** Percakapan baru untuk satu barang (pembeli). Percakapan lama untuk barang yang sama dibuka otomatis. */
  async baru(barang, namaPenjual) {
    this.reset();
    this.barang = barang;
    this.pasangKepala(barang, namaPenjual);
    this.isi.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Memuat…' }));
    try {
      const { data } = await Klien.panggil(this.peran, '/percakapan?barang_id=' + barang.id);
      if (data.length) return this.buka(data[0].id);
    } catch (e) { /* percakapan baru tetap bisa dimulai */ }
    this.isi.replaceChildren(el('p', { class: 'mk-chat__info', text: 'Belum ada pesan. Tanyakan kondisi, harga, atau janji temu langsung ke penjual.' }));
    this.tampilkanCepat();
  }

  reset() {
    this.tutup();
    this.id = null; this.terakhir = 0; this.hari = '';
    this.galat.textContent = '';
    this.input.value = '';
    this.kirim.disabled = true;
    this.cepat.replaceChildren();
  }

  tutup() { clearInterval(this.timer); this.timer = null; }

  pasangKepala(barang, namaLawan) {
    this.barang = barang;
    const info = [el('strong', { text: namaLawan })];
    if (barang) {
      const foto = barang.foto_url ? el('img', { src: barang.foto_url, alt: '', width: 44, height: 44 }) : el('span', { class: 'mk-chat__ph', html: svgIkon('bag', 20) });
      this.kepala.replaceChildren(foto, el('div', {}, ...info,
        el('a', { href: `${BASE_BERANDA}barang/${barang.id}`, text: `${barang.nama} · ${formatRupiah(barang.harga)}` })));
    } else {
      this.kepala.replaceChildren(el('div', {}, ...info, el('span', { class: 'detail-meta', text: 'Barang ini sudah dihapus penjual' })));
    }
    this.kepala.hidden = false;
  }

  tampilkanCepat() {
    if (this.peran !== 'pembeli') return;
    this.cepat.replaceChildren(...PESAN_CEPAT.map((t) => el('button', { type: 'button', class: 'mk-chip-cepat', text: t,
      onclick: () => { this.input.value = t; this.kirim.disabled = false; this.input.focus(); } })));
  }

  tambah(daftar) {
    if (!daftar.length) return;
    const saya = Klien.sesi(this.peran)?.id;
    const dekat = this.isi.scrollHeight - this.isi.scrollTop - this.isi.clientHeight < 80;
    this.isi.querySelectorAll('.mk-chat__info').forEach((n) => n.remove());
    this.cepat.replaceChildren();

    daftar.forEach((p) => {
      const hari = labelHari(p.created_at);
      if (hari !== this.hari) { this.hari = hari; this.isi.append(el('p', { class: 'mk-chat__hari', text: hari })); }
      const milikku = p.pengirim_id === saya;
      this.isi.append(el('div', { class: 'mk-gelembung ' + (milikku ? 'saya' : 'lawan'), 'data-id': p.id },
        el('p', { text: p.isi }),
        el('time', { datetime: p.created_at, text: formatJam(p.created_at) })));
      this.terakhir = Math.max(this.terakhir, p.id);
    });

    // tanda "Dibaca" hanya di pesan terakhir milikku
    this.isi.querySelectorAll('.mk-chat__dibaca').forEach((n) => n.remove());
    const mine = [...daftar].reverse().find((p) => p.pengirim_id === saya);
    if (mine && mine.dibaca) this.isi.querySelector(`[data-id="${mine.id}"]`)?.append(el('span', { class: 'mk-chat__dibaca', text: 'Dibaca' }));

    if (dekat || daftar.some((p) => p.pengirim_id === saya)) this.isi.scrollTop = this.isi.scrollHeight;
  }

  mulaiPolling() {
    this.tutup();
    this.timer = setInterval(async () => {
      if (document.hidden || !this.id) return;
      try {
        const { data } = await Klien.panggil(this.peran, `/percakapan/${this.id}?setelah=${this.terakhir}`);
        if (data.pesan.length) { this.tambah(data.pesan); this.onUbah(); }
      } catch (e) { /* percobaan berikutnya */ }
    }, 4000);
  }

  async kirimPesan() {
    const isi = this.input.value.trim();
    if (!isi) return;
    this.kirim.disabled = true;
    this.galat.textContent = '';
    try {
      let pesan;
      if (this.id) {
        pesan = (await Klien.panggil(this.peran, `/percakapan/${this.id}/pesan`, { method: 'POST', body: { pesan: isi } })).data;
      } else {
        const { data } = await Klien.panggil(this.peran, '/percakapan', { method: 'POST', body: { barang_id: this.barang.id, pesan: isi } });
        this.id = data.percakapan_id;
        pesan = data.pesan;
        this.mulaiPolling();
      }
      this.input.value = '';
      this.tambah([pesan]);
      this.onUbah();
    } catch (e) {
      this.galat.textContent = e.tampil || e.message;
      this.kirim.disabled = false;
    }
  }
}

class Inbox {
  constructor(root, { peran }) {
    this.root = root;
    this.peran = peran;
    this.aktif = null;
    this.daftarEl = el('ul', { class: 'mk-inbox__daftar', 'aria-label': 'Percakapan' });
    this.kosong = el('p', { class: 'mk-chat__info', hidden: true });
    this.panel = el('div', { class: 'mk-inbox__panel' });
    this.thread = new Thread(this.panel, { peran, onUbah: () => this.muatDaftar() });
    this.kembali = el('button', { type: 'button', class: 'btn-link mk-inbox__kembali', html: svgIkon('back', 16) + ' Semua percakapan', onclick: () => this.root.classList.remove('mk-inbox--thread') });
    this.panel.prepend(this.kembali);
    this.panel.querySelector('.mk-chat__kepala').hidden = true;

    root.classList.add('mk-inbox');
    root.replaceChildren(el('div', { class: 'mk-inbox__kiri' }, this.daftarEl, this.kosong), this.panel);
    this.pilihanAwal = Number(new URLSearchParams(location.search).get('c')) || null;
  }

  async mulai() {
    await this.muatDaftar();
    if (this.pilihanAwal) this.pilih(this.pilihanAwal);
    setInterval(() => { if (!document.hidden) this.muatDaftar(); }, 15000);
  }

  async muatDaftar() {
    try {
      const { data } = await Klien.panggil(this.peran, '/percakapan');
      this.kosong.hidden = data.length > 0;
      this.kosong.textContent = 'Belum ada percakapan.' + (this.peran === 'pembeli' ? ' Buka sebuah barang lalu tekan "Kirim Pesan".' : ' Pesan dari pembeli akan muncul di sini.');
      this.daftarEl.replaceChildren(...data.map((c) => this.baris(c)));
      if (this.peran === 'pembeli' && typeof perbaruiLencanaPesan === 'function') perbaruiLencanaPesan();
    } catch (e) {
      this.kosong.hidden = false;
      this.kosong.textContent = e.tampil || e.message;
    }
  }

  baris(c) {
    const unread = c.belum_dibaca > 0 && c.id !== this.aktif;
    const foto = c.barang && c.barang.foto_url ? el('img', { src: c.barang.foto_url, alt: '', width: 44, height: 44 }) : el('span', { class: 'mk-chat__ph', html: svgIkon('bag', 20) });
    const tombol = el('button', { type: 'button', class: 'mk-inbox__item' + (c.id === this.aktif ? ' aktif' : '') + (unread ? ' baru' : ''), onclick: () => this.pilih(c.id) },
      foto,
      el('span', { class: 'mk-inbox__teks' },
        el('strong', { text: c.lawan.name }),
        el('span', { class: 'mk-inbox__barang', text: c.barang ? c.barang.nama : 'Barang dihapus' }),
        el('span', { class: 'mk-inbox__cuplikan', text: c.pesan_terakhir ? (c.pesan_terakhir.pengirim_id === Klien.sesi(this.peran)?.id ? 'Kamu: ' : '') + c.pesan_terakhir.isi : '' })),
      el('span', { class: 'mk-inbox__meta' },
        el('time', { text: c.pesan_terakhir ? waktuSingkat(c.pesan_terakhir.created_at) : '' }),
        unread ? el('span', { class: 'mk-lencana mk-lencana--inline', text: c.belum_dibaca }) : ''));
    return el('li', {}, tombol);
  }

  async pilih(id) {
    this.aktif = id;
    this.root.classList.add('mk-inbox--thread');
    this.panel.querySelector('.mk-chat__kepala').hidden = false;
    await this.thread.buka(id);
    this.daftarEl.querySelectorAll('.mk-inbox__item').forEach((b) => b.classList.remove('aktif'));
    this.muatDaftar();
  }
}
