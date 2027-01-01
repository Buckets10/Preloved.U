<?php
/**
 * config/seo.php : pengaturan SEO (title, meta description, canonical, Open Graph).
 *
 * Di production WAJIB isi APP_URL (mis. APP_URL="https://preloved.example.com") supaya canonical,
 * sitemap.xml, dan Open Graph memakai domain HTTPS yang benar. Jika kosong, URL diturunkan dari request.
 */
return [
    'site_url' => rtrim((string) (getenv('APP_URL') ?: ''), '/'),
    'nama'     => 'Preloved.U',
    'locale'   => 'id_ID',

    // Gambar bawaan untuk pratinjau share (Open Graph). Kosongkan untuk memakai foto barang pertama.
    // Contoh: 'img/og-preloved.webp' (disarankan 1200x630).
    'og_image' => '',

    // Title (<= 60 karakter), deskripsi (<= 155 karakter), dan H1 per halaman. Kunci = kode kategori.
    'halaman' => [
        'semua' => [
            'judul'     => 'Preloved.U — Jual Beli Barang Bekas Mahasiswa',
            'h1'        => 'Barang Bekas Mahasiswa',
            'deskripsi' => 'Marketplace barang bekas khusus mahasiswa: buku kuliah, elektronik, dan perabot kos dengan harga terjangkau. Hubungi penjual langsung via WhatsApp.',
        ],
        'buku' => [
            'judul'     => 'Jual Buku Bekas Kuliah Murah — Preloved.U',
            'h1'        => 'Buku Bekas Kuliah',
            'deskripsi' => 'Cari buku kuliah bekas kondisi bagus dari sesama mahasiswa dengan harga terjangkau. Lihat kondisi dan harga, lalu hubungi penjual lewat WhatsApp.',
        ],
        'elektronik' => [
            'judul'     => 'Jual Elektronik Bekas Mahasiswa — Preloved.U',
            'h1'        => 'Elektronik Bekas',
            'deskripsi' => 'Beli elektronik bekas mahasiswa dengan harga terjangkau. Cek kondisi, merk, dan ukuran barang, lalu chat penjual langsung via WhatsApp.',
        ],
        'perabot' => [
            'judul'     => 'Jual Perabot Kos Bekas Murah — Preloved.U',
            'h1'        => 'Perabot Kos Bekas',
            'deskripsi' => 'Perabot kos bekas untuk mahasiswa: rak, meja belajar, dan kebutuhan kamar lainnya. Harga bersahabat, kondisi jelas, hubungi penjual via WhatsApp.',
        ],
        'favorit' => [
            'judul'     => 'Barang Favorit Saya — Preloved.U',
            'h1'        => 'Barang Favorit',
            'deskripsi' => 'Daftar barang bekas favorit yang Anda simpan di Preloved.U.',
        ],
    ],
];
