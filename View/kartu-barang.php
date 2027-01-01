<?php
/**
 * View/kartu-barang.php
 * Satu kartu barang gaya marketplace: foto persegi, nama 2 baris, harga, label kondisi/nego.
 *
 * @var Barang $item
 * @var bool   $sembunyi
 * @var int    $urutan   urutan kartu di daftar (4 kartu pertama dimuat langsung, sisanya lazy)
 */
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';

$ukuran    = $item->hasFoto() ? gambar_ukuran($item->getFoto()) : null;
$prioritas = isset($urutan) && $urutan <= 4 && empty($sembunyi);   // kandidat LCP: jangan di-lazy-load
$kondisi   = trim($item->getKondisi());
?>
<article class="mk-card<?= $item->isTerjual() ? ' mk-card--terjual' : '' ?>"
         id="barang-<?= $item->getId() ?>" data-id="<?= $item->getId() ?>" data-kategori="<?= e($item->getKategori()) ?>"<?= $sembunyi ? ' hidden' : '' ?>>

  <a class="mk-card__tautan" href="<?= e(urlProduk($item)) ?>">
    <div class="mk-card__foto">
      <?php if ($item->hasFoto()): ?>
        <img src="<?= e(aset_url($item->getFoto())) ?>" alt="<?= e($item->getAltFoto()) ?>"
             <?= $ukuran ? 'width="' . $ukuran[0] . '" height="' . $ukuran[1] . '"' : '' ?>
             decoding="async" <?= $prioritas ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
      <?php else: ?>
        <div class="img-placeholder" role="img" aria-label="<?= e($item->getLabelKategori()) ?>"><?= ikonKategori($item->getKategori(), 44) ?></div>
      <?php endif; ?>
      <?php if ($item->isTerjual()): ?><span class="mk-card__stempel">Terjual</span><?php endif; ?>
    </div>
    <h2 class="mk-card__nama"><?= e($item->getNama()) ?></h2>
    <p class="mk-harga-teks"><?= e(rupiah($item->getHarga())) ?></p>
    <p class="mk-card__label">
      <?php if ($kondisi !== '' && $kondisi !== '-'): ?><span class="mk-tag"><?= e($kondisi) ?></span><?php endif; ?>
      <?php if ($item->getStatus() === 'nego'): ?><span class="mk-tag mk-tag--nego">Bisa nego</span><?php endif; ?>
    </p>
    <p class="mk-card__meta"><?= e($item->getLabelKategori()) ?><?= !in_array($item->getMerk(), ['', '-', 'Tanpa merk'], true) ? ' · ' . e($item->getMerk()) : '' ?></p>
  </a>

  <button type="button" class="btn-wish" aria-label="Tambah ke favorit"><?= ikon('heart', 18) ?></button>
</article>
