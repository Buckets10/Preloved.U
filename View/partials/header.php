<?php
/**
 * View/partials/header.php : header toko (bar atas, logo, menu kategori, pencarian, keranjang, akun).
 * @var string $namaSitus
 * @var string $q
 * @var string $kategoriAktif
 */
$home = url('') . '/';
?>
<a class="mk-skip" href="#konten">Lewati ke konten utama</a>

<header class="mk-header">
  <div class="mk-topbar">
    <div class="mk-wrap mk-topbar__in">
      <p>Marketplace barang bekas khusus mahasiswa</p>
      <ul>
        <li><a href="<?= e(url('penjual')) ?>" id="nav-post">Jual Barang</a></li>
      </ul>
    </div>
  </div>

  <div class="mk-wrap mk-main">
    <a class="mk-logo" href="<?= e($home) ?>" id="nav-beranda" aria-label="<?= e($namaSitus) ?> - ke beranda">
      <span class="mk-logo__ikon" aria-hidden="true"><?= ikon('bag', 20) ?></span><span class="mk-logo__teks"><?= e($namaSitus) ?></span>
    </a>

    <div class="mk-kat">
      <button type="button" class="mk-kat__btn" id="nav-kategori" aria-expanded="false" aria-controls="menu-kategori">
        <?= ikon('menu', 18) ?><span>Kategori</span>
      </button>
      <div class="mk-kat__menu" id="menu-kategori" hidden>
        <p class="mk-kat__judul">Kategori pilihan</p>
        <?php foreach (Barang::KATEGORI as $kode => $info): ?>
          <?php if ($kode === 'favorit') { continue; } ?>
          <a href="<?= e(urlHalaman($kode)) ?>"><?= ikonKategori($kode, 18) ?> <?= e($kode === 'semua' ? 'Semua barang' : $info['label']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <form class="mk-search" method="get" action="<?= e($home) ?>" role="search">
      <label for="search" class="sr-only">Cari barang</label>
      <input type="search" id="search" name="q" value="<?= e($q) ?>" placeholder="Cari buku, kipas, meja belajar…"
             autocomplete="off" aria-autocomplete="list" aria-controls="search-saran" aria-expanded="false">
      <button type="submit" id="btn-cari" aria-label="Cari"><?= ikon('search', 20) ?></button>
      <div class="mk-saran" id="search-saran" role="listbox" hidden></div>
    </form>

    <div class="mk-aksi">
      <a class="mk-ikonbtn" href="<?= e(urlHalaman('favorit')) ?>" id="nav-wish" aria-label="Barang favorit">
        <?= ikon('heart', 22) ?><span class="mk-lencana" id="badge-wish" hidden>0</span>
      </a>
      <a class="mk-ikonbtn" href="<?= e(url('pesan')) ?>" id="nav-pesan" aria-label="Pesan" data-hanya-masuk hidden>
        <?= ikon('message', 22) ?><span class="mk-lencana" id="badge-pesan" hidden>0</span>
      </a>
      <a class="mk-ikonbtn" href="<?= e(url('negosiasi')) ?>" id="nav-nego" aria-label="Negosiasi harga" data-hanya-masuk hidden>
        <?= ikon('tag', 22) ?><span class="mk-lencana" id="badge-nego" hidden>0</span>
      </a>
      <a class="mk-ikonbtn" href="<?= e(url('pesanan')) ?>" id="nav-pesanan" aria-label="Pesanan saya" data-hanya-masuk hidden>
        <?= ikon('receipt', 22) ?>
      </a>
      <a class="mk-ikonbtn" href="<?= e(url('keranjang')) ?>" id="nav-cart" aria-label="Keranjang belanja">
        <?= ikon('cart', 22) ?><span class="mk-lencana" id="badge-cart" hidden>0</span>
      </a>
      <span class="mk-pemisah" aria-hidden="true"></span>
      <ul class="mk-akun" aria-label="Akun">
        <li id="li-daftar"><button type="button" id="nav-daftar" class="mk-btn mk-btn--garis">Daftar</button></li>
        <li><button type="button" id="nav-login" class="mk-btn">Login</button></li>
      </ul>
    </div>
  </div>

  <nav class="mk-subnav" aria-label="Kategori cepat">
    <div class="mk-wrap">
      <?php foreach (Barang::KATEGORI as $kode => $info): ?>
        <?php if ($kode === 'favorit') { continue; } ?>
        <a href="<?= e(urlHalaman($kode)) ?>"<?= $kode === $kategoriAktif ? ' aria-current="page"' : '' ?>><?= e($kode === 'semua' ? 'Semua' : $info['label']) ?></a>
      <?php endforeach; ?>
    </div>
  </nav>
</header>
