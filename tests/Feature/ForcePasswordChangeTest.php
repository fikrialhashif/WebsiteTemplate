<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ForcePasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_must_change_password_is_redirected(): void
    {
        $user = User::factory()->create(['must_change_password' => true]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('password.change'));
    }

    public function test_user_can_change_password_and_is_released(): void
    {
        $user = User::factory()->create([
            'password' => 'password',
            'must_change_password' => true,
        ]);

        $this->actingAs($user)->post('/password/change', [
            'current_password' => 'password',
            'password' => 'Password-baru1',
            'password_confirmation' => 'Password-baru1',
        ])->assertRedirect(route('dashboard'));

        $user->refresh();

        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('Password-baru1', $user->password));
    }
}
