<?php
namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * CorsMiddleware - Configure CORS
 *
 * Browser memblokir JavaScript dari origin lain (mis. http://localhost:3000) membaca response
 * http://localhost:8000 kecuali server memberi izin lewat header CORS.
 *
 *   1. Preflight  : request dengan header Authorization / body JSON membuat browser mengirim
 *                   OPTIONS lebih dulu. Dijawab 204 + header izin, TANPA melewati JWT middleware
 *                   (preflight memang tidak membawa token).
 *   2. Request asli: setiap response (200, 201, 401, 404, 422, 500, ...) ikut diberi
 *                   Access-Control-Allow-Origin. Tanpa itu, error 401 akan tampil sebagai
 *                   "CORS error" di browser, bukan sebagai 401 yang bisa dibaca frontend.
 *
 * Aturan ada di config/cors.php. Dipanggil dari index.php sebelum Route::dispatch().
 */
class CorsMiddleware
{
    /** @return Response|null  Response (preflight) bila request sudah selesai dijawab, null bila boleh lanjut */
    public function handle(Request $request): ?Response
    {
        $origin = $request->header('Origin');

        // Tanpa header Origin = bukan request lintas origin (Postman, curl, halaman di server yang sama).
        if ($origin === null || !$this->pathDiatur($request->path())) {
            return null;
        }

        // Jawaban berbeda per Origin, jadi cache perantara harus tahu.
        header('Vary: Origin', false);

        $diizinkan = in_array($origin, (array) config('cors.allowed_origins', []), true);
        $preflight = $request->method() === 'OPTIONS' && $request->header('Access-Control-Request-Method') !== null;

        if ($preflight) {
            if (!$diizinkan) {
                return response()->json(['message' => 'Origin tidak diizinkan oleh CORS.'], 403);
            }
            return $this->jawabanPreflight($origin);
        }

        if ($diizinkan) {
            header('Access-Control-Allow-Origin: ' . $origin);
            if (config('cors.supports_credentials', false)) {
                header('Access-Control-Allow-Credentials: true');
            }
            $diekspos = (array) config('cors.exposed_headers', []);
            if ($diekspos) {
                header('Access-Control-Expose-Headers: ' . implode(', ', $diekspos));
            }
        }

        return null;
    }

    private function jawabanPreflight(string $origin): Response
    {
        $res = (new Response())
            ->html('', 204)
            ->header('Access-Control-Allow-Origin', $origin)
            ->header('Access-Control-Allow-Methods', implode(', ', (array) config('cors.allowed_methods', [])))
            ->header('Access-Control-Allow-Headers', implode(', ', (array) config('cors.allowed_headers', [])))
            ->header('Access-Control-Max-Age', (string) (int) config('cors.max_age', 600));

        if (config('cors.supports_credentials', false)) {
            $res->header('Access-Control-Allow-Credentials', 'true');
        }
        return $res;
    }

    private function pathDiatur(string $path): bool
    {
        foreach ((array) config('cors.paths', []) as $pola) {
            if (fnmatch($pola, $path)) {
                return true;
            }
        }
        return false;
    }
}
