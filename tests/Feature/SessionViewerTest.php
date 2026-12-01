<?php

namespace Tests\Feature;

use App\Services\UserAgentService;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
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
}
