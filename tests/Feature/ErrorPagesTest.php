<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_not_found_page_uses_the_app_name_and_a_friendly_message(): void
    {
        Setting::set('branding.app_name', 'Nama Uji Error', 'branding');

        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Nama Uji Error')
            ->assertSee('Kembali ke beranda');
    }

    public function test_forbidden_page_is_themed(): void
    {
        $role = Role::query()->create(['slug' => 'plain', 'name' => 'Plain', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create();

        $this->actingAs($user)->get('/admin/roles')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Kembali ke beranda');
    }

    public function test_maintenance_page_offers_a_login_link(): void
    {
        Setting::set('system.maintenance_mode', true, 'system', 'boolean');

        $this->get('/dashboard')
            ->assertStatus(503)
            ->assertHeader('Retry-After', '300')
            ->assertSee(route('login'), false);
    }

    public function test_error_pages_still_render_when_settings_cannot_be_read(): void
    {
        // Database tak terjangkau: halaman error tidak boleh ikut gagal.
        $database = config('database.connections.mysql.database');
        config(['session.driver' => 'array', 'database.connections.mysql.database' => 'database_tidak_ada']);
        DB::purge();

        $this->get('/halaman-yang-tidak-ada')->assertNotFound()->assertSee('Halaman tidak ditemukan');

        // Pulihkan koneksi agar rollback transaksi tes berjalan normal.
        config(['database.connections.mysql.database' => $database]);
        DB::purge();
    }
}
