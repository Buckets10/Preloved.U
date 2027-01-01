/**
 * beranda.js : logika khusus halaman daftar barang (beranda, kategori, pencarian, favorit).
 * Bergantung pada script.js (dimuat lebih dulu).
 */

/** Hanya mode Favorit yang dihitung di browser (isinya ditentukan localStorage). */
function perbaruiInfo() {
  const tampil = productList.querySelectorAll('.mk-card:not([hidden])').length;
  if (hasilInfo) hasilInfo.textContent = `Menampilkan ${tampil} barang`;
  emptyMessage.hidden = tampil > 0 || adaGalat;
  emptyMessage.textContent = 'Belum ada barang favorit. Klik ikon hati pada barang untuk menyimpannya.';
}

/* ---------- Filter & urutan ---------- */

const kotakFilter = document.getElementById('kotak-filter');
if (kotakFilter && window.matchMedia('(max-width: 899px)').matches && !kotakFilter.querySelector('.mk-lencana')) {
  kotakFilter.open = false;   // di HP, filter diringkas dulu
}

document.getElementById('urut')?.addEventListener('change', (e) => e.target.form.submit());

// Input harga hanya angka
document.querySelectorAll('#form-filter input[name="min"], #form-filter input[name="max"]').forEach((el) => {
  el.addEventListener('input', () => { el.value = el.value.replace(/\D+/g, ''); });
});

/* ---------- Spanduk (carousel) ---------- */

const hero = document.getElementById('hero');
if (hero) {
  const slide = [...hero.querySelectorAll('.mk-slide')];
  const titik = [...hero.querySelectorAll('.mk-hero__titik button')];
  let sekarang = 0;
  let timer;

  const tampil = (n) => {
    sekarang = (n + slide.length) % slide.length;
    slide.forEach((s, i) => { s.hidden = i !== sekarang; });
    titik.forEach((t, i) => (i === sekarang ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current')));
  };
  const mulai = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    clearInterval(timer);
    timer = setInterval(() => tampil(sekarang + 1), 6000);
  };
  const henti = () => clearInterval(timer);

  hero.querySelector('.mk-hero__nav--prev').addEventListener('click', () => { tampil(sekarang - 1); mulai(); });
  hero.querySelector('.mk-hero__nav--next').addEventListener('click', () => { tampil(sekarang + 1); mulai(); });
  titik.forEach((t, i) => t.addEventListener('click', () => { tampil(i); mulai(); }));
  hero.addEventListener('mouseenter', henti);
  hero.addEventListener('mouseleave', mulai);
  hero.addEventListener('focusin', henti);
  hero.addEventListener('focusout', mulai);
  mulai();
}

/* ---------- Mulai ---------- */

pasangFallbackGambar(document);
sinkronkanFavorit();
if (kategoriAktif === 'favorit') perbaruiInfo();
