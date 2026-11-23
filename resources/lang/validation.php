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
    ],
    'attributes' => [
        'nama'      => 'Nama',
        'deskripsi' => 'Deskripsi',
        'email'     => 'Email',
        'password'  => 'Password',
    ],
];
