<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    private function superAdmin(): User
    {
        return User::factory()->forRole(Role::query()->where('slug', 'superadmin')->firstOrFail())->create(['password' => 'password']);
    }

    /**
     * @param  list<string>  $permissions
     */
    private function userWith(array $permissions): User
    {
        $role = Role::query()->create(['slug' => 'nav-'.uniqid(), 'name' => 'Nav', 'permissions' => $permissions]);

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    public function test_sidebar_groups_related_pages_into_dropdowns(): void
    {
        $this->actingAs($this->superAdmin())->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder([
                'data-menu-slug="dashboard"',
                'data-nav-group="Data Master"', 'data-menu-slug="users"', 'data-menu-slug="roles"', 'data-menu-slug="files"',
                'data-nav-group="Keamanan"', 'data-menu-slug="security"', 'data-menu-slug="sessions"', 'data-menu-slug="activity-log"',
                'data-nav-group="Pengaturan"', 'data-menu-slug="settings"', 'data-menu-slug="appearance"', 'data-menu-slug="email-notifications"', 'data-menu-slug="menus"',
                'data-nav-group="Sistem"', 'data-menu-slug="backups"', 'data-menu-slug="go-live-checklist"', 'data-menu-slug="maintenance"',
            ], false);
    }

    public function test_group_with_no_visible_items_is_not_shown(): void
    {
        $this->actingAs($this->userWith(['dashboard.view']))->get('/dashboard')
            ->assertOk()
            ->assertDontSee('data-nav-group', false);
    }

    public function test_group_of_the_current_page_starts_open(): void
    {
        $response = $this->actingAs($this->superAdmin())->get('/admin/security')->assertOk();

        $this->assertMatchesRegularExpression('/data-nav-group="Keamanan"[^>]*data-open="true"/', $response->getContent());
        $this->assertMatchesRegularExpression('/data-nav-group="Data Master"[^>]*data-open="false"/', $response->getContent());
    }

    public function test_dashboard_has_no_account_security_card_and_topbar_links_to_it(): void
    {
        $this->actingAs($this->superAdmin())->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('two-factor.enable'), false)
            ->assertSee(route('account.security'), false);
    }

    public function test_account_security_page_offers_password_and_two_factor(): void
    {
        $user = $this->userWith(['dashboard.view']);

        $this->actingAs($user)->get(route('account.security'))
            ->assertOk()
            ->assertSee(route('two-factor.enable'), false)
            ->assertSee(route('password.change'), false)
            ->assertDontSee(route('two-factor.disable'), false);

        $user->forceFill(['two_factor_confirmed_at' => now()])->saveQuietly();

        $this->actingAs($user->fresh())->get(route('account.security'))
            ->assertSee(route('two-factor.disable'), false)
            ->assertDontSee(route('two-factor.enable'), false);
    }

    public function test_account_security_page_requires_login(): void
    {
        $this->get(route('account.security'))->assertRedirect(route('login'));
    }

    public function test_each_settings_area_has_its_own_page_with_only_its_cards(): void
    {
        $admin = $this->superAdmin();

        $pages = [
            'admin.settings.index' => [['Identitas sistem'], ['Tema', 'Penguncian akun saat gagal masuk', 'Mode pemeliharaan']],
            'admin.appearance.index' => [['Tema'], ['Identitas sistem', 'Penguncian akun saat gagal masuk']],
            'admin.notifications.index' => [['Notifikasi email'], ['Tema', 'Identitas sistem']],
            'admin.system.index' => [['Mode pemeliharaan'], ['Tema', 'Penguncian akun saat gagal masuk']],
            'admin.security.index' => [['Verifikasi 2 langkah', 'Captcha saat masuk', 'Penguncian akun saat gagal masuk'], ['Tema', 'Identitas sistem', 'Mode pemeliharaan']],
        ];

        foreach ($pages as $route => [$present, $absent]) {
            $response = $this->actingAs($admin)->get(route($route))->assertOk();

            foreach ($present as $text) {
                $response->assertSee($text);
            }

            foreach ($absent as $text) {
                $response->assertDontSee($text);
            }
        }
    }

    public function test_settings_pages_need_settings_view_and_saving_keeps_its_own_permission(): void
    {
        $nobody = $this->userWith(['dashboard.view']);
        $viewer = $this->userWith(['dashboard.view', 'settings.view']);

        foreach (['admin.settings.index', 'admin.appearance.index', 'admin.notifications.index', 'admin.system.index', 'admin.security.index'] as $route) {
            $this->actingAs($nobody)->get(route($route))->assertForbidden();
            $this->actingAs($viewer)->get(route($route))->assertOk();
        }

        $this->actingAs($viewer)->get(route('admin.security.index'))->assertDontSee('Simpan 2FA')->assertDontSee('Simpan lockout');
        $this->actingAs($viewer)->put(route('admin.settings.lockout'), ['max_login_attempts' => 5, 'lockout_minutes' => 15])->assertForbidden();
    }
}
