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
