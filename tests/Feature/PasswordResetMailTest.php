<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordResetMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_email_is_written_in_indonesian(): void
    {
        $role = Role::query()->create(['slug' => 'user', 'name' => 'User', 'permissions' => []]);
        $user = User::factory()->forRole($role)->create();

        $mail = (new ResetPassword('token-uji'))->toMail($user);
        $html = (string) $mail->render();

        $this->assertSame('Atur ulang kata sandi Anda', $mail->subject);
        $this->assertStringContainsString('Halo!', $html);
        $this->assertStringContainsString('Atur ulang kata sandi', $html);
        $this->assertStringContainsString('Tautan atur ulang kata sandi ini berlaku selama', $html);
        $this->assertStringContainsString('abaikan email ini', $html);
        $this->assertStringContainsString('Salam,', $html);
        $this->assertStringContainsString('tidak berfungsi, salin dan tempel tautan', $html);
        $this->assertStringContainsString('Hak cipta dilindungi.', $html);
        $this->assertStringNotContainsString('Regards', $html);
        $this->assertStringNotContainsString('You are receiving', $html);
    }
}
