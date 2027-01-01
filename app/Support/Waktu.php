<?php
namespace App\Support;

/**
 * Waktu: semua tanggal disimpan di database sebagai UTC "Y-m-d H:i:s" (diisi dari PHP, bukan CURRENT_TIMESTAMP,
 * supaya sama persis di SQLite maupun MySQL) dan dikirim ke klien sebagai ISO 8601 ("2026-12-26T08:00:00Z").
 */
class Waktu
{
    public static function sekarang(): string
    {
        return gmdate('Y-m-d H:i:s');
    }

    /** n hari yang lalu (UTC), format database. */
    public static function hariLalu(int $hari): string
    {
        return gmdate('Y-m-d H:i:s', time() - $hari * 86400);
    }

    public static function iso(?string $db): ?string
    {
        if ($db === null || $db === '') {
            return null;
        }
        $t = strtotime($db . ' UTC');
        return $t === false ? null : gmdate('Y-m-d\TH:i:s\Z', $t);
    }
}
