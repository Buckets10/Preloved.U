<?php
namespace App\Http;

use App\Support\Storage;

/**
 * UploadedFile: membungkus satu entri $_FILES (mirip Illuminate\Http\UploadedFile).
 * Jenis file ditentukan dari ISI file (finfo), bukan dari nama/ekstensi/Content-Type kiriman klien,
 * karena ketiganya bisa dipalsukan.
 */
class UploadedFile
{
    /** Tipe gambar yang diterima => ekstensi yang dipakai saat disimpan. SVG sengaja tidak diterima (bisa memuat script). */
    public const IMAGE_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        'image/bmp'  => 'bmp',
    ];

    private array $file;
    private ?string $mime = null;

    public function __construct(array $file)
    {
        $this->file = $file;
    }

    /** Kode error PHP (UPLOAD_ERR_*). */
    public function getError(): int
    {
        return (int) ($this->file['error'] ?? UPLOAD_ERR_NO_FILE);
    }

    /** true bila pengguna tidak memilih file sama sekali. */
    public function isEmpty(): bool
    {
        return $this->getError() === UPLOAD_ERR_NO_FILE;
    }

    /** true bila file melebihi batas ukuran dari php.ini (upload_max_filesize / MAX_FILE_SIZE). */
    public function exceedsServerLimit(): bool
    {
        return in_array($this->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
    }

    /** true bila file sampai utuh di server dan siap diproses. */
    public function isValid(): bool
    {
        $tmp = (string) ($this->file['tmp_name'] ?? '');
        return $this->getError() === UPLOAD_ERR_OK && $tmp !== '' && is_file($tmp);
    }

    public function getClientOriginalName(): string
    {
        return (string) ($this->file['name'] ?? '');
    }

    /** Ukuran dalam byte. */
    public function getSize(): int
    {
        return $this->isValid() ? (int) filesize($this->file['tmp_name']) : (int) ($this->file['size'] ?? 0);
    }

    /** Tipe MIME asli hasil membaca isi file. */
    public function getMimeType(): ?string
    {
        if ($this->mime === null && $this->isValid()) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $this->mime = $finfo->file($this->file['tmp_name']) ?: null;
        }
        return $this->mime;
    }

    /** true bila isinya benar-benar gambar yang diterima (JPG, PNG, GIF, WEBP, BMP). */
    public function isImage(): bool
    {
        $mime = $this->getMimeType();
        if ($mime === null || !isset(self::IMAGE_TYPES[$mime])) {
            return false;
        }
        // Lapis kedua: file harus bisa dibaca sebagai gambar (menolak file yang hanya berpura-pura).
        return @getimagesize($this->file['tmp_name']) !== false;
    }

    /** Ekstensi aman berdasarkan tipe asli file (bukan ekstensi bawaan klien). */
    public function extension(): string
    {
        return self::IMAGE_TYPES[$this->getMimeType() ?? ''] ?? 'bin';
    }

    /**
<<<<<<< HEAD
     * Simpan ke storage publik, seperti $request->file('foto')->store('barang', 'public') di Laravel.
     * @return string path relatif, mis. "barang/3f9a....jpg" (inilah yang disimpan di database)
=======
     * Simpan ke storage publik, seperti $request->file('image')->store('programs', 'public') di Laravel.
     * @return string path relatif, mis. "programs/3f9a....jpg" (inilah yang disimpan di database)
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
     */
    public function store(string $folder): string
    {
        return Storage::put($this, $folder);
    }

    /** @internal dipakai Storage::put() */
    public function pindahkan(string $tujuan): bool
    {
        return move_uploaded_file($this->file['tmp_name'], $tujuan);
    }
}
