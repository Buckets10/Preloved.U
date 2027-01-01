<?php
/**
 * View/partials/footer.php : footer toko + wadah notifikasi (toast).
 * @var string $namaSitus
 * @var string $tahun
 */
?>
<footer class="mk-footer">
  <div class="mk-wrap mk-footer__grid">
    <section>
      <p class="mk-footer__merek"><span class="mk-logo__ikon" aria-hidden="true"><?= ikon('bag', 18) ?></span><?= e($namaSitus) ?></p>
      <p>Tempat mahasiswa menjual dan membeli barang bekas layak pakai: buku kuliah, elektronik, dan perabot kos dengan harga bersahabat.</p>
    </section>
    <nav aria-label="Kategori">
      <h2>Kategori</h2>
      <ul>
        <?php foreach (Barang::KATEGORI as $kode => $info): ?>
          <?php if ($kode === 'favorit') { continue; } ?>
          <li><a href="<?= e(urlHalaman($kode)) ?>"><?= e($kode === 'semua' ? 'Semua barang' : $info['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <section>
      <h2>Cara belanja</h2>
      <ol>
        <li>Cari barang dan cek kondisinya.</li>
        <li>Masukkan ke keranjang.</li>
        <li>Tanya penjual lewat Pesan, lalu buat pesanan.</li>
        <li>Temu langsung (COD), lalu beri rating.</li>
      </ol>
    </section>
    <nav aria-label="Tautan">
      <h2>Tautan</h2>
      <ul>
        <li><a href="<?= e(url('keranjang')) ?>">Keranjang</a></li>
        <li><a href="<?= e(url('penjual')) ?>">Jual di Preloved.U</a></li>
        <li><a href="<?= e(urlHalaman('favorit')) ?>">Favorit saya</a></li>
        <li><a href="<?= e(url('sitemap.xml')) ?>">Peta situs</a></li>
      </ul>
    </nav>
  </div>
  <p class="mk-footer__hak">&copy; <?= e((string) $tahun) ?> <?= e($namaSitus) ?></p>
</footer>

<div class="mk-toast" id="toast" role="status" aria-live="polite" hidden></div>
