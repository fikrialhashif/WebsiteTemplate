<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SessionController;
use App\Models\Role;
use App\Models\User;
use App\Services\UserAgentService;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class SessionViewerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_agent_service_parses_browser_and_os(): void
    {
        $parsed = app(UserAgentService::class)->parse('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit Chrome/120.0');

        $this->assertSame('Chrome', $parsed['browser']);
        $this->assertSame('Windows', $parsed['os']);
    }

    public function test_audit_context_hashes_session_id(): void
    {
        $request = Request::create('/');
        $request->setLaravelSession(app('session')->driver());
        $request->session()->setId('raw-session-id');

        $sessionId = Audit::context($request)['session_id'];
        $this->assertNotSame('raw-session-id', $sessionId);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $sessionId);
    }

    public function test_revoke_others_only_removes_current_user_other_sessions(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view', 'settings.view', 'settings.update']]);
        $user = User::factory()->forRole($role)->create();
        $other = User::factory()->forRole($role)->create();

        $currentId = str_repeat('a', 40);

        foreach ([
            [$currentId, $user->id],
            ['own-other-session', $user->id],
            ['other-user-session', $other->id],
        ] as [$id, $userId]) {
            DB::table('sessions')->updateOrInsert(['id' => $id], [
                'user_id' => $userId,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 Chrome/120.0',
                'payload' => '',
                'last_activity' => now()->getTimestamp(),
            ]);
        }

        $request = Request::create('/admin/sessions/others', 'DELETE');
        $request->setLaravelSession(app('session')->driver());
        $request->session()->setId($currentId);
        $request->setUserResolver(fn () => $user);

        app(SessionController::class)->destroyOthers($request);

        $this->assertDatabaseHas('sessions', ['id' => $currentId]);
        $this->assertDatabaseMissing('sessions', ['id' => 'own-other-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-user-session']);
    }

    public function test_raw_session_id_is_not_exposed_in_view_or_activity_log(): void
    {
        $role = Role::query()->create(['slug' => 'admin', 'name' => 'Admin', 'permissions' => ['dashboard.view', 'settings.view']]);
        $user = User::factory()->forRole($role)->create(['failed_login_attempts' => 2]);
        $rawId = 'raw-session-id-should-not-leak-1234567890';

        DB::table('sessions')->insert([
            'id' => $rawId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120.0',
            'payload' => '',
            'last_activity' => now()->getTimestamp(),
        ]);

        $this->actingAs($user)->get('/admin/sessions')
            ->assertOk()
            ->assertSee('Percobaan gagal: 2')
            ->assertDontSee($rawId);

        $request = Request::create('/admin/sessions');
        $request->setLaravelSession(app('session')->driver());
        $request->session()->setId($rawId);
        $raw = $request->session()->getId();

        Audit::log('session.test', [], null, $request);

        $activity = Activity::query()->where('description', 'session.test')->firstOrFail();
        $this->assertSame(hash('sha256', $raw), $activity->session_id);
        $this->assertStringNotContainsString($raw, json_encode($activity->getAttributes()));
    }
}
