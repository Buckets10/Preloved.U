<?php
namespace App\Support;

/**
 * JWT HS256 tanpa library eksternal.
 * Format token: base64url(header) . base64url(payload) . base64url(signature)
 * signature = HMAC-SHA256(header.payload, secret)
 */
class Jwt
{
    public static function encode(array $payload, ?string $secret = null): string
    {
        $header  = ['typ' => 'JWT', 'alg' => 'HS256'];
        $bagian  = [self::b64(json_encode($header)), self::b64(json_encode($payload))];
        $tanda   = hash_hmac('sha256', implode('.', $bagian), self::secret($secret), true);

        return implode('.', $bagian) . '.' . self::b64($tanda);
    }

    /**
     * @return array payload token yang sah
     * @throws JwtException  (kode 'invalid' atau 'expired')
     */
    public static function decode(string $token, ?string $secret = null): array
    {
        $bagian = explode('.', $token);
        if (count($bagian) !== 3 || in_array('', $bagian, true)) {
            throw new JwtException('invalid');
        }

        [$h, $p, $s] = $bagian;
        $header  = json_decode((string) self::unb64($h), true);
        $payload = json_decode((string) self::unb64($p), true);
        $tandaIn = self::unb64($s);

        // Hanya HS256 yang diterima (menolak alg "none" dan algoritma lain).
        if (!is_array($header) || !is_array($payload) || $tandaIn === false || ($header['alg'] ?? null) !== 'HS256') {
            throw new JwtException('invalid');
        }

        $harapan = hash_hmac('sha256', "$h.$p", self::secret($secret), true);
        if (!hash_equals($harapan, $tandaIn)) {
            throw new JwtException('invalid');
        }

        if (!isset($payload['exp']) || !is_numeric($payload['exp'])) {
            throw new JwtException('invalid');
        }
        if ((int) $payload['exp'] <= time()) {
            throw new JwtException('expired');
        }

        return $payload;
    }

    private static function secret(?string $secret): string
    {
        return $secret ?? (string) config('auth.jwt.secret');
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /** @return string|false */
    private static function unb64(string $data)
    {
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $data)) {
            return false;
        }
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4), true);
    }
}
