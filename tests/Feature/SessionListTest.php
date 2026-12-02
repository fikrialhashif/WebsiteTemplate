<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SessionListTest extends TestCase
{
    use RefreshDatabase;

    private function user(array $permissions = ['dashboard.view']): User
    {
        $role = Role::query()->create(['slug' => 'r'.uniqid(), 'name' => 'Role', 'permissions' => $permissions]);

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    private function seedSession(string $id, ?int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);
    }

    public function test_sessions_page_lists_every_users_sessions_with_failed_attempts(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view']);
        $other = $this->user();
        $other->forceFill(['failed_login_attempts' => 2])->saveQuietly();
        $this->seedSession('admin-device', $admin->id);
        $this->seedSession('other-device', $other->id);
        $this->seedSession('guest-device', null);

        $response = $this->actingAs($admin)->get(route('admin.sessions.index'))->assertOk();

        $this->assertCount(2, $response->viewData('sessions'));
        $response->assertSee($other->name)->assertSee($other->email)->assertSee('Percobaan gagal: 2');
    }
}
