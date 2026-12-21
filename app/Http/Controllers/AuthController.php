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
    /** Buat akun baru yang dapat dipakai oleh halaman utama dan frontend barang. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|max:191',
            'password' => 'required|string|min:6|max:255',
        ]);

        $email = strtolower(trim((string) $data['email']));
        if (User::findByEmail($email)) {
            return response()->json([
                'message' => 'Email ini sudah terdaftar.',
            ], 409);
        }

        $user = User::create([
            'name'     => trim((string) $data['name']),
            'email'    => $email,
            'password' => password_hash((string) $data['password'], PASSWORD_DEFAULT),
        ]);

        return response()->json([
            'message' => 'Akun berhasil dibuat.',
            'user'    => $user->toArray(),
        ], 201);
    }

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
            'user'         => $user->toArray(),
        ], 200);
    }
}
