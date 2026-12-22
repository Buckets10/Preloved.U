<?php
namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Support\Storage;

/**
 * RateLimitMiddleware: membatasi jumlah permintaan per IP dalam jendela waktu.
 *
 * Dipakai untuk endpoint yang rawan diserang brute force (login, register).
 * Counter disimpan sebagai file kecil di storage/ratelimit/{ip-hash}.json —
 * tanpa setup tambahan, dan otomatis kedaluwarsa lewat filemtime().
 *
 *   Melebihi batas -> 429 {"message": "Terlalu banyak percobaan. Coba lagi nanti."}
 */
class RateLimitMiddleware
{
    private const MAKS_PERCUBAAN = 10;   // permintaan per jendela
    private const JENDELA_DETIK  = 60;   // 1 menit

    private string $folder;

    public function __construct(?string $folder = null)
    {
        $this->folder = $folder ?? base_path('storage/ratelimit');
    }

    /** @return Response|null  Response (429) bila melebihi batas, null bila boleh lanjut */
    public function handle(Request $request): ?Response
    {
        if (!is_dir($this->folder)) {
            @mkdir($this->folder, 0775, true);
        }

        $file = $this->folder . '/' . hash('sha256', $this->ip($request)) . '.json';

        $sekarang = time();
        $data     = ['mulai' => $sekarang, 'hitung' => 0];

        if (is_file($file)) {
            $lama = json_decode((string) file_get_contents($file), true);
            if (is_array($lama) && ($sekarang - (int) ($lama['mulai'] ?? 0)) < self::JENDELA_DETIK) {
                $data = ['mulai' => (int) $lama['mulai'], 'hitung' => (int) ($lama['hitung'] ?? 0)];
            }
        }

        $data['hitung']++;
        @file_put_contents($file, json_encode($data), LOCK_EX);

        if ($data['hitung'] > self::MAKS_PERCUBAAN) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429)
                ->header('Retry-After', (string) (self::JENDELA_DETIK - ($sekarang - $data['mulai'])));
        }

        return null;
    }

    /** IP klien (dukung proxy sederhana lewat X-Forwarded-For). */
    private function ip(Request $request): string
    {
        $forwarded = $request->header('X-Forwarded-For');
        if ($forwarded !== null && $forwarded !== '') {
            return trim(explode(',', $forwarded)[0]);
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
    }
}
