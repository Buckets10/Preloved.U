<?php
namespace App\Http\Controllers;

<<<<<<< HEAD
use App\Database\Connection;
use App\Http\Request;
use App\Http\ValidationException;
use App\Models\User;
use App\Support\Jwt;
use App\Support\Waktu;

/**
 * AuthController: pendaftaran dan login JWT. Ada dua peran akun, masing-masing punya pintu masuk sendiri:
 *   pembeli -> halaman toko (dialog Daftar/Login)       penjual -> portal /penjual
 *
 *   POST /api/register  { name, email, password, role: "pembeli"|"penjual" }  -> 201
 *   POST /api/login     { email, password, role? }  -> { access_token, token_type, user }
 *       Bila "role" dikirim dan tidak sama dengan peran akun, login ditolak (403) dengan petunjuk pintu yang benar.
 *       Tanpa "role" login tetap diterima (klien lama, mis. aplikasi Kelola Barang di port 3000).
 *   GET  /api/me        (JWT) -> data akun yang sedang masuk
=======
use App\Http\Request;
use App\Models\User;
use App\Support\Jwt;

/**
 * AuthController - Task 01: Implement JWT Login
 *
 * POST /api/login
 *   Request : { "email": "user@example.com", "password": "password" }
 *   Response: { "access_token": "eyJhbGci...", "token_type": "bearer" }
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
 *
 * Alur: LOGIN -> VERIFY USER -> JWT -> JSON RESPONSE
 */
class AuthController
{
<<<<<<< HEAD
    public const PERAN = ['pembeli', 'penjual'];

    public function register(Request $request)
    {
        $errors = [];
        try {
            $request->validate([
                'name'     => 'required|string|max:100',
                'email'    => 'required|email|max:191',
                'password' => 'required|string|min:6|max:72',
            ]);
        } catch (ValidationException $e) {
            $errors = $e->errors();
        }

        $peran = strtolower(is_string($request->role) ? trim($request->role) : 'pembeli');
        if (!in_array($peran, self::PERAN, true)) {
            $errors['role'][] = 'Peran harus pembeli atau penjual.';
        }

        $email = strtolower(trim((string) $request->email));
        if (!isset($errors['email']) && User::findByEmail($email) !== null) {
            $errors['email'][] = 'Email ini sudah terdaftar. Silakan masuk.';
        }

        if ($errors) {
            throw new ValidationException($errors);
        }

        $pdo = Connection::get();
        $pdo->prepare('INSERT INTO users (name, email, password, role, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([trim((string) $request->name), $email, password_hash((string) $request->password, PASSWORD_DEFAULT), $peran, Waktu::sekarang()]);

        $user = User::findByEmail($email);
        return response()->json(['message' => 'Akun berhasil dibuat.', 'user' => $this->ringkas($user)], 201);
=======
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
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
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

<<<<<<< HEAD
        // 2b. Pintu masuk harus sesuai peran akun.
        $peranAkun  = (string) ($user->role ?: 'pembeli');
        $peranMinta = is_string($request->role) ? strtolower(trim($request->role)) : '';
        if ($peranMinta !== '' && $peranMinta !== $peranAkun) {
            $pintu = $peranAkun === 'penjual' ? 'halaman Penjual (/penjual)' : 'halaman toko (Login pembeli)';
            return response()->json([
                'message' => 'Akun ini terdaftar sebagai ' . $peranAkun . '. Masuk lewat ' . $pintu . '.',
            ], 403);
        }

        // 3. JWT: id user (sub), email, nama, peran, waktu terbit (iat) dan kedaluwarsa (exp)
=======
        // 3. JWT: buat token berisi id user (sub), email, waktu terbit (iat) dan kedaluwarsa (exp)
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
        $sekarang = time();
        $token = Jwt::encode([
            'iss'   => config('auth.jwt.issuer'),
            'sub'   => (int) $user->id,
            'email' => $user->email,
<<<<<<< HEAD
            'name'  => $user->name,
            'role'  => $peranAkun,
=======
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
            'iat'   => $sekarang,
            'exp'   => $sekarang + (int) config('auth.jwt.ttl', 3600),
        ]);

        // 4. JSON RESPONSE
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
<<<<<<< HEAD
            'user'         => $this->ringkas($user),
        ], 200);
    }

    public function me(Request $request)
    {
        $user = User::find((int) ($request->auth()['sub'] ?? 0));
        if ($user === null) {
            return response()->json(['message' => 'Akun tidak ditemukan.'], 404);
        }
        return response()->json(['data' => $this->ringkas($user)]);
    }

    private function ringkas(User $user): array
    {
        return [
            'id'    => (int) $user->id,
            'name'  => $user->name,
            'email' => $user->email,
            'role'  => (string) ($user->role ?: 'pembeli'),
        ];
    }
=======
            'user'         => $user->toArray(),
        ], 200);
    }
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
}
