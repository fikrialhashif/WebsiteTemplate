<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_for_existing_email(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_unknown_email_gets_the_same_response_without_sending_mail(): void
    {
        Notification::fake();

        $this->post('/forgot-password', ['email' => 'tidak-ada@example.com'])
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function weakPasswords(): array
    {
        return [
            'tanpa huruf besar dan angka' => ['katasandi'],
            'tanpa angka' => ['KataSandi'],
            'tanpa huruf besar' => ['katasandi1'],
            'terlalu pendek' => ['Ab1'],
        ];
    }

    #[DataProvider('weakPasswords')]
    public function test_reset_rejects_weak_passwords(string $password): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);
        $oldHash = $user->password;

        $this->from('/reset-password/'.$token)->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');

        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_reset_accepts_a_strong_password(): void
    {
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email, 'password' => 'KataSandi1', 'password_confirmation' => 'KataSandi1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('KataSandi1', $user->fresh()->password));
    }
}
