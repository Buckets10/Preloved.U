<?php
/**
 * View/keranjang-page.php
 * Keranjang belanja. Isi keranjang disimpan di browser (localStorage), dirender oleh keranjang.js.
 * Variabel dikirim BarangController::keranjang().
 *
 * @var string $namaSitus  @var string $tahun  @var string $q  @var string $kategoriAktif  @var Barang[] $barang  @var array $seo
 */
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';
?>
<!DOCTYPE html>
<html lang="id">
<?php include __DIR__ . '/partials/head.php'; ?>
<body id="top" data-kategori="semua" data-q="" data-galat="0" data-home="<?= e(url('') . '/') ?>">

  <?php include __DIR__ . '/partials/header.php'; ?>

  <main id="konten" class="mk-wrap">
    <nav class="mk-remah" aria-label="Breadcrumb">
      <ol>
        <li><a href="<?= e(url('') . '/') ?>">Beranda</a></li>
        <li><span aria-current="page">Keranjang</span></li>
      </ol>
    </nav>

    <h1 class="mk-judul-halaman">Keranjang</h1>
    <noscript><p class="error-message">Keranjang membutuhkan JavaScript aktif di browser Anda.</p></noscript>

    <div class="mk-keranjang">
      <section aria-label="Isi keranjang">
        <div class="mk-kosong mk-kosong--besar" id="cart-kosong" hidden>
          <span aria-hidden="true">🛒</span>
          <h2>Keranjangmu masih kosong</h2>
          <p>Yuk cari barang bekas yang kamu butuhkan.</p>
          <a class="mk-btn" href="<?= e(url('') . '/') ?>">Mulai belanja</a>
        </div>

        <div id="cart-isi" hidden>
          <div class="mk-keranjang__atas">
            <label class="mk-cek"><input type="checkbox" id="pilih-semua"> Pilih semua <span class="detail-meta">(<span id="jml-item">0</span> barang)</span></label>
            <button type="button" class="btn-link" id="hapus-terpilih">Hapus</button>
          </div>
          <div id="cart-grup"></div>
        </div>
      </section>

      <aside class="mk-ringkasan" id="cart-ringkasan" aria-labelledby="h-ringkasan" hidden>
        <h2 id="h-ringkasan">Ringkasan belanja</h2>
        <dl>
          <div><dt>Total harga (<span id="ring-jumlah">0</span> barang)</dt><dd id="ring-total">Rp0</dd></div>
          <div><dt>Penjual</dt><dd id="ring-penjual">0</dd></div>
        </dl>
        <button type="button" class="mk-btn mk-btn--besar" id="btn-checkout" disabled>Buat Pesanan</button>
        <p class="detail-meta">Pesanan dikirim ke penjual untuk dikonfirmasi. Pembayaran dan pengambilan barang disepakati langsung dengan penjual (COD).</p>
      </aside>
    </div>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>

  <dialog id="dialog-checkout" aria-labelledby="judul-checkout">
    <div class="dialog-body">
      <h2 id="judul-checkout">Pesanan terkirim</h2>
      <p class="detail-meta">Pesanan dibagi per penjual. Kamu bisa memantau statusnya dan memberi rating setelah selesai.</p>
      <div id="checkout-daftar"></div>
      <div class="dialog-actions">
        <a class="btn btn-primary" href="<?= e(url('pesanan')) ?>">Lihat pesanan saya</a>
        <button type="button" class="btn btn-ghost" data-close>Tutup</button>
      </div>
    </div>
  </dialog>

  <?php include __DIR__ . '/dialogs.php'; ?>
  <?php $skripHalaman = ['keranjang.js']; include __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
