<?php
namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Support\Jwt;
use App\Support\JwtException;

/**
<<<<<<< HEAD
 * JwtMiddleware - melindungi endpoint API (header Authorization: Bearer <token>)
=======
 * JwtMiddleware - Task 02: Protect Program API
>>>>>>> a19b7838964bc33365c5c722263634ec465434bb
 *
 * REQUEST -> JWT MIDDLEWARE -> VALID?  YA -> lanjut ke Controller
 *                                      TIDAK -> 401 Unauthorized
 *
 *   Tanpa token    -> 401 {"message": "Unauthorized"}
 *   Token invalid  -> 401 {"message": "Token invalid"}
 *   Token kedaluwarsa -> 401 {"message": "Token expired"}
 *   Token valid    -> diteruskan ke controller
 */
class JwtMiddleware
{
    /** @return Response|null  Response (401) bila ditolak, null bila boleh lanjut */
    public function handle(Request $request): ?Response
    {
        $token = $request->bearerToken();

        if ($token === null) {
            return $this->tolak('Unauthorized');
        }

        try {
            $payload = Jwt::decode($token);
        } catch (JwtException $e) {
            return $this->tolak($e->getMessage() === 'expired' ? 'Token expired' : 'Token invalid');
        }

        $request->setAuth($payload);   // data user tersedia di controller lewat $request->auth()
        return null;
    }

    private function tolak(string $pesan): Response
    {
        return response()
            ->json(['message' => $pesan], 401)
            ->header('WWW-Authenticate', 'Bearer');
    }
}
