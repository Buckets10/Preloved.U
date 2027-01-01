<?php
/**
 * View/pesan-page.php : kotak pesan (direct message) pembeli. Isinya dirender pembeli.js lewat API.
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
    <h1 class="mk-judul-halaman">Pesan</h1>
    <p class="mk-kosong mk-kosong--besar" id="perlu-login" hidden>
      <span>Masuk dulu untuk melihat pesanmu.</span>
      <button type="button" class="mk-btn" id="btn-masuk">Login sebagai pembeli</button>
    </p>
    <div id="inbox-root" class="mk-inbox-wadah" hidden></div>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
  <?php include __DIR__ . '/dialogs.php'; ?>
  <?php $skripHalaman = ['pesan.js', 'pembeli.js']; include __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
