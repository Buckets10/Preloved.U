<?php
/**
 * View/barang-page.php
<<<<<<< HEAD
 * Halaman daftar barang (beranda, kategori, pencarian, favorit). Semua variabel dikirim BarangController::index().
 *
 * @var string   $namaSitus   @var string $tahun     @var string $q        @var array $f (filter aktif)
 * @var string   $kategoriAktif   @var bool $modeFavorit   @var Barang[] $barang (semua)   @var Barang[] $hasil (halaman ini)
 * @var string   $galat       @var int $jumlah (total cocok)   @var int $hal   @var int $jumlahHal
 * @var bool     $adaFilter   @var bool $beranda   @var string[] $kondisiList
 * @var array    $jumlahKategori   @var array $hargaMin   @var array $chipFilter   @var string $h1   @var array $seo
 */
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../Model/Barang.php';

$aksiFilter = urlHalaman($kategoriAktif);   // form filter dikirim ke URL kategori aktif (tanpa query)

/** Input tersembunyi untuk meneruskan filter yang sedang aktif saat urutan diganti. */
$teruskan = function (array $kecuali = []) use ($f): string {
    $h = '';
    foreach (['q', 'min', 'max'] as $k) {
        if (!in_array($k, $kecuali, true) && $f[$k] !== null && $f[$k] !== '') {
            $h .= '<input type="hidden" name="' . $k . '" value="' . e((string) $f[$k]) . '">';
        }
    }
    foreach ($f['kondisi'] as $k) { $h .= '<input type="hidden" name="kondisi[]" value="' . e($k) . '">'; }
    foreach (['ada', 'nego'] as $k) { if ($f[$k]) { $h .= '<input type="hidden" name="' . $k . '" value="1">'; } }
    return $h;
};

