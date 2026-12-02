<?php

namespace App\Support;

use Illuminate\Support\Facades\Lang;

/**
 * Teks tampilan berbahasa Indonesia untuk kode mesin (status, kunci aktivitas).
 * Kode yang belum terdaftar ditampilkan apa adanya.
 */
final class Label
{
    public static function status(?string $status): string
    {
        return self::lookup('status', $status);
    }

    public static function activity(?string $description): string
    {
        return self::lookup('activity', $description);
    }

    private static function lookup(string $group, ?string $code): string
    {
        $code = (string) $code;
        $key = $group.'.'.$code;

        return $code !== '' && Lang::has($key) ? (string) __($key) : $code;
    }
}
