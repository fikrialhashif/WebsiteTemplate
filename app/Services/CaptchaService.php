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
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));

        // Garis dan titik gambar lebih dulu dan sangat pucat, agar huruf di atasnya tetap jelas.
        for ($i = 0; $i < 3; $i++) {
            imageline($canvas, random_int(0, self::WIDTH), random_int(0, self::HEIGHT), random_int(0, self::WIDTH), random_int(0, self::HEIGHT),
                imagecolorallocate($canvas, random_int(205, 225), random_int(205, 225), random_int(205, 225)));
        }

        for ($i = 0; $i < 40; $i++) {
            imagesetpixel($canvas, random_int(0, self::WIDTH - 1), random_int(0, self::HEIGHT - 1), imagecolorallocate($canvas, 210, 210, 215));
        }

        // Huruf tebal berukuran besar dengan warna gelap pekat dan kemiringan kecil.
        $font = resource_path('fonts/DejaVuSans-Bold.ttf');
        $slot = self::WIDTH / (strlen($code) + 0.5);

        foreach (str_split($code) as $index => $character) {
            $color = imagecolorallocate($canvas, random_int(10, 60), random_int(10, 60), random_int(10, 80));
            $x = (int) ($slot * ($index + 0.4)) + random_int(-2, 2);

            if (is_file($font)) {
                imagettftext($canvas, 32, random_int(-8, 8), $x, random_int(42, 48), $color, $font, $character);
            } else {
                imagestring($canvas, 5, $x, 20, $character, $color);
            }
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
