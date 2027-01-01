<?php
/**
 * View/penjual-page.php : portal penjual. Login/daftar PENJUAL terpisah dari login pembeli di toko.
 * Isinya (dasbor, barang, pesanan, pesan, pengeluaran) dirender penjual.js lewat API (JWT peran "penjual").
 * @var string $namaSitus  @var string $tahun  @var array $seo
 */
require_once __DIR__ . '/../functions.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?= seo_head($seo) ?>
  <meta name="theme-color" content="#071629">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(aset_versi('style.css')) ?>">
  <link rel="stylesheet" href="<?= e(aset_versi('tema.css')) ?>">
  <link rel="stylesheet" href="<?= e(aset_versi('market.css')) ?>">
  <link rel="stylesheet" href="<?= e(aset_versi('penjual.css')) ?>">
</head>
<body class="pj" data-home="<?= e(url('') . '/') ?>">
  <a class="mk-skip" href="#konten">Lewati ke konten utama</a>

  <header class="pj-atas">
    <div class="mk-wrap pj-atas__in">
      <a class="mk-logo" href="<?= e(url('penjual')) ?>"><span class="mk-logo__ikon" aria-hidden="true"><?= ikon('store', 20) ?></span><span class="mk-logo__teks">Portal Penjual</span></a>
      <div class="pj-atas__aksi">
        <a href="<?= e(url('') . '/') ?>">Lihat toko</a>
        <span id="pj-pengguna" hidden></span>
        <button type="button" class="mk-btn mk-btn--garis mk-btn--kecil" id="pj-keluar" hidden>Keluar</button>
      </div>
    </div>
    <nav class="pj-nav" id="pj-nav" aria-label="Menu penjual" hidden>
      <div class="mk-wrap">
        <a href="#ringkasan">Ringkasan</a>
        <a href="#barang">Barang</a>
        <a href="#pesanan">Pesanan <span class="mk-lencana mk-lencana--inline" id="pj-badge-pesanan" hidden>0</span></a>
        <a href="#negosiasi">Negosiasi <span class="mk-lencana mk-lencana--inline" id="pj-badge-nego" hidden>0</span></a>
        <a href="#pesan">Pesan <span class="mk-lencana mk-lencana--inline" id="pj-badge-pesan" hidden>0</span></a>
        <a href="#biaya">Pengeluaran</a>
      </div>
    </nav>
  </header>

  <main id="konten" class="mk-wrap pj-utama">

    <section id="pj-masuk" class="pj-masuk" aria-labelledby="pj-judul-masuk" hidden>
      <aside class="pj-masuk__sisi">
        <p class="mk-slide__kicker">Mulai berjualan</p>
        <h2>Ubah barang tak terpakai jadi uang saku.</h2>
        <ul>
          <li><?= ikon('store', 20) ?><div><strong>Tokomu, aturanmu</strong>Pasang barang dalam hitungan menit dan kelola semuanya dari satu tempat.</div></li>
          <li><?= ikon('receipt', 20) ?><div><strong>Lihat hasilnya dengan jelas</strong>Pendapatan, laba, dan pelangganmu tampil rapi setiap hari.</div></li>
          <li><?= ikon('message', 20) ?><div><strong>Dipercaya lewat bintang</strong>Layani pembeli dengan ramah, kumpulkan rating, dan tokomu makin dicari.</div></li>
        </ul>
      </aside>
      <div class="pj-masuk__isi">
      <h1 id="pj-judul-masuk">Masuk sebagai penjual</h1>
      <p class="detail-meta">Khusus penjual. Pembeli masuk lewat <a href="<?= e(url('') . '/') ?>">halaman toko</a>.</p>
      <div class="pj-tab" role="tablist" aria-label="Masuk atau daftar">
        <button type="button" role="tab" aria-selected="true" id="tab-masuk" aria-controls="form-pj-masuk">Masuk</button>
        <button type="button" role="tab" aria-selected="false" id="tab-daftar" aria-controls="form-pj-daftar">Daftar jadi penjual</button>
      </div>

      <form id="form-pj-masuk" role="tabpanel" aria-labelledby="tab-masuk" class="pj-form">
        <label for="pj-email">Email</label>
        <input type="email" id="pj-email" autocomplete="username" required>
        <label for="pj-password">Password</label>
        <input type="password" id="pj-password" autocomplete="current-password" required>
        <p class="form-error" id="pj-error-masuk" role="alert"></p>
        <button type="submit" class="mk-btn mk-btn--besar">Masuk</button>
      </form>

      <form id="form-pj-daftar" role="tabpanel" aria-labelledby="tab-daftar" class="pj-form" hidden>
        <label for="pj-nama">Nama toko / penjual</label>
        <input type="text" id="pj-nama" maxlength="100" autocomplete="name" required>
        <label for="pj-email-daftar">Email</label>
        <input type="email" id="pj-email-daftar" autocomplete="email" required>
        <label for="pj-password-daftar">Password (min. 6 karakter)</label>
        <input type="password" id="pj-password-daftar" minlength="6" autocomplete="new-password" required>
        <p class="form-error" id="pj-error-daftar" role="alert"></p>
        <button type="submit" class="mk-btn mk-btn--besar">Daftar dan masuk</button>
      </form>
      </div>
    </section>

    <div id="pj-app" hidden>
      <section id="pj-ringkasan" class="pj-bagian" aria-labelledby="h-ringkasan" hidden></section>

      <section id="pj-barang" class="pj-bagian" aria-labelledby="h-barang" hidden>
        <div class="pj-kepala">
          <h2 id="h-barang">Barang saya</h2>
          <button type="button" class="mk-btn mk-btn--kecil" id="pj-tambah">Tambah barang</button>
        </div>
        <div id="pj-barang-isi"></div>
      </section>

      <section id="pj-pesanan" class="pj-bagian" aria-labelledby="h-pesanan" hidden>
        <div class="pj-kepala"><h2 id="h-pesanan">Pesanan masuk</h2>
          <div class="pj-segmen" id="pj-saring-pesanan" role="group" aria-label="Saring status">
            <button type="button" data-status="" aria-pressed="true">Semua</button>
            <button type="button" data-status="menunggu" aria-pressed="false">Menunggu</button>
            <button type="button" data-status="dikonfirmasi" aria-pressed="false">Dikonfirmasi</button>
            <button type="button" data-status="selesai" aria-pressed="false">Selesai</button>
          </div>
        </div>
        <div id="pj-pesanan-isi"></div>
      </section>

      <section id="pj-negosiasi" class="pj-bagian" aria-labelledby="h-nego" hidden>
        <h2 id="h-nego" class="pj-kepala">Negosiasi harga</h2>
        <p class="detail-meta">Tawaran dari pembeli untuk barangmu yang berlabel "Bisa nego". Harga barang tidak berubah sampai kamu dan pembeli setuju pada angka yang sama.</p>
        <div id="pj-nego-inbox" class="mk-inbox-wadah"></div>
      </section>

      <section id="pj-pesan" class="pj-bagian" aria-labelledby="h-pesan" hidden>
        <h2 id="h-pesan" class="pj-kepala">Pesan dari pembeli</h2>
        <div id="pj-inbox" class="mk-inbox-wadah"></div>
      </section>

      <section id="pj-biaya" class="pj-bagian" aria-labelledby="h-biaya" hidden>
        <div class="pj-kepala"><h2 id="h-biaya">Pengeluaran</h2></div>
        <p class="detail-meta">Catat biaya agar laba bersih dan CAC di Ringkasan akurat. Biaya jenis <strong>promosi</strong> dipakai untuk menghitung CAC.</p>
        <form id="form-biaya" class="pj-biaya-form">
          <label>Jenis
            <select id="biaya-jenis" required>
              <option value="modal">Modal barang</option>
              <option value="promosi">Promosi</option>
              <option value="ongkir">Ongkir / transport</option>
              <option value="lainnya">Lainnya</option>
            </select>
          </label>
          <label>Jumlah (Rp)
            <input type="number" id="biaya-jumlah" min="1" step="1" inputmode="numeric" required>
          </label>
          <label>Tanggal
            <input type="date" id="biaya-tanggal" required>
          </label>
          <label class="pj-lebar">Catatan
            <input type="text" id="biaya-catatan" maxlength="200" placeholder="Contoh: cetak poster, beli stok buku">
          </label>
          <button type="submit" class="mk-btn">Catat</button>
        </form>
        <p class="form-error" id="biaya-error" role="alert"></p>
        <div id="pj-biaya-isi"></div>
      </section>
    </div>
  </main>

  <dialog id="dialog-barang" class="pj-dialog" aria-labelledby="judul-barang">
    <form id="form-barang" class="dialog-body" novalidate>
      <h2 id="judul-barang">Tambah barang</h2>
      <div class="pj-grid-form">
        <label class="pj-lebar">Nama barang<input type="text" id="b-nama" maxlength="100" required autocomplete="off"></label>
        <label>Merk<input type="text" id="b-merk" maxlength="100" placeholder="Tanpa merk" autocomplete="off"></label>
        <label>Ukuran<input type="text" id="b-ukuran" maxlength="100" placeholder="30 cm, A5, ..." autocomplete="off"></label>
        <label>Kondisi
          <select id="b-kondisi"><option>Seperti baru</option><option selected>Bagus</option><option>Layak pakai</option><option>Ada minus</option></select>
        </label>
        <label>Harga (Rp)<input type="number" id="b-harga" min="0" step="1" inputmode="numeric" required></label>
        <label>Kategori
          <select id="b-kategori"><option value="buku">Buku</option><option value="elektronik">Elektronik</option><option value="perabot">Perabot Kos</option></select>
        </label>
        <label>Status
          <select id="b-status"><option value="tersedia">Tersedia</option><option value="nego">Bisa nego</option><option value="terjual">Terjual</option></select>
        </label>
        <label>Stok (unit)<input type="number" id="b-stok" min="1" max="9999" step="1" value="1" inputmode="numeric"></label>
        <label>Nomor WhatsApp<input type="tel" id="b-wa" placeholder="628123456789" autocomplete="off" required></label>
        <label class="pj-lebar">Deskripsi<textarea id="b-deskripsi" rows="3" maxlength="1000" required></textarea></label>
        <div class="pj-lebar pj-foto">
          <label for="b-foto">Foto barang <span class="detail-meta">(JPG/PNG, opsional)</span></label>
          <input type="file" id="b-foto" accept="image/*">
          <div class="pj-foto__pratinjau" id="b-pratinjau" hidden><img alt="Pratinjau foto barang" width="72" height="72"><span class="detail-meta" id="b-foto-ket"></span></div>
        </div>
      </div>
      <p class="form-error" id="barang-error" role="alert"></p>
      <div class="dialog-actions">
        <button type="submit" class="btn btn-primary" id="b-simpan">Simpan</button>
        <button type="button" class="btn btn-ghost" data-close>Batal</button>
      </div>
    </form>
  </dialog>

  <div class="mk-toast" id="toast" role="status" aria-live="polite" hidden></div>

  <script src="<?= e(aset_versi('klien.js')) ?>"></script>
  <script src="<?= e(aset_versi('pesan.js')) ?>"></script>
  <script src="<?= e(aset_versi('nego.js')) ?>"></script>
  <script src="<?= e(aset_versi('penjual.js')) ?>"></script>
</body>
</html>
