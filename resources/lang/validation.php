<?php
/** Pesan validasi (Bahasa Indonesia). :attribute diganti nama field, :max/:min diganti parameter aturan. */
return [
    'messages' => [
        'required' => ':attribute wajib diisi.',
        'string'   => ':attribute harus berupa teks.',
        'numeric'  => ':attribute harus berupa angka.',
        'integer'  => ':attribute harus berupa bilangan bulat.',
        'email'    => ':attribute harus berupa alamat email yang valid.',
        'max'      => ':attribute maksimal :max karakter.',
        'min'      => ':attribute minimal :min karakter.',
        // Aturan untuk file upload (max/min dalam KB)
        'file'         => ':attribute harus berupa file yang berhasil diunggah.',
        'image'        => ':attribute harus berupa file gambar (JPG, PNG, GIF, WEBP, atau BMP).',
        'max_file'     => 'Ukuran :attribute terlalu besar. Maksimal :max KB.',
        'min_file'     => 'Ukuran :attribute terlalu kecil. Minimal :min KB.',
        'upload_gagal' => ':attribute gagal diunggah. Silakan pilih file lagi dan coba kembali.',
    ],
    'attributes' => [
        'nama'      => 'Nama',
        'deskripsi' => 'Deskripsi',
        'email'     => 'Email',
        'password'  => 'Password',
        'image'     => 'Gambar',
        'merk'      => 'Merk',
        'ukuran'    => 'Ukuran',
        'kondisi'   => 'Kondisi',
        'harga'     => 'Harga',
        'kategori'  => 'Kategori',
        'status'    => 'Status',
        'wa'        => 'Nomor WA',
        'foto'      => 'Foto',
    ],
];
