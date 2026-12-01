<?php

namespace Tests\Feature;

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
