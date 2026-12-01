<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_properties_are_redacted_before_storing(): void
    {
        $activity = activity()
            ->withProperties([
                'email' => 'admin@example.com',
                'password' => 'rahasia',
                'nested' => [
                    'api_key' => 'abc123',
                    'safe' => 'tetap',
                ],
            ])
            ->log('contoh');

        $properties = $activity->fresh()->properties->toArray();

        $this->assertSame('admin@example.com', $properties['email']);
        $this->assertSame('[REDACTED]', $properties['password']);
        $this->assertSame('[REDACTED]', $properties['nested']['api_key']);
        $this->assertSame('tetap', $properties['nested']['safe']);
    }

    public function test_auth_activity_stores_request_context_columns(): void
    {
        $user = User::factory()->create(['password' => 'password']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $activity = Activity::query()->where('description', 'login.success')->firstOrFail();

        $this->assertSame('127.0.0.1', $activity->ip);
        $this->assertSame('POST', $activity->method);
        $this->assertSame('login.store', $activity->route);
        $this->assertNotNull($activity->session_id);
        $this->assertNotNull($activity->url);
    }

    public function test_activity_log_cannot_be_updated(): void
    {
        $activity = activity()->log('read only');

        $this->expectException(DomainException::class);

        $activity->update(['description' => 'diubah']);
    }

    public function test_activity_log_cannot_be_deleted(): void
    {
        $activity = activity()->log('read only');

        $this->expectException(DomainException::class);

        $activity->delete();
    }
}
