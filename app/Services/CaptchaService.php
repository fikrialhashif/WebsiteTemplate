<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Captcha gambar lokal (GD), tanpa layanan luar. Kode hanya disimpan sebagai hash di sesi,
 * berlaku 5 menit, dan sekali pakai: setiap tebakan menghabiskan kode sehingga butuh gambar baru.
 *
 * shortcut: teks gambar sederhana, cukup untuk bot sederhana tetapi lebih lemah daripada layanan seperti Turnstile;
 * upgrade dengan menambah distorsi atau kembali ke layanan eksternal bila serangan otomatis meningkat.
 */
class CaptchaService
{
    private const ALPHABET = 'ACDEFHJKLMNPRTUVWXY34679';

    private const LENGTH = 5;

    private const TTL_SECONDS = 300;

    private const WIDTH = 180;

    private const HEIGHT = 60;

    public function enabled(): bool
    {
        return (bool) Setting::get('security.captcha_enabled', false);
    }

    public function available(): bool
    {
        return function_exists('imagecreatetruecolor') && function_exists('imagepng');
    }

    public function generateCode(): string
    {
        $code = '';

        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $code;
    }

    /**
     * Membuat kode baru (menimpa yang lama) dan mengembalikan gambar PNG-nya.
     */
    public function issue(Request $request): string
    {
        $code = $this->generateCode();

        $request->session()->put('login.captcha', [
            'hash' => $this->hash($code),
            'expires_at' => now()->getTimestamp() + self::TTL_SECONDS,
        ]);

        return $this->image($code);
    }

    public function verify(Request $request, string $answer): bool
    {
        // Sekali pakai: kode dihapus meski jawaban salah.
        $challenge = $request->session()->pull('login.captcha');

        if (! is_array($challenge) || now()->getTimestamp() > (int) ($challenge['expires_at'] ?? 0)) {
            return false;
        }

        return hash_equals((string) $challenge['hash'], $this->hash($answer));
    }

    public function image(string $code): string
    {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, random_int(235, 250), random_int(235, 250), random_int(235, 250)));

        $length = strlen($code);
        $slot = (int) (self::WIDTH / ($length + 1));

        foreach (str_split($code) as $index => $character) {
            $glyph = imagecreatetruecolor(16, 20);
            $background = imagecolorallocate($glyph, 255, 255, 255);
            imagefill($glyph, 0, 0, $background);
            imagestring($glyph, 5, 3, 2, $character, imagecolorallocate($glyph, random_int(10, 70), random_int(10, 70), random_int(10, 70)));

            // Besarkan dan miringkan tiap huruf agar tidak seragam.
            $scaled = imagecreatetruecolor(48, 60);
            imagecopyresampled($scaled, $glyph, 0, 0, 0, 0, 48, 60, 16, 20);
            $rotated = imagerotate($scaled, random_int(-9, 9), imagecolorallocate($scaled, 255, 255, 255));
            $width = imagesx($rotated);
            $height = imagesy($rotated);

            imagecopymerge(
                $canvas,
                $rotated,
                (int) ($slot * ($index + 0.5)) + random_int(-3, 3),
                random_int(-4, 2),
                0,
                0,
                $width,
                $height,
                100,
            );
        }

        for ($i = 0; $i < 4; $i++) {
            imageline(
                $canvas,
                random_int(0, self::WIDTH),
                random_int(0, self::HEIGHT),
                random_int(0, self::WIDTH),
                random_int(0, self::HEIGHT),
                imagecolorallocate($canvas, random_int(170, 215), random_int(170, 215), random_int(170, 215)),
            );
        }

        for ($i = 0; $i < 60; $i++) {
            imagesetpixel($canvas, random_int(0, self::WIDTH - 1), random_int(0, self::HEIGHT - 1), imagecolorallocate($canvas, random_int(150, 210), random_int(150, 210), random_int(150, 210)));
        }

        ob_start();
        imagepng($canvas);

        return (string) ob_get_clean();
    }

    private function hash(string $answer): string
    {
        return hash_hmac('sha256', strtoupper(trim($answer)), (string) config('app.key'));
    }
}
