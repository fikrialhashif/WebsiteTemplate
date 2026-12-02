<?php

namespace Tests\Feature;

use App\Models\Role;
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
    }

    public function test_styleguide_requires_login_and_settings_permission(): void
    {
        $this->get('/styleguide')->assertRedirect(route('login'));

        $role = Role::query()->create(['slug' => 'plain', 'name' => 'Plain', 'permissions' => ['dashboard.view']]);
        $plain = User::factory()->forRole($role)->create();

        $this->actingAs($plain)->get('/styleguide')->assertForbidden();
        $this->actingAs($plain)->get('/dashboard')->assertDontSee('data-menu-slug="styleguide"', false);
    }

    public function test_styleguide_renders_reusable_components(): void
    {
        $role = Role::query()->create(['slug' => 'designer', 'name' => 'Designer', 'permissions' => ['dashboard.view', 'settings.view']]);
        $designer = User::factory()->forRole($role)->create();

        $response = $this->actingAs($designer)->get('/styleguide');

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