// Spanduk beranda: isinya barang asli (terbaru per kategori) dan harga termurah dari data, bukan angka karangan.
$slides = [];
if ($beranda) {
    $tersedia = array_values(array_filter($barang, fn (Barang $b): bool => !$b->isTerjual()));
    $dari     = fn (?float $h): string => $h !== null ? ' Mulai dari ' . rupiah($h) . '.' : '';
    $baru     = array_slice(Barang::urutkan($tersedia, 'terbaru'), 0, 3);

    $jumlahPenjual = count(array_unique(array_filter(array_map(fn (Barang $b): int => $b->getPenjualId(), $tersedia))));
    if ($baru) {
        $slides[] = ['stat' => [[(string) count($tersedia), 'barang tersedia'], [(string) max(1, $jumlahPenjual), 'penjual aktif'], [rupiah((float) ($hargaMin['semua'] ?? 0)), 'harga mulai']], 'utama' => true, 'kicker' => 'Terbaru', 'judul' => 'Barang bekas mahasiswa, harga ramah kantong',
                     'teks' => count($tersedia) . ' barang siap dibeli.' . $dari($hargaMin['semua'] ?? null),
                     'cta' => 'Lihat semua barang', 'url' => '#barang', 'items' => $baru];
    }
    $teksKategori = [
        'buku'       => ['Buku kuliah bekas', 'Hemat biaya semester tanpa mengurangi bahan belajar.'],
        'elektronik' => ['Elektronik bekas', 'Perlengkapan belajar dan kamar kos dengan harga bersahabat.'],
        'perabot'    => ['Perabot kos bekas', 'Lengkapi kamar kos tanpa menguras uang saku.'],
    ];
    foreach ($teksKategori as $kode => [$judul, $teks]) {
        $isi = array_slice(array_values(array_filter($tersedia, fn (Barang $b): bool => $b->getKategori() === $kode)), 0, 3);
        if ($isi) {
            $slides[] = ['stat' => [[(string) ($jumlahKategori[$kode] ?? count($isi)), 'barang di kategori'], [rupiah((float) ($hargaMin[$kode] ?? 0)), 'harga mulai']], 'kicker' => Barang::KATEGORI[$kode]['label'], 'judul' => $judul, 'teks' => $teks . $dari($hargaMin[$kode] ?? null),
                         'cta' => 'Lihat ' . strtolower(Barang::KATEGORI[$kode]['label']), 'url' => urlHalaman($kode), 'items' => $isi];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<?php include __DIR__ . '/partials/head.php'; ?>
<body id="top" data-kategori="<?= e($kategoriAktif) ?>" data-q="<?= e($q) ?>" data-galat="<?= $galat !== '' ? '1' : '0' ?>" data-home="<?= e(url('') . '/') ?>">

  <?php include __DIR__ . '/partials/header.php'; ?>

  <main id="konten" class="mk-wrap">

    <?php if ($beranda): ?>
      <?php if ($slides): ?>
      <section class="mk-hero" aria-roledescription="carousel" aria-label="Sorotan barang" id="hero">
        <?php foreach ($slides as $i => $sl): ?>
          <div class="mk-slide" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> dari <?= count($slides) ?>"<?= $i > 0 ? ' hidden' : '' ?>>
            <div class="mk-slide__teks">
              <p class="mk-slide__kicker"><?= e($sl['kicker']) ?></p>
              <h2><?= e($sl['judul']) ?></h2>
              <p><?= e($sl['teks']) ?></p>
              <div class="mk-slide__aksi">
                <a class="mk-btn" href="<?= e($sl['url']) ?>"><?= e($sl['cta']) ?></a>
                <?php if (!empty($sl['utama'])): ?><a class="mk-slide__tautan" href="<?= e(url('penjual')) ?>">Jual barangmu</a><?php endif; ?>
              </div>
              <?php if (!empty($sl['stat'])): ?>
                <dl class="mk-statistik">
                  <?php foreach ($sl['stat'] as [$nilai, $label]): ?><div><dt><?= e($label) ?></dt><dd><?= e($nilai) ?></dd></div><?php endforeach; ?>
                </dl>
              <?php endif; ?>
            </div>
            <ul class="mk-mini-daftar">
              <?php foreach ($sl['items'] as $m): ?>
                <li>
                  <a class="mk-mini" href="<?= e(urlProduk($m)) ?>">
                    <span class="mk-mini__foto">
                      <?php if ($m->hasFoto()): ?>
                        <img src="<?= e(aset_url($m->getFoto())) ?>" alt="<?= e($m->getAltFoto()) ?>" width="160" height="160" decoding="async"<?= $i === 0 ? ' fetchpriority="high"' : ' loading="lazy"' ?>>
                      <?php else: ?>
                        <span class="img-placeholder" role="img" aria-label="<?= e($m->getLabelKategori()) ?>"><?= ikonKategori($m->getKategori(), 32) ?></span>
                      <?php endif; ?>
                    </span>
                    <span class="mk-mini__teks">
                      <span class="mk-mini__nama"><?= e($m->getNama()) ?></span>
                      <span class="mk-mini__harga"><?= e(rupiah($m->getHarga())) ?></span>
                    </span>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
        <?php if (count($slides) > 1): ?>
          <button type="button" class="mk-hero__nav mk-hero__nav--prev" aria-label="Sorotan sebelumnya">‹</button>
          <button type="button" class="mk-hero__nav mk-hero__nav--next" aria-label="Sorotan berikutnya">›</button>
          <div class="mk-hero__titik" role="group" aria-label="Pilih sorotan">
            <?php foreach ($slides as $i => $sl): ?><button type="button" aria-label="Sorotan <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
      <?php endif; ?>

      <section class="mk-blok" aria-labelledby="h-kategori" id="kategori">
        <h2 id="h-kategori" class="sr-only">Kategori pilihan</h2>
        <ul class="mk-ubin">
          <?php foreach (Barang::KATEGORI as $kode => $info): ?>
            <?php if (in_array($kode, ['semua', 'favorit'], true)) { continue; } ?>
            <li>
              <a href="<?= e(urlHalaman($kode)) ?>">
                <span class="mk-ubin__ikon"><?= ikonKategori($kode, 20) ?></span>
                <span><strong><?= e($info['label']) ?></strong> <small><?= (int) ($jumlahKategori[$kode] ?? 0) ?> barang</small></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php else: ?>
      <nav class="mk-remah" aria-label="Breadcrumb">
        <ol>
          <li><a href="<?= e(url('') . '/') ?>">Beranda</a></li>
          <?php if ($kategoriAktif !== 'semua'): ?>
            <li><?= $q === '' && !$adaFilter ? '<span aria-current="page">' . e(Barang::KATEGORI[$kategoriAktif]['label']) . '</span>' : '<a href="' . e(urlHalaman($kategoriAktif)) . '">' . e(Barang::KATEGORI[$kategoriAktif]['label']) . '</a>' ?></li>
          <?php endif; ?>
          <?php if ($q !== '' || ($adaFilter && $kategoriAktif === 'semua')): ?>
            <li><span aria-current="page"><?= $q !== '' ? 'Pencarian' : 'Semua barang' ?></span></li>
          <?php endif; ?>
        </ol>
      </nav>
    <?php endif; ?>
=======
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
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb

    <?php if ($galat !== ''): ?>
      <div class="error-message" role="alert">
        <p class="error-title">Gagal memuat data barang.</p>
        <p class="error-detail"><?= e($galat) ?></p>
      </div>
    <?php endif; ?>

<<<<<<< HEAD
    <div class="mk-layout" id="barang">

      <aside class="mk-filter" aria-label="Filter barang">
        <details class="mk-filter__box" id="kotak-filter" open>
          <summary>Filter<?= $adaFilter ? ' <span class="mk-lencana mk-lencana--inline">' . count($chipFilter) . '</span>' : '' ?></summary>
          <form method="get" action="<?= e($aksiFilter) ?>" id="form-filter">
            <?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($f['q']) ?>"><?php endif; ?>
            <?php if ($f['urut'] !== 'relevan'): ?><input type="hidden" name="urut" value="<?= e($f['urut']) ?>"><?php endif; ?>

            <fieldset>
              <legend>Harga (Rp)</legend>
              <div class="mk-harga">
                <label><span class="sr-only">Harga minimum</span><input type="text" inputmode="numeric" name="min" value="<?= e((string) ($f['min'] ?? '')) ?>" placeholder="Minimum"></label>
                <span aria-hidden="true">–</span>
                <label><span class="sr-only">Harga maksimum</span><input type="text" inputmode="numeric" name="max" value="<?= e((string) ($f['max'] ?? '')) ?>" placeholder="Maksimum"></label>
              </div>
            </fieldset>

            <fieldset>
              <legend>Kondisi</legend>
              <?php foreach ($kondisiList as $k): ?>
                <label class="mk-cek"><input type="checkbox" name="kondisi[]" value="<?= e($k) ?>"<?= in_array($k, $f['kondisi'], true) ? ' checked' : '' ?>> <?= e($k) ?></label>
              <?php endforeach; ?>
            </fieldset>

            <fieldset>
              <legend>Penawaran</legend>
              <label class="mk-cek"><input type="checkbox" name="ada" value="1"<?= $f['ada'] ? ' checked' : '' ?>> Hanya yang tersedia</label>
              <label class="mk-cek"><input type="checkbox" name="nego" value="1"<?= $f['nego'] ? ' checked' : '' ?>> Bisa nego</label>
            </fieldset>

            <div class="mk-filter__aksi">
              <button type="submit" class="mk-btn">Terapkan</button>
              <?php if ($adaFilter): ?><a class="mk-btn mk-btn--garis" href="<?= e($aksiFilter) ?>">Reset</a><?php endif; ?>
            </div>
          </form>
        </details>
      </aside>

      <section class="mk-hasil" aria-labelledby="judul-hasil">
        <div class="mk-bar">
          <div>
            <h1 id="judul-hasil"><?= e($h1) ?></h1>
            <p id="hasil-info" class="mk-bar__info" data-total="<?= (int) $jumlah ?>"><?= $modeFavorit ? '' : 'Menampilkan ' . $jumlah . ' barang' ?></p>
          </div>
          <form method="get" action="<?= e($aksiFilter) ?>" class="mk-urut" id="form-urut">
            <?= $teruskan() ?>
            <label for="urut">Urutkan:</label>
            <select id="urut" name="urut">
              <?php foreach (Barang::URUTAN as $kode => $label): ?>
                <option value="<?= e($kode) ?>"<?= $kode === $f['urut'] ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="mk-btn mk-btn--kecil">Terapkan</button></noscript>
          </form>
        </div>

        <?php if ($chipFilter): ?>
          <ul class="mk-chip" aria-label="Filter aktif">
            <?php foreach ($chipFilter as $c): ?>
              <li><a href="<?= e($c['url']) ?>" aria-label="Hapus filter <?= e($c['label']) ?>"><?= e($c['label']) ?> <span aria-hidden="true">✕</span></a></li>
            <?php endforeach; ?>
            <li><a class="mk-chip__reset" href="<?= e($aksiFilter) ?>">Hapus semua</a></li>
          </ul>
        <?php endif; ?>

        <div class="mk-grid" id="product-list">
          <?php foreach ($hasil as $no => $item): ?>
            <?php $sembunyi = $modeFavorit; $urutan = $no + 1; include __DIR__ . '/kartu-barang.php'; ?>
          <?php endforeach; ?>
        </div>

        <p id="empty-message" class="mk-kosong"<?= ($jumlah > 0 || $galat !== '') ? ' hidden' : '' ?>><?= e(pesanKosong($kategoriAktif, $q)) ?></p>

        <?php if ($jumlahHal > 1): ?>
          <nav class="mk-halaman" aria-label="Halaman">
            <?php if ($hal > 1): ?><a href="<?= e(urlHalaman($kategoriAktif, ['hal' => $hal - 1] + $f)) ?>" rel="prev" aria-label="Halaman sebelumnya">‹</a><?php endif; ?>
            <?php for ($n = 1; $n <= $jumlahHal; $n++): ?>
              <?php if ($n === $hal): ?>
                <span aria-current="page"><?= $n ?></span>
              <?php elseif ($n === 1 || $n === $jumlahHal || abs($n - $hal) <= 1): ?>
                <a href="<?= e(urlHalaman($kategoriAktif, ['hal' => $n] + $f)) ?>"><?= $n ?></a>
              <?php elseif (abs($n - $hal) === 2): ?>
                <span class="mk-halaman__titik">…</span>
              <?php endif; ?>
            <?php endfor; ?>
            <?php if ($hal < $jumlahHal): ?><a href="<?= e(urlHalaman($kategoriAktif, ['hal' => $hal + 1] + $f)) ?>" rel="next" aria-label="Halaman berikutnya">›</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </section>
    </div>

    <?php if ($beranda): ?>
      <ul class="mk-nilai" aria-label="Keunggulan Preloved.U">
        <li><?= ikon('chat', 22) ?><div><strong>Chat langsung</strong><span>Hubungi penjual via WhatsApp</span></div></li>
        <li><?= ikon('shield', 22) ?><div><strong>Kondisi jelas</strong><span>Merk, ukuran, dan kondisi tercantum</span></div></li>
        <li><?= ikon('tag', 22) ?><div><strong>Bisa nego</strong><span>Harga bersahabat untuk mahasiswa</span></div></li>
        <li><?= ikon('store', 22) ?><div><strong>Sesama mahasiswa</strong><span>Transaksi di lingkungan kampus</span></div></li>
      </ul>
    <?php endif; ?>
  </main>

  <?php include __DIR__ . '/partials/footer.php'; ?>
  <?php include __DIR__ . '/dialogs.php'; ?>
  <?php $skripHalaman = ['beranda.js']; include __DIR__ . '/partials/scripts.php'; ?>
=======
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
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
</body>
</html>
