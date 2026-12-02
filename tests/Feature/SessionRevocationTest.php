<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class SessionRevocationTest extends TestCase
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

    public function test_changing_password_revokes_other_sessions_of_that_user(): void
    {
        $user = $this->user();
        $other = $this->user();
        $this->seedSession('old-device', $user->id);
        $this->seedSession('other-user', $other->id);

        $this->actingAs($user)->post('/password/change', [
            'current_password' => 'password',
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user']);
    }

    public function test_password_reset_revokes_all_sessions_of_that_user(): void
    {
        $user = $this->user();
        $this->seedSession('old-device', $user->id);
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseMissing('sessions', ['id' => 'old-device']);
    }

    public function test_admin_changing_another_users_password_revokes_that_users_sessions(): void
    {
        $admin = $this->user(['dashboard.view', 'users.update']);
        $target = $this->user();
        $this->seedSession('target-device', $target->id);

        $this->actingAs($admin)->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role_id' => $target->role_id,
            'is_active' => 1,
            'password' => 'password-baru-1',
            'password_confirmation' => 'password-baru-1',
        ])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'target-device']);
    }
}
