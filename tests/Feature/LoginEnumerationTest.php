<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginEnumerationTest extends TestCase
{
    use RefreshDatabase;

    private function lockedUser(): User
    {
        Setting::set('security.max_login_attempts', 2, 'security', 'integer');
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => ['dashboard.view']]);
        $user = User::factory()->forRole($role)->create(['password' => 'password']);

        foreach (range(1, 2) as $ignored) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        return $user;
    }

    public function test_locked_account_with_wrong_password_gets_same_message_as_unknown_email(): void
    {
        $user = $this->lockedUser();

        $locked = $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'tebakan']);
        $unknown = $this->from('/login')->post('/login', ['email' => 'tidak-ada@example.test', 'password' => 'tebakan']);

        $unknown->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
        $locked->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);
    }

    public function test_unknown_email_still_runs_a_password_hash_check(): void
    {
        Hash::spy();
        Hash::shouldReceive('check')->once()->andReturn(false);

        $this->post('/login', ['email' => 'tidak-ada@example.test', 'password' => 'x']);
    }
}
