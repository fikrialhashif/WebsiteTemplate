<?php

namespace Tests\Feature;

use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    public function test_dashboard_renders_with_theme_bootstrap_script(): void
    {
        $response = $this->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Selamat datang');
        $response->assertSee("localStorage.getItem('theme')", false);
        $response->assertSee('dataset.theme', false);
        $response->assertSee('$store.theme.set', false);
    }

    public function test_styleguide_renders_reusable_components(): void
    {
        $response = $this->get('/styleguide');

        $response->assertOk();
        $response->assertSee('btn btn-primary', false);
        $response->assertSee('class="input"', false);
        $response->assertSee('window.flatpickr', false);
        $response->assertSee('window.Sortable', false);
    }

    public function test_application_uses_indonesian_locale_and_jakarta_timezone(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
