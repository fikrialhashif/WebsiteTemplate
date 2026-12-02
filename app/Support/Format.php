<?php

namespace App\Support;

final class Format
{
    /**
     * Ukuran berkas tanpa ekstensi intl (Number::fileSize memerlukannya; tidak tersedia di semua hosting).
     */
    public static function bytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $value = (float) max(0, $bytes);
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, $unit === 0 ? 0 : 1, ',', '.').' '.$units[$unit];
    }
}
