<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MenuSeeder::class);
    }

    private function superAdmin(): User
    {
        $role = Role::query()->create([
            'slug' => 'superadmin',
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        return User::factory()->forRole($role)->create();
    }

    public function test_menu_order_can_be_moved_within_group(): void
    {
        $admin = $this->superAdmin();
        $users = Menu::query()->where('slug', 'users')->firstOrFail();
        $roles = Menu::query()->where('slug', 'roles')->firstOrFail();

        $this->assertLessThan($roles->sort_order, $users->sort_order);

        $this->actingAs($admin)->post(route('admin.menus.move', [$roles, 'up']))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertLessThan(
            $users->fresh()->sort_order,
            $roles->fresh()->sort_order,
        );
    }

    public function test_all_core_menus_cannot_be_hidden(): void
    {
        $admin = $this->superAdmin();
        $coreMenus = Menu::query()->where('is_core', true)->get();

        $this->assertCount(6, $coreMenus);

        foreach ($coreMenus as $menu) {
            $this->actingAs($admin)->patch(route('admin.menus.toggle', $menu))
                ->assertSessionHasErrors('menu');

            $this->assertTrue($menu->fresh()->is_visible);
        }
    }

    public function test_non_core_menu_can_be_hidden_and_disappears_from_sidebar(): void
    {
        $admin = $this->superAdmin();
        $styleguide = Menu::query()->where('slug', 'styleguide')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('data-menu-slug="styleguide"', false);

        $this->actingAs($admin)->patch(route('admin.menus.toggle', $styleguide))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse($styleguide->fresh()->is_visible);

        $this->actingAs($admin)->get('/dashboard')
            ->assertDontSee('data-menu-slug="styleguide"', false);
    }

    public function test_duplicate_sort_orders_are_normalized_before_move(): void
    {
        $admin = $this->superAdmin();
        $users = Menu::query()->where('slug', 'users')->firstOrFail();
        $roles = Menu::query()->where('slug', 'roles')->firstOrFail();
        $users->update(['sort_order' => 40]);
        $roles->update(['sort_order' => 40]);

        $this->actingAs($admin)->post(route('admin.menus.move', [$roles, 'up']))
            ->assertRedirect()
            ->assertSessionHas('status');

        $orders = Menu::query()->where('group_name', 'Administrasi')->pluck('sort_order');
        $this->assertSame($orders->count(), $orders->unique()->count());
    }

    public function test_sidebar_skips_menu_with_missing_route(): void
    {
        $admin = $this->superAdmin();
        Menu::query()->create([
            'slug' => 'missing-route',
            'label' => 'Missing route',
            'route' => 'missing.route',
            'group_name' => 'Umum',
            'sort_order' => 1,
            'is_core' => false,
            'is_visible' => true,
        ]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('data-menu-slug="missing-route"', false);
    }

    public function test_sidebar_uses_database_sort_order(): void
    {
        $admin = $this->superAdmin();
        $styleguide = Menu::query()->where('slug', 'styleguide')->firstOrFail();
        $styleguide->update(['sort_order' => 5]);

        $this->actingAs($admin)->get('/dashboard')
            ->assertSeeInOrder(['Panduan gaya', 'Beranda']);
    }

    public function test_core_menu_stays_visible_even_if_hidden_in_database(): void
    {
        $menu = Menu::query()->where('is_core', true)->firstOrFail();
        $menu->forceFill(['is_visible' => false])->save();

        $menu->forceFill(['permission' => null])->save();
        $this->assertTrue($menu->fresh()->isVisibleFor(null));
    }

    public function test_moving_a_menu_returns_to_its_row_on_the_list(): void
    {
        $admin = $this->superAdmin();
        $roles = Menu::query()->where('slug', 'roles')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.menus.move', [$roles, 'up']))
            ->assertRedirect(route('admin.menus.index').'#menu-roles');
    }

    public function test_arrows_are_disabled_at_the_edges_of_each_group(): void
    {
        $admin = $this->superAdmin();
        $groups = Menu::query()->pluck('group_name')->unique()->count();

        $html = $this->actingAs($admin)->get(route('admin.menus.index'))->assertOk()->getContent();

        // Tiap grup punya satu menu paling atas (Naik nonaktif) dan satu paling bawah (Turun nonaktif).
        $this->assertSame($groups * 2, substr_count($html, 'data-edge="true"'));
        $this->assertStringContainsString('id="menu-roles"', $html);
        $this->assertStringContainsString('Urutan hanya berpindah di dalam grupnya', $html);
    }
}
