<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\RoleSlug;
use App\Models\Menu;
use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_roles_permissions_and_core_menus(): void
    {
        $this->seed();

        $superadmin = Role::query()->where('slug', RoleSlug::SuperAdmin->value)->firstOrFail();
        $this->assertTrue($superadmin->is_protected);
        $this->assertEqualsCanonicalizing(Permission::values(), $superadmin->permissions);

        $admin = Role::query()->where('slug', RoleSlug::Admin->value)->firstOrFail();
        $this->assertNotContains(Permission::BackupsView->value, $admin->permissions);
        $this->assertNotContains(Permission::BackupsManage->value, $admin->permissions);
        $this->assertNotContains(Permission::BackupsDownload->value, $admin->permissions);

        $user = Role::query()->where('slug', RoleSlug::User->value)->firstOrFail();
        $this->assertSame([Permission::DashboardView->value], $user->permissions);

        $this->assertDatabaseHas('users', [
            'email' => env('SUPERADMIN_EMAIL', 'superadmin@example.com'),
            'role_id' => $superadmin->id,
        ]);

        $coreMenus = Menu::query()->where('is_core', true)->get();
        $this->assertCount(6, $coreMenus);

        foreach ($coreMenus as $menu) {
            $this->assertTrue(Route::has($menu->route), "Route {$menu->route} tidak ditemukan.");
        }

        $this->assertDatabaseHas('menus', [
            'slug' => 'backups',
            'route' => 'admin.backups.index',
            'permission' => Permission::BackupsView->value,
            'is_core' => false,
        ]);
    }

    public function test_database_seeder_creates_default_settings_and_notifications(): void
    {
        $this->seed();

        $this->assertDatabaseHas('settings', ['key' => 'branding.app_name']);
        $this->assertDatabaseHas('settings', ['key' => 'security.max_login_attempts']);
        $this->assertDatabaseHas('notification_settings', ['module' => null]);

        $this->assertNotNull(Setting::query()->where('key', 'branding.app_name')->first());
        $this->assertNotNull(NotificationSetting::query()->whereNull('module')->first());
        $this->assertInstanceOf(User::class, User::query()->first());
    }
}
