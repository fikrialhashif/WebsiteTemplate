<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignTokenTest extends TestCase
{
    public function test_ui_components_use_design_tokens_only(): void
    {
        $files = glob(resource_path('views/components/ui/*.blade.php')) ?: [];

        $this->assertNotEmpty($files);

        $hex = '/#[0-9a-fA-F]{3,8}\b/';
        $literalColors = '/(?:^|[\s"])(?:bg|text|border|ring|from|via|to|fill|stroke)-(?:white|black|slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose)(?:\/\d+)?(?=[\s"]|$)/m';

        foreach ($files as $file) {
            $contents = file_get_contents($file);

            $this->assertDoesNotMatchRegularExpression($hex, $contents, basename($file).' contains a hex color.');
            $this->assertDoesNotMatchRegularExpression($literalColors, $contents, basename($file).' contains a literal color utility.');
        }
    }

    public function test_tinted_variants_use_readable_text_in_dark_mode(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        // Warna *-foreground untuk teks di atas warna solid; di atas tint transparan mode gelap teksnya hampir hitam.
        foreach (['.badge-secondary', '.badge-warning', '.alert-warning'] as $selector) {
            preg_match('/'.preg_quote($selector, '/').' \{(.*?)\}/s', $css, $block);

            $this->assertNotEmpty($block, "{$selector} tidak ditemukan.");
            $this->assertStringContainsString('dark:text-', $block[1], "{$selector} perlu warna teks khusus dark mode.");
        }
    }

    public function test_light_theme_page_background_is_visibly_distinct_from_cards(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $light = fn (string $token): float => (function () use ($css, $token): float {
            // Token pertama (blok :root) = tema terang.
            preg_match('/--'.$token.': oklch\(([\d.]+)/', $css, $m);

            return (float) $m[1];
        })();

        $this->assertGreaterThanOrEqual(0.04, $light('surface') - $light('background'), 'Latar halaman terang terlalu mirip dengan kartu.');
        $this->assertGreaterThanOrEqual(0.015, $light('background') - $light('muted'), 'Muted harus berbeda dari latar halaman.');
    }

    public function test_app_css_defines_the_theme_tokens(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        foreach (['primary', 'secondary', 'background', 'foreground', 'border', 'danger', 'success', 'warning', 'info'] as $token) {
            $this->assertStringContainsString('--'.$token.':', $css);
            $this->assertStringContainsString('--color-'.$token.': var(--'.$token.');', $css);
        }

        $this->assertStringContainsString('.dark {', $css);
    }
}
