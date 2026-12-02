<?php
namespace App\Models;

use App\Support\Storage;

/**
 * Model Program -> tabel `programs` (kolom: id, nama, deskripsi, image).
 * `image` berisi path file di storage (mis. "programs/ab12.jpg"), bukan file-nya.
 * Alur: Controller -> Eloquent (Program) -> Database
 */
class Program extends Model
{
    protected static string $table = 'programs';

    // `image` masuk $fillable supaya path-nya bisa disimpan lewat Program::create()/update().
    protected static array $fillable = ['nama', 'deskripsi', 'image'];

    /** URL publik gambar (relatif terhadap folder project), atau null jika belum ada gambar. */
    public function imageUrl(): ?string
    {
        return $this->image ? Storage::url((string) $this->image) : null;
    }

    /** Untuk respons JSON API: tambahkan `image_url` berisi URL lengkap (http://host/...). */
    public function toArray(): array
    {
        $data = parent::toArray();
        $data['image'] = $data['image'] ?? null;

        $url = $this->imageUrl();
        if ($url !== null && !empty($_SERVER['HTTP_HOST'])) {
            $skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $url = $skema . '://' . $_SERVER['HTTP_HOST'] . $url;
        }
        $data['image_url'] = $url;

        return $data;
    }
}
