<?php

namespace Tests\Feature;

use App\Models\NotificationSetting;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NewDeviceLogin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NewDeviceLoginAlertTest extends TestCase
{
    use RefreshDatabase;

    private const CHROME_WINDOWS = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36';

    private const FIREFOX_LINUX = 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0';

    private function user(): User
    {
        $role = Role::query()->firstOrCreate(['slug' => 'user'], ['name' => 'User', 'permissions' => ['dashboard.view']]);

        return User::factory()->forRole($role)->create(['password' => 'password']);
    }

    private function loginFrom(User $user, string $userAgent): void
    {
        auth()->logout();
        $this->flushSession();

        $this->withHeader('User-Agent', $userAgent)
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect();
    }

    public function test_first_login_and_repeat_logins_from_the_same_device_send_no_alert(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->loginFrom($user, self::CHROME_WINDOWS);
        $this->loginFrom($user, self::CHROME_WINDOWS);

        Notification::assertNothingSent();
    }

    public function test_login_from_a_new_device_emails_the_user_with_device_details(): void
    {
        Notification::fake();
        $user = $this->user();

        $this->loginFrom($user, self::CHROME_WINDOWS);
        $this->loginFrom($user, self::FIREFOX_LINUX);

        Notification::assertSentTo($user, NewDeviceLogin::class, function (NewDeviceLogin $notification) use ($user): bool {
            $mail = $notification->toMail($user);
            $text = $mail->subject.' '.implode(' ', $mail->introLines);

            return str_contains($text, 'Firefox') && str_contains($text, 'Linux') && in_array('mail', $notification->via($user), true);
        });

        // Perangkat itu kini dikenal: login berikutnya tidak memicu email lagi.
        $this->loginFrom($user, self::FIREFOX_LINUX);
        Notification::assertSentToTimes($user, NewDeviceLogin::class, 1);
    }

    public function test_alert_respects_the_security_notification_module_switch(): void
    {
        Notification::fake();
        NotificationSetting::query()->create(['module' => 'security', 'email_enabled' => false]);
        $user = $this->user();

        $this->loginFrom($user, self::CHROME_WINDOWS);
        $this->loginFrom($user, self::FIREFOX_LINUX);

        Notification::assertNothingSent();
    }

    public function test_a_mail_failure_never_blocks_the_login(): void
    {
        $user = $this->user();
        $this->loginFrom($user, self::CHROME_WINDOWS);

        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));

        $this->loginFrom($user, self::FIREFOX_LINUX);

        $this->assertAuthenticatedAs($user);
    }
}
