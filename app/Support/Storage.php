<?php
namespace App\Support;

use App\Http\UploadedFile;

/**
 * Storage: penyimpanan file upload, setara disk "public" di Laravel.
 *
 *   File fisik : storage/app/public/<folder>/<nama-acak>.<ext>
 *   Path di DB : <folder>/<nama-acak>.<ext>
 *   URL publik : <base>/storage/<folder>/<nama-acak>.<ext>   (dilayani StorageController)
 *
 * Folder storage/app/public berada di luar jangkauan akses langsung (diblokir router.php / .htaccess);
 * file hanya bisa dibuka lewat URL /storage/... sehingga tidak perlu symlink (aman di Windows/XAMPP).
 */
class Storage
{
    public static function root(): string
    {
        return base_path('storage/app/public');
    }

    /** Simpan file upload ke <root>/<folder> dengan nama acak. @return string path relatif */
    public static function put(UploadedFile $file, string $folder): string
    {
        $folder = trim($folder, '/');
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $folder)) {
            throw new \InvalidArgumentException('Nama folder storage tidak valid.');
        }

        $dir = self::root() . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Folder storage tidak bisa dibuat.');
        }

        $nama = bin2hex(random_bytes(16)) . '.' . $file->extension();
        if (!$file->pindahkan($dir . '/' . $nama)) {
            throw new \RuntimeException('File gagal disimpan ke storage.');
        }

        return $folder . '/' . $nama;
    }

    /** Path lengkap di disk untuk path relatif, atau null jika tidak valid / file tidak ada. */
    public static function fullPath(?string $path): ?string
    {
        if ($path === null || !preg_match('#^[A-Za-z0-9_-]+/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$#', $path)) {
            return null;   // menolak "../", path absolut, dan karakter aneh
        }
        $file = self::root() . '/' . $path;
        return is_file($file) ? $file : null;
    }

    public static function exists(?string $path): bool
    {
        return self::fullPath($path) !== null;
    }

    public static function delete(?string $path): void
    {
        $file = self::fullPath($path);
        if ($file !== null) {
            @unlink($file);
        }
    }

<<<<<<< HEAD
    /** URL publik (relatif terhadap folder project), mis. "/Preloved.U/storage/barang/ab12.jpg". */
=======
    /** URL publik (relatif terhadap folder project), mis. "/Preloved.U/storage/programs/ab12.jpg". */
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
    public static function url(string $path): string
    {
        return url('storage/' . ltrim($path, '/'));
    }
}
