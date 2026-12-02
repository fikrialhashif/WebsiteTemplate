<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionGuardTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);

        return User::factory()->forRole($role)->create();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->forceFill(['is_active' => false])->saveQuietly();

        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
