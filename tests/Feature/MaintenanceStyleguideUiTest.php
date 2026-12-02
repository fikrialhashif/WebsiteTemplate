<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MaintenanceStyleguideUiTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => 'superadmin'],
            ['name' => 'Superadmin', 'permissions' => [], 'is_protected' => true],
        );

        return User::factory()->forRole($role)->create();
    }

    private function seedSession(string $id, int $userId, int $lastActivity): void
    {
        DB::table('sessions')->insert([
            'id' => $id, 'user_id' => $userId, 'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120', 'payload' => '', 'last_activity' => $lastActivity,
        ]);
    }

    public function test_maintenance_page_shows_state_and_how_many_sessions_would_be_logged_out(): void
    {
        $admin = $this->superAdmin();
        $member = User::factory()->forRole(Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => []]))->create();

        $this->seedSession('admin-s', $admin->id, now()->getTimestamp());
        $this->seedSession('member-s1', $member->id, now()->getTimestamp());
        $this->seedSession('member-s2', $member->id, now()->subHours(5)->getTimestamp());

        $html = $this->actingAs($admin)->get(route('admin.system.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-maintenance-state="off"', $html);
        // Hanya sesi non-superadmin yang akan keluar (2 sesi, bukan sesi superadmin).
        $this->assertStringContainsString('data-affected-sessions="2"', $html);
        $this->assertStringContainsString('data-confirm', $html);

        Setting::set('system.maintenance_mode', true, 'system', 'boolean');
        $this->actingAs($admin)->get(route('admin.system.index'))->assertOk()->assertSee('data-maintenance-state="on"', false);
    }

    public function test_styleguide_documents_the_newer_components(): void
    {
        $role = Role::query()->create(['slug' => 'designer', 'name' => 'Designer', 'permissions' => ['dashboard.view', 'settings.view']]);
        $designer = User::factory()->forRole($role)->create();

        $html = $this->actingAs($designer)->get('/styleguide')->assertOk()->getContent();

        $this->assertStringContainsString('role="switch"', $html);
        $this->assertStringContainsString('name="files[]"', $html);
        $this->assertStringContainsString('data-confirm', $html);
        $this->assertStringContainsString('Token warna', $html);
        $this->assertStringContainsString('<kbd>', $html);
    }
}
