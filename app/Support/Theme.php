<?php

namespace App\Support;

use App\Models\Setting;
use InvalidArgumentException;

final class Theme
{
    public const MODES = ['light', 'dark', 'system'];

    public static function settings(): array
    {
        $primary = self::safeHex(Setting::get('theme.primary', '#0f766e'), '#0f766e');
        $secondary = self::safeHex(Setting::get('theme.secondary', '#d97706'), '#d97706');
        $radius = self::safeRadius(Setting::get('theme.radius', '0.75rem'));
        $mode = Setting::get('theme.mode', 'system');

        return [
            'primary' => $primary,
            'secondary' => $secondary,
            'radius' => $radius,
            'mode' => in_array($mode, self::MODES, true) ? $mode : 'system',
            'primary_foreground' => self::foreground($primary),
            'secondary_foreground' => self::foreground($secondary),
        ];
    }

    private static function safeHex(mixed $value, string $default): string
    {
        try {
            return self::validateHex((string) $value);
        } catch (InvalidArgumentException) {
            return $default;
        }
    }

    private static function safeRadius(mixed $value): string
    {
        try {
            return self::validateRadius((string) $value);
        } catch (InvalidArgumentException) {
            return '0.75rem';
        }
    }

    public static function validateHex(string $value): string
    {
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            throw new InvalidArgumentException('Warna harus berupa hex 6 digit.');
        }

        return strtolower($value);
    }

    public static function validateRadius(string $value): string
    {
        if (! preg_match('/^(0\.[1-9][0-9]*|[1-9](?:\.[0-9]+)?)rem$/', $value) || (float) str_replace('rem', '', $value) > 2) {
            throw new InvalidArgumentException('Radius harus 0.1rem sampai 2rem.');
        }

        return $value;
    }

    public static function foreground(string $hex): string
    {
        $rgb = array_map('hexdec', str_split(substr(self::validateHex($hex), 1), 2));
        $linear = array_map(
            fn (int $channel): float => (($channel / 255) <= 0.03928)
                ? ($channel / 255) / 12.92
                : pow((($channel / 255) + 0.055) / 1.055, 2.4),
            $rgb,
        );
        $luminance = (0.2126 * $linear[0]) + (0.7152 * $linear[1]) + (0.0722 * $linear[2]);

        return $luminance > 0.179 ? '#17202a' : '#ffffff';
    }

    public static function scale(string $hex): array
    {
        $hex = self::validateHex($hex);
        $rgb = array_map('hexdec', str_split(substr($hex, 1), 2));
        $scale = [];

        foreach (range(50, 950, 50) as $step) {
            $ratio = $step <= 500 ? (500 - $step) / 450 : ($step - 500) / 450;
            $target = $step <= 500 ? [255, 255, 255] : [0, 0, 0];
            $scale[$step] = sprintf('#%02x%02x%02x', ...array_map(
                fn (int $channel, int $index): int => (int) round($channel + (($target[$index] - $channel) * $ratio)),
                $rgb,
                array_keys($rgb),
            ));
        }

        return $scale;
    }

    public static function save(array $validated): void
    {
        $primary = self::validateHex($validated['primary']);
        $secondary = self::validateHex($validated['secondary']);
        $radius = self::validateRadius($validated['radius']);
        $mode = $validated['mode'];

        Setting::set('theme.primary', $primary, 'theme');
        Setting::set('theme.secondary', $secondary, 'theme');
        Setting::set('theme.primary_scale', self::scale($primary), 'theme', 'json');
        Setting::set('theme.secondary_scale', self::scale($secondary), 'theme', 'json');
        Setting::set('theme.radius', $radius, 'theme');
        Setting::set('theme.mode', $mode, 'theme');
    }
}
