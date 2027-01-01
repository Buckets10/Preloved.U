<?php /** @var string $isi */ ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($judul ?? 'Program') ?> — Preloved.U</title>
  <meta name="description" content="<?= e($deskripsi ?? 'Halaman pengelolaan data program Preloved.U.') ?>">
  <meta name="robots" content="noindex,nofollow">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(aset_versi('style.css')) ?>">
  <link rel="stylesheet" href="<?= e(aset_versi('program.css')) ?>">
</head>
<body>
  <header>
    <a class="logo" href="<?= e(url('') . '/') ?>"><span class="logo-icon" aria-hidden="true">🛍️</span><span>Preloved.U</span></a>
    <nav aria-label="Navigasi utama">
      <ul>
        <li><a href="<?= e(url('') . '/') ?>">Beranda</a></li>
        <li><a href="<?= e(url('programs')) ?>">Program</a></li>
      </ul>
    </nav>
  </header>

  <main class="program-page">
    <?= $isi ?>
  </main>

  <footer><p>&copy; <?= date('Y') ?> Preloved.U</p></footer>
</body>
</html>
