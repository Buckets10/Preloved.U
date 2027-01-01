<?php
/**
 * View/pesanan-page.php : pesanan pembeli + beri rating penjual. Dirender pembeli.js lewat API.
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
    <h1 class="mk-judul-halaman">Pesanan saya</h1>
    <p class="mk-kosong mk-kosong--besar" id="perlu-login" hidden>
      <span>Masuk dulu untuk melihat pesananmu.</span>
      <button type="button" class="mk-btn" id="btn-masuk">Login sebagai pembeli</button>
    </p>
    <div id="pesanan-root" hidden></div>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>

  <dialog id="dialog-rating" aria-labelledby="judul-rating">
    <form id="form-rating" class="dialog-body">
      <h2 id="judul-rating">Beri rating penjual</h2>
      <p class="detail-meta" id="rating-info"></p>
      <fieldset class="mk-rating" id="rating-bintang">
        <legend>Seberapa puas kamu dengan penjual ini?</legend>
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <input type="radio" name="bintang" id="bintang-<?= $i ?>" value="<?= $i ?>" required>
          <label for="bintang-<?= $i ?>" title="<?= $i ?> bintang"><span class="sr-only"><?= $i ?> bintang</span><?= ikon('star', 32) ?></label>
        <?php endfor; ?>
      </fieldset>
      <label for="rating-komentar">Komentar (opsional)</label>
      <textarea id="rating-komentar" rows="3" maxlength="500" placeholder="Ceritakan pengalamanmu: kondisi barang, keramahan, ketepatan janji temu."></textarea>
      <p class="form-error" id="rating-error" role="alert"></p>
      <div class="dialog-actions">
        <button type="submit" class="btn btn-primary">Kirim rating</button>
        <button type="button" class="btn btn-ghost" data-close>Batal</button>
      </div>
    </form>
  </dialog>

  <?php include __DIR__ . '/dialogs.php'; ?>
  <?php $skripHalaman = ['pembeli.js']; include __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
