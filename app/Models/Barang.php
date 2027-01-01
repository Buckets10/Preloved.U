<?php
namespace App\Models;

use App\Support\Storage;

/**
 * Model Barang -> tabel `barang` (barang bekas yang dijual).
 * `foto` berisi path relatif: "img/xxx.jpg" (foto bawaan project) atau "barang/xxx.jpg" (upload di storage).
 * Alur: Controller -> Eloquent (Barang) -> Database
 */
class Barang extends Model
{
    protected static string $table = 'barang';

    protected static array $fillable = [
<<<<<<< HEAD
        'nama', 'harga', 'kategori', 'status', 'wa', 'merk', 'ukuran', 'kondisi', 'deskripsi', 'foto', 'user_id', 'stok',
=======
        'nama', 'harga', 'kategori', 'status', 'wa', 'merk', 'ukuran', 'kondisi', 'deskripsi', 'foto',
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    ];

    /** URL publik foto (relatif terhadap folder project), atau null bila belum ada foto. */
    public function fotoUrl(): ?string
    {
        $foto = trim((string) $this->foto);
        if ($foto === '') {
            return null;
        }

        // Foto bawaan (folder img/) disajikan sebagai file statis; nama file boleh mengandung spasi.
        if (strncmp($foto, 'img/', 4) === 0) {
            return url(implode('/', array_map('rawurlencode', explode('/', $foto))));
        }
        return Storage::url($foto);
    }

    /** Untuk respons JSON API: harga sebagai angka, plus `foto_url` berisi URL lengkap (http://host/...). */
    public function toArray(): array
    {
        $data = parent::toArray();
        $data['harga'] = (int) ($data['harga'] ?? 0);
        $data['foto']  = $data['foto'] ?? null;

        $url = $this->fotoUrl();
        if ($url !== null && !empty($_SERVER['HTTP_HOST'])) {
            $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $skema . '://' . $_SERVER['HTTP_HOST'] . $url;
        }
        $data['foto_url'] = $url;

        return $data;
    }
}
