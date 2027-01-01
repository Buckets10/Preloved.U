<?php
/**
 * View/produk-page.php
 * Halaman detail barang gaya marketplace. Variabel dikirim BarangController::detail().
 *
 * @var array|null $penjual  ['id','nama','rating'=>['rata_rata','jumlah']] bila barang dimiliki penjual terdaftar
 * @var Barang   $item      barang yang dibuka   @var Barang[] $terkait   @var Barang[] $barang (semua)
 * @var string   $namaSitus   @var string $tahun   @var string $q   @var string $kategoriAktif   @var array $seo
 */
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';

$utama   = $item;
$terjual = $utama->isTerjual();
$stok    = $utama->getStok();
$ukuran  = $utama->hasFoto() ? gambar_ukuran($utama->getFoto()) : null;
$kondisi = trim($utama->getKondisi());
?>
<!DOCTYPE html>
<html lang="id">
<?php include __DIR__ . '/partials/head.php'; ?>
<body id="top" data-kategori="<?= e($kategoriAktif) ?>" data-q="" data-galat="0" data-home="<?= e(url('') . '/') ?>">

  <?php include __DIR__ . '/partials/header.php'; ?>

  <main id="konten" class="mk-wrap">

    <nav class="mk-remah" aria-label="Breadcrumb">
      <ol>
        <li><a href="<?= e(url('') . '/') ?>">Beranda</a></li>
        <li><a href="<?= e(urlHalaman($utama->getKategori())) ?>"><?= e($utama->getLabelKategori()) ?></a></li>
        <li><span aria-current="page"><?= e($utama->getNama()) ?></span></li>
      </ol>
    </nav>

    <article class="mk-produk" id="produk" data-id="<?= $utama->getId() ?>" data-stok="<?= $stok ?>"
             data-harga="<?= (int) round($utama->getHarga()) ?>" data-terjual="<?= $terjual ? '1' : '0' ?>"
             data-penjual-id="<?= (int) ($penjual['id'] ?? 0) ?>" data-penjual-nama="<?= e($penjual['nama'] ?? '') ?>" data-barang-nama="<?= e($utama->getNama()) ?>" data-barang-harga="<?= (int) round($utama->getHarga()) ?>">

      <div class="mk-produk__galeri">
        <div class="mk-produk__foto">
          <?php if ($utama->hasFoto()): ?>
            <img src="<?= e(aset_url($utama->getFoto())) ?>" alt="<?= e($utama->getAltFoto()) ?>"
                 <?= $ukuran ? 'width="' . $ukuran[0] . '" height="' . $ukuran[1] . '"' : '' ?> decoding="async" fetchpriority="high">
          <?php else: ?>
            <div class="img-placeholder" role="img" aria-label="<?= e($utama->getLabelKategori()) ?>"><?= ikonKategori($utama->getKategori(), 96) ?></div>
          <?php endif; ?>
          <?php if ($terjual): ?><span class="mk-card__stempel">Terjual</span><?php endif; ?>
        </div>
      </div>

      <div class="mk-produk__info">
        <h1><?= e($utama->getNama()) ?></h1>
        <p class="mk-produk__harga"><?= e(rupiah($utama->getHarga())) ?></p>
        <p class="mk-produk__label">
          <span class="status status--<?= e($utama->getStatus()) ?>"><?= e($utama->getLabelStatus()) ?></span>
          <?php if ($kondisi !== '' && $kondisi !== '-'): ?><span class="mk-tag">Kondisi: <?= e($kondisi) ?></span><?php endif; ?>
        </p>

        <nav class="mk-tab" aria-label="Bagian halaman"><a href="#detail">Detail</a><a href="#penjual">Info penjual</a></nav>

        <section id="detail" class="mk-seksi" aria-labelledby="h-detail">
          <h2 id="h-detail">Detail barang</h2>
          <dl class="mk-spek">
            <div><dt>Kondisi</dt><dd><?= e($kondisi !== '' ? $kondisi : '-') ?></dd></div>
            <div><dt>Merk</dt><dd><?= e($utama->getMerk()) ?></dd></div>
            <div><dt>Ukuran</dt><dd><?= e($utama->getUkuran()) ?></dd></div>
            <div><dt>Kategori</dt><dd><a href="<?= e(urlHalaman($utama->getKategori())) ?>"><?= e($utama->getLabelKategori()) ?></a></dd></div>
            <div><dt>Stok</dt><dd><?= $terjual ? 'Habis' : 'Sisa ' . $stok ?></dd></div>
          </dl>
          <h3>Deskripsi</h3>
          <p class="mk-deskripsi"><?= nl2br(e($utama->getDeskripsi())) ?></p>
        </section>

        <section id="penjual" class="mk-seksi" aria-labelledby="h-penjual">
          <h2 id="h-penjual">Info penjual</h2>
          <div class="mk-penjual">
            <span class="mk-penjual__avatar" aria-hidden="true"><?= ikon('user', 26) ?></span>
            <div>
              <strong><?= e($penjual['nama'] ?? 'Penjual Preloved.U') ?></strong>
              <?php if ($penjual): ?>
                <span class="mk-bintang" role="img" aria-label="<?= $penjual['rating']['rata_rata'] === null ? 'Belum ada ulasan' : 'Rating ' . e(str_replace('.', ',', (string) $penjual['rating']['rata_rata'])) . ' dari 5, ' . (int) $penjual['rating']['jumlah'] . ' ulasan' ?>">
                  <?php for ($i = 1; $i <= 5; $i++): ?><span class="mk-bintang__b<?= $penjual['rating']['rata_rata'] !== null && $i <= round($penjual['rating']['rata_rata']) ? ' isi' : '' ?>"><?= ikon('star', 16) ?></span><?php endfor; ?>
                  <span class="mk-bintang__teks"><?= $penjual['rating']['rata_rata'] === null ? 'Belum ada ulasan' : e(str_replace('.', ',', (string) $penjual['rating']['rata_rata'])) . ' (' . (int) $penjual['rating']['jumlah'] . ')' ?></span>
                </span>
              <?php endif; ?>
              <span class="detail-meta">WhatsApp <?= e(maskaWa($utama->getWa())) ?></span>
            </div>
            <a class="mk-btn mk-btn--garis" href="<?= e($utama->getLinkWa()) ?>" target="_blank" rel="noopener"><?= ikon('chat', 18) ?> WhatsApp</a>
          </div>
        </section>
      </div>

      <aside class="mk-beli" aria-labelledby="h-beli">
        <h2 id="h-beli">Atur jumlah</h2>
        <div class="mk-beli__baris">
          <div class="mk-stepper" role="group" aria-label="Jumlah">
            <button type="button" id="qty-kurang" aria-label="Kurangi jumlah"<?= $terjual ? ' disabled' : '' ?>>−</button>
            <input type="number" id="qty" value="1" min="1" max="<?= $stok ?>" inputmode="numeric" aria-label="Jumlah barang"<?= $terjual ? ' disabled' : '' ?>>
            <button type="button" id="qty-tambah" aria-label="Tambah jumlah"<?= $terjual ? ' disabled' : '' ?>>+</button>
          </div>
          <span class="mk-beli__stok"><?= $terjual ? 'Stok habis' : 'Stok: sisa <strong>' . $stok . '</strong>' ?></span>
        </div>
        <p class="mk-beli__sub"><span>Subtotal</span><strong id="subtotal"><?= e(rupiah($utama->getHarga())) ?></strong></p>

        <button type="button" class="mk-btn mk-btn--besar" id="btn-keranjang"<?= $terjual ? ' disabled' : '' ?>>+ Keranjang</button>
        <button type="button" class="mk-btn mk-btn--besar mk-btn--garis" id="btn-beli"<?= $terjual ? ' disabled' : '' ?>>Beli Langsung</button>
        <div class="mk-nego-sepakat" id="nego-sepakat" hidden></div>
        <?php if ($penjual && $utama->getStatus() === 'nego' && !$terjual): ?>
          <button type="button" class="mk-btn mk-btn--besar" id="btn-nego"><?= ikon('tag', 18) ?> <span id="nego-label">Ajukan Nego</span></button>
        <?php endif; ?>
        <?php if ($penjual): ?>
          <button type="button" class="mk-btn mk-btn--besar mk-btn--garis" id="btn-pesan"><?= ikon('message', 18) ?> Kirim Pesan</button>
        <?php endif; ?>
        <a class="mk-btn mk-btn--besar mk-btn--wa" href="<?= e($utama->getLinkWa()) ?>" target="_blank" rel="noopener"><?= ikon('chat', 18) ?> WhatsApp Penjual</a>

        <div class="mk-beli__sekunder">
          <button type="button" class="btn-wish btn-wish--teks" id="btn-wish" data-id="<?= $utama->getId() ?>"><span class="btn-wish__ikon"><?= ikon('heart', 20) ?></span> <span id="wish-teks">Wishlist</span></button>
          <button type="button" id="btn-bagikan"><?= ikon('share', 18) ?> Bagikan</button>
        </div>
      </aside>
    </article>

    <?php if ($terkait): ?>
      <section class="mk-blok" aria-labelledby="h-terkait">
        <h2 id="h-terkait" class="mk-blok__judul">Barang lainnya untukmu</h2>
        <div class="mk-grid mk-grid--empat" id="product-list">
          <?php foreach ($terkait as $no => $item): ?>
            <?php $sembunyi = false; $urutan = 99; include __DIR__ . '/kartu-barang.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php else: ?>
      <div id="product-list" hidden></div>
    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
  <?php include __DIR__ . '/dialogs.php'; ?>
  <?php if ($penjual && $utama->getStatus() === 'nego' && !$terjual): ?>
    <dialog id="dialog-nego" class="mk-dialog-chat" aria-labelledby="judul-nego">
      <div class="mk-dialog-chat__atas">
        <h2 id="judul-nego">Negosiasi harga</h2>
        <button type="button" class="btn btn-ghost" data-close>Tutup</button>
      </div>
      <div id="nego-root"></div>
    </dialog>
  <?php endif; ?>
  <?php if ($penjual): ?>
    <dialog id="dialog-pesan" class="mk-dialog-chat" aria-labelledby="judul-pesan">
      <div class="mk-dialog-chat__atas">
        <h2 id="judul-pesan">Pesan ke <?= e($penjual['nama']) ?></h2>
        <button type="button" class="btn btn-ghost" data-close>Tutup</button>
      </div>
      <div id="chat-root" class="mk-chat"></div>
    </dialog>
  <?php endif; ?>
  <?php $skripHalaman = ['pesan.js', 'nego.js', 'produk.js']; include __DIR__ . '/partials/scripts.php'; ?>
</body>
</html>
