<?php
namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

/**
 * PeranMiddleware: dijalankan SETELAH auth.jwt. Hanya akun dengan peran tertentu yang boleh lewat.
 * Pembeli dan penjual punya area sendiri: pembeli tidak bisa membuka API penjual, dan sebaliknya.
 */
abstract class PeranMiddleware
{
    abstract protected function peran(): string;

    public function handle(Request $request): ?Response
    {
        $peran = (string) ($request->auth()['role'] ?? '');
        if ($peran !== $this->peran()) {
            return response()->json([
                'message' => 'Area ini hanya untuk akun ' . $this->peran() . '. Kamu masuk sebagai ' . ($peran !== '' ? $peran : 'tamu') . '.',
            ], 403);
        }
        return null;
    }
}
