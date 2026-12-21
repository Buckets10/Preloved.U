<?php
namespace App\Http\Controllers;

use App\Http\Response;
use App\Models\ModelNotFoundException;
use App\Support\Storage;

/**
 * StorageController: melayani file di storage/app/public lewat URL publik /storage/{folder}/{file}.
 * (Pengganti `php artisan storage:link` yang butuh symlink.)
 */
class StorageController
{
    private const MIME = [
        'jpg'  => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
        'bmp'  => 'image/bmp',
    ];

    public function show($folder, $file)
    {
        $path = $folder . '/' . $file;
        $full = Storage::fullPath($path);
        $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        // Hanya file gambar hasil upload yang dilayani; selain itu 404.
        if ($full === null || !isset(self::MIME[$ext])) {
            throw new ModelNotFoundException('File tidak ditemukan.');
        }

        return (new Response())->file($full, self::MIME[$ext]);
    }
}
