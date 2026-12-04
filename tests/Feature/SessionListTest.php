<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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

    public function test_recent_sessions_show_as_active_and_revoking_asks_for_confirmation(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view', 'settings.update']);
        $this->seedSession('sesi-baru', $admin->id);

        $html = $this->actingAs($admin)->get(route('admin.sessions.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Aktif sekarang'));
        $this->assertStringContainsString('data-confirm="Cabut semua sesi lain', $html);
    }

    public function test_active_page_only_lists_sessions_still_valid_and_links_to_history(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view']);
        $this->seedSession('masih-aktif', $admin->id);
        $this->seedSession('idle-30-menit', $admin->id);
        $this->seedSession('kedaluwarsa', $admin->id);
        DB::table('sessions')->where('id', 'idle-30-menit')->update(['last_activity' => now()->subMinutes(30)->getTimestamp()]);
        DB::table('sessions')->where('id', 'kedaluwarsa')->update(['last_activity' => now()->subMinutes((int) config('session.lifetime') + 5)->getTimestamp()]);

        $response = $this->actingAs($admin)->get(route('admin.sessions.index'))->assertOk();

        $this->assertEqualsCanonicalizing(['masih-aktif', 'idle-30-menit'], $response->viewData('sessions')->pluck('id')->all());
        $response->assertSee('Sesi aktif: 2')->assertSee(route('admin.sessions.history'), false)->assertSee('Riwayat sesi');
    }

    public function test_history_page_lists_past_logins_and_logouts_from_the_activity_log(): void
    {
        $admin = $this->user(['dashboard.view', 'settings.view']);
        $other = $this->user();
        $request = Request::create('/', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0', 'REMOTE_ADDR' => '10.20.30.40']);
        Audit::log('login.success', [], $other, $request);
        Audit::log('logout', [], $other, $request);
        Audit::log('role.created', [], $other, $request);

        $response = $this->actingAs($admin)->get(route('admin.sessions.history'))->assertOk();

        $response->assertSee($other->name)->assertSee('Masuk')->assertSee('Keluar')->assertSee('Firefox / Linux')->assertSee('10.20.30.40');
        $this->assertCount(2, $response->viewData('events'));
    }

    public function test_history_page_requires_settings_view_permission(): void
    {
        $this->actingAs($this->user())->get(route('admin.sessions.history'))->assertForbidden();
    }
}
