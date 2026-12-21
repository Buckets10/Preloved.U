<?php
/**
 * View/barang-page.php
 * Tampilan utama. Semua variabel dikirim oleh BarangController.
 *
 * @var string   $namaSitus
 * @var string   $tahun
 * @var string   $q
 * @var string   $kategoriAktif
 * @var bool     $modeFavorit
 * @var Barang[] $barang
 * @var string   $galat
 * @var Barang[] $hasil
 * @var int      $jumlah
 * @var string   $h1
 * @var array    $seo        data <head> SEO (lihat BarangController::dataSeo)
 */
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?= seo_head($seo) ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(aset_versi('style.css')) ?>">
</head>
<body id="top" data-kategori="<?= e($kategoriAktif) ?>" data-q="<?= e($q) ?>" data-galat="<?= $galat !== '' ? '1' : '0' ?>" data-home="<?= e(url('') . '/') ?>">

  <header>
    <a class="logo" href="<?= e(url('') . '/') ?>">
      <span class="logo-icon" aria-hidden="true">🛍️</span>
      <span><?= e($namaSitus) ?></span>
    </a>
    <nav aria-label="Navigasi utama">
      <ul>
        <li><a href="<?= e(url('') . '/') ?>" id="nav-beranda">Beranda</a></li>
        <li><a href="#kategori" id="nav-kategori">Kategori</a></li>
        <li><a href="<?= e(url('programs')) ?>" id="nav-program">Program</a></li>
        <li><a href="#" id="nav-post">Post Barang</a></li>
        <li id="li-daftar"><a href="#" id="nav-daftar">Daftar</a></li>
        <li><a href="#" id="nav-login">Login</a></li>
      </ul>
    </nav>
  </header>

  <main>

    <form class="search-filter" method="get" action="<?= e(urlFilter($kategoriAktif, '')) ?>" role="search">
      <label for="search" class="sr-only">Cari barang</label>
      <input type="text" id="search" name="q" value="<?= e($q) ?>" placeholder="Cari barang, misal: buku, kipas, meja...">
      <button type="submit" id="btn-cari">Cari</button>
    </form>

    <section class="chips" id="kategori" aria-label="Filter kategori">
      <h2 class="sr-only">Kategori barang</h2>
      <?php foreach (Barang::KATEGORI as $kode => $info): ?>
        <a class="chip<?= $kode === $kategoriAktif ? ' active' : '' ?>"
           href="<?= e(urlFilter($kode, $q)) ?>"<?= $kode === $kategoriAktif ? ' aria-current="page"' : '' ?>>
          <?= $info['emoji'] !== '' ? $info['emoji'] . ' ' : '' ?><?= e($info['label']) ?>
        </a>
      <?php endforeach; ?>
    </section>

    <?php if ($galat !== ''): ?>
      <div class="error-message" role="alert">
        <p class="error-title">Gagal memuat data barang.</p>
        <p class="error-detail"><?= e($galat) ?></p>
      </div>
    <?php endif; ?>

    <section class="product-list" id="product-list">
      <h1><?= e($h1) ?></h1>
      <p id="hasil-info" class="detail-meta"><?= $modeFavorit ? '' : 'Menampilkan ' . $jumlah . ' barang' ?></p>

      <?php foreach ($hasil as $no => $item): ?>
        <?php $sembunyi = $modeFavorit; $urutan = $no + 1; include __DIR__ . '/kartu-barang.php'; ?>
      <?php endforeach; ?>
    </section>

    <p id="empty-message" class="empty-message"<?= ($jumlah > 0 || $galat !== '') ? ' hidden' : '' ?>><?= e(pesanKosong($kategoriAktif, $q)) ?></p>
  </main>

  <footer>
    <p>&copy; <?= $tahun ?> <?= e($namaSitus) ?></p>
  </footer>

  <?php include __DIR__ . '/dialogs.php'; ?>

  <?php
    // Path foto diubah jadi URL yang valid di semua halaman (termasuk /kategori/...), spasi di-encode.
    $dataJs = array_map(function (Barang $b): array {
        $a = $b->toArray();
        $a['foto'] = aset_url($a['foto']);
        return $a;
    }, $barang);
  ?>
  <script type="application/json" id="barang-data"><?= json_encode($dataJs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="<?= e(aset_versi('script.js')) ?>"></script>
</body>
</html>
