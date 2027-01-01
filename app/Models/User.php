<?php
namespace App\Models;

use App\Database\Connection;

/**
 * Model User -> tabel `users`.
 * Kolom password tidak pernah ikut ke JSON (lihat toArray()).
 */
class User extends Model
{
    protected static string $table = 'users';

    protected static array $fillable = ['name', 'email', 'password', 'role'];

    public static function findByEmail(string $email): ?static
    {
        $stmt = Connection::get()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([strtolower(trim($email))]);
        $baris = $stmt->fetch();
        return $baris ? new static($baris) : null;
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        unset($data['password']);
        return $data;
    }
}
