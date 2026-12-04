<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Warna sekunder harus terlihat di antarmuka, bukan hanya tersimpan sebagai pengaturan.
 */
class SecondaryColorUsageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $role = Role::query()->create(['slug' => 'sec-'.uniqid(), 'name' => 'Sec', 'permissions' => array_map(fn (Permission $p): string => $p->value, Permission::cases())]);

        return User::factory()->forRole($role)->create();
    }

    public function test_active_menu_marker_uses_the_secondary_color(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        preg_match('/\.nav-link-active::before \{(.*?)\}/s', $css, $block);

        $this->assertStringContainsString('bg-secondary', $block[1] ?? '');
    }

    public function test_dashboard_stat_icons_alternate_between_primary_and_secondary(): void
    {
        $html = $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringContainsString('bg-secondary/15', $html);
        $this->assertStringContainsString('bg-primary/10', $html);
    }

    public function test_app_shell_uses_secondary_for_the_user_avatar(): void
    {
        $html = $this->actingAs($this->admin())->get(route('dashboard'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/rounded-full bg-secondary[^"]*"/', $html);
    }

    public function test_login_brand_panel_uses_the_secondary_color(): void
    {
        $html = $this->get('/login')->assertOk()->getContent();

        $this->assertStringContainsString('text-secondary', $html);
        $this->assertStringContainsString('bg-secondary', $html);
    }
}
