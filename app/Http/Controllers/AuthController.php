<?php
namespace App\Http\Controllers;

use App\Http\Request;
use App\Models\User;
use App\Support\Jwt;

/**
 * AuthController - Task 01: Implement JWT Login
 *
 * POST /api/login
 *   Request : { "email": "user@example.com", "password": "password" }
 *   Response: { "access_token": "eyJhbGci...", "token_type": "bearer" }
 *
 * Alur: LOGIN -> VERIFY USER -> JWT -> JSON RESPONSE
 */
class AuthController
{
    public function login(Request $request)
    {
        // 1. LOGIN: validasi input
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        // 2. VERIFY USER: cari user lalu cocokkan hash password.
        $user = User::findByEmail((string) $request->email);

        // Hash tiruan dipakai kalau user tidak ada, agar waktu respons tetap mirip
        // dan pesan error sama (penyerang tidak bisa menebak email yang terdaftar).
        $hash  = $user ? (string) $user->password : '$2y$10$usesomesillystringforsaltuQZ6x0l3xW0o5mYk0pJqYqPq3dK5e';
        $cocok = password_verify((string) $request->password, $hash);

        if (!$user || !$cocok) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        // 3. JWT: buat token berisi id user (sub), email, waktu terbit (iat) dan kedaluwarsa (exp)
        $sekarang = time();
        $token = Jwt::encode([
            'iss'   => config('auth.jwt.issuer'),
            'sub'   => (int) $user->id,
            'email' => $user->email,
            'iat'   => $sekarang,
            'exp'   => $sekarang + (int) config('auth.jwt.ttl', 3600),
        ]);

        // 4. JSON RESPONSE
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
        ], 200);
    }
}
