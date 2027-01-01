<?php
/**
 * View/partials/scripts.php : data barang untuk JavaScript + skrip bersama + skrip halaman.
 * @var Barang[] $barang
 * @var string[] $skripHalaman  mis. ['produk.js']
 */
?>
<script type="application/json" id="barang-data"><?= dataBarangJs($barang) ?></script>
<script src="<?= e(aset_versi('klien.js')) ?>"></script>
<script src="<?= e(aset_versi('script.js')) ?>"></script>
<?php foreach (($skripHalaman ?? []) as $berkas): ?>
<script src="<?= e(aset_versi($berkas)) ?>"></script>
<?php endforeach; ?>
