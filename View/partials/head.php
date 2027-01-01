<?php
/**
 * View/partials/head.php : <head> bersama untuk semua halaman toko (SEO, font, CSS).
 * @var array $seo
 */
?>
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
</head>
