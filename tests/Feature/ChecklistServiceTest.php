<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\Backup;
use App\Models\ChecklistState;
use App\Models\Role;
use App\Models\User;
use App\Services\ChecklistService;
use App\Services\HeartbeatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class ChecklistServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'checklist-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('branding');
        config([
            'heartbeat.path' => $this->directory.DIRECTORY_SEPARATOR.'heartbeat.json',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'backup.key',
            'env_editor.key_path' => $this->directory.DIRECTORY_SEPARATOR.'envbackup.key',
        ]);

        File::put(config('backup.key_path'), random_bytes(32));
        File::put(config('env_editor.key_path'), random_bytes(32));
    }

    public function test_default_superadmin_email_check_uses_configured_email(): void
    {
        $role = Role::query()->create(['slug' => RoleSlug::SuperAdmin->value, 'name' => 'Superadmin', 'permissions' => [], 'is_protected' => true]);
        User::factory()->forRole($role)->create(['email' => 'pemilik@contoh.test']);

        config(['checklist.default_superadmin_email' => 'pemilik@contoh.test']);
        $results = collect(app(ChecklistService::class)->run()->results)->keyBy('key');
        $this->assertSame('warning', $results['security.default_email']['status']);

        config(['checklist.default_superadmin_email' => 'lain@contoh.test']);
        $results = collect(app(ChecklistService::class)->run()->results)->keyBy('key');
        $this->assertSame('pass', $results['security.default_email']['status']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_run_records_automatic_checklist_and_audit_summary(): void
    {
        [$user] = $this->superadminWithTwoFactor();
        app(HeartbeatService::class)->beat('scheduler');
        app(HeartbeatService::class)->beat('queue');

        Backup::query()->create([
            'filename' => 'backup-test.enc',
            'disk' => 'backups',
            'size' => 10,
            'status' => 'success',
            'created_by' => $user->id,
        ]);

        $run = app(ChecklistService::class)->run($user);
        $results = collect($run->results)->keyBy('key');

        $this->assertSame(app()->environment(), $run->environment);
        $this->assertSame($user->id, $run->run_by);
        $this->assertSame('pass', $results['server.php']['status']);
        $this->assertSame('pass', $results['server.branding']['status']);
        $this->assertSame(function_exists('imagewebp') ? 'pass' : 'warning', $results['server.webp']['status']);
        $this->assertSame('pass', $results['security.two_factor']['status']);
        $this->assertSame('pass', $results['data.backup']['status']);
        $this->assertSame('pass', $results['ops.scheduler']['status']);
        $this->assertSame('pass', $results['ops.queue']['status']);
        $this->assertFalse($results->keys()->contains(fn (string $key): bool => str_starts_with($key, 'security.url.')));

        $this->assertDatabaseHas('checklist_runs', ['id' => $run->id, 'run_by' => $user->id]);
        $activity = DB::table('activity_log')->where('description', 'checklist.run')->first();
        $this->assertNotNull($activity);
        $this->assertStringContainsString('counts', (string) $activity->properties);
        $this->assertStringNotContainsString('backup-test.enc', (string) $activity->properties);
    }

    public function test_stale_heartbeat_is_a_warning_in_testing_and_manual_state_is_separate(): void
    {
        [$user] = $this->superadminWithTwoFactor();
        app(HeartbeatService::class)->beat('scheduler');
        app(HeartbeatService::class)->beat('queue');
        $this->travel(6)->minutes();

        $run = app(ChecklistService::class)->run($user);
        $results = collect($run->results)->keyBy('key');

        $this->assertSame('warning', $results['ops.scheduler']['status']);
        $this->assertSame('warning', $results['ops.queue']['status']);

        $state = app(ChecklistService::class)->saveManual('manual.mail', 'pass', 'Email uji diterima.', $user);

        $this->assertSame('pass', $state->status);
        $this->assertSame($user->id, $state->checked_by);
        $this->assertNotNull($state->checked_at);
        $this->assertSame('Email uji diterima.', app(ChecklistService::class)->manualItems()[0]['note']);

        $this->assertSame(1, ChecklistState::query()->count());

        $this->expectException(InvalidArgumentException::class);
        app(ChecklistService::class)->saveManual('security.debug', 'pass', null, $user);
    }

    public function test_production_url_checks_fail_open_composer_json_and_pass_blocked_files(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config([
            'app.url' => 'https://example.test',
            'app.debug' => false,
        ]);

        Http::fake([
            'https://example.test/.env' => Http::response('', 403),
            'https://example.test/composer.json' => Http::response('{}', 200),
            '*' => Http::response('', 404),
        ]);

        $run = app(ChecklistService::class)->run();
        $results = collect($run->results)->keyBy('key');

        $this->assertSame('pass', $results['security.url./.env']['status']);
        $this->assertSame('fail', $results['security.url./composer.json']['status']);
        $this->assertSame('pass', $results['security.url./artisan']['status']);
    }

    /**
     * @return array{User, Role}
     */
    private function superadminWithTwoFactor(): array
    {
        $role = Role::query()->create([
            'slug' => RoleSlug::SuperAdmin->value,
            'name' => 'Superadmin',
            'permissions' => [],
            'is_protected' => true,
        ]);

        $user = User::factory()->forRole($role)->create([
            'email' => 'owner@example.test',
        ]);
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'must_change_password' => false,
        ])->save();

        return [$user, $role];
    }
}
