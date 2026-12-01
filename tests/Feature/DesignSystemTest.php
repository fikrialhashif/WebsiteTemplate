<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesignSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_renders_with_theme_bootstrap_script(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Selamat datang');
        $response->assertSee("localStorage.getItem('theme')", false);
        $response->assertSee('dataset.theme', false);
        $response->assertSee('$store.theme.set', false);
        $response->assertSee('data-ui="chart"', false);
    }

    public function test_styleguide_renders_reusable_components(): void
    {
        $response = $this->get('/styleguide');

        $response->assertOk();
        $response->assertSee('btn btn-primary', false);
        $response->assertSee('class="input"', false);
        $response->assertSee('data-ui="date-picker"', false);
        $response->assertSee('data-ui="select"', false);
        $response->assertSee('data-ui="sortable"', false);
        $response->assertSee('data-ui="dropzone"', false);
    }

    public function test_heavy_ui_libraries_are_loaded_lazily(): void
    {
        $appJs = file_get_contents(resource_path('js/app.js'));

        $this->assertStringNotContainsString("from 'apexcharts'", $appJs);
        $this->assertStringNotContainsString("from 'flatpickr'", $appJs);
        $this->assertStringNotContainsString("from 'tom-select'", $appJs);
        $this->assertStringNotContainsString("from 'sortablejs'", $appJs);
        $this->assertStringNotContainsString("from 'dropzone'", $appJs);
        $this->assertStringContainsString("import('./ui/chart')", $appJs);
    }

    public function test_application_uses_indonesian_locale_and_jakarta_timezone(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
