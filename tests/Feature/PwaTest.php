<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_describes_an_installable_app_using_the_branding(): void
    {
        Setting::set('branding.app_name', 'Sistem Uji PWA', 'branding');
        Setting::set('theme.primary', '#2563eb', 'theme');

        $response = $this->get('/manifest.webmanifest')->assertOk();

        $this->assertStringContainsString('application/manifest+json', (string) $response->headers->get('Content-Type'));

        $manifest = $response->json();

        $this->assertSame('Sistem Uji PWA', $manifest['name']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('id', $manifest['lang']);
        $this->assertSame('#2563eb', $manifest['theme_color']);

        $purposes = collect($manifest['icons'])->map(fn (array $icon): string => $icon['sizes'].'/'.($icon['purpose'] ?? 'any'))->all();
        $this->assertContains('192x192/any', $purposes);
        $this->assertContains('512x512/any', $purposes);
        $this->assertContains('512x512/maskable', $purposes);
    }

    public function test_manifest_icons_exist_with_the_declared_size(): void
    {
        $icons = $this->get('/manifest.webmanifest')->json('icons');

        foreach ($icons as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));

            $this->assertFileExists($path);
            [$width, $height, $type] = getimagesize($path);
            $this->assertSame(IMAGETYPE_PNG, $type);
            $this->assertSame($icon['sizes'], $width.'x'.$height);
        }
    }

    public function test_offline_page_is_public_and_available_during_maintenance(): void
    {
        $this->get('/offline')->assertOk()->assertSee('Anda sedang offline');

        Setting::set('system.maintenance_mode', true, 'system', 'boolean');

        $this->get('/offline')->assertOk();
        $this->get('/manifest.webmanifest')->assertOk();
    }

    public function test_pages_link_the_manifest_and_set_theme_color(): void
    {
        Setting::set('theme.primary', '#2563eb', 'theme');

        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="manifest" href="'.url('/manifest.webmanifest').'"', false)
            ->assertSee('<meta name="theme-color" content="#2563eb">', false)
            ->assertSee('rel="apple-touch-icon"', false);
    }

    public function test_service_worker_never_caches_pages_and_has_an_offline_fallback(): void
    {
        $worker = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("'/offline'", $worker);
        // Halaman (navigasi) selalu dari jaringan; hanya aset statis yang di-cache.
        $this->assertStringContainsString("request.mode === 'navigate'", $worker);
        $this->assertStringContainsString("startsWith('/build/')", $worker);
        $this->assertStringContainsString("request.method !== 'GET'", $worker);
    }

    public function test_service_worker_is_registered_by_the_app_script(): void
    {
        $this->assertStringContainsString("serviceWorker.register('/sw.js')", file_get_contents(resource_path('js/app.js')));
    }
}
