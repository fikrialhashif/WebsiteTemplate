<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\UploadKeyManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class UploadKeyManagerTest extends TestCase
{
    use RefreshDatabase;

    private string $keysPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->keysPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'upload-keys-'.Str::uuid();
        config(['uploads.keys_path' => $this->keysPath]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->keysPath);

        parent::tearDown();
    }

    public function test_active_key_is_created_once_and_kept_private(): void
    {
        $keys = app(UploadKeyManager::class);

        $id = $keys->activeKeyId();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $id);
        $this->assertCount(1, File::files($this->keysPath));
        $this->assertSame(32, strlen($keys->key($id)));
        $this->assertSame($id, $keys->activeKeyId());
        $this->assertCount(1, File::files($this->keysPath));
        $this->assertSame($id, Setting::get(config('uploads.active_key_setting')));
    }

    public function test_rotation_creates_new_active_key_and_keeps_old_key(): void
    {
        $keys = app(UploadKeyManager::class);
        $first = $keys->activeKeyId();
        $firstKey = $keys->key($first);

        $rotation = $keys->rotate();

        $this->assertSame($first, $rotation['previous']);
        $this->assertNotSame($first, $rotation['current']);
        $this->assertSame($rotation['current'], Setting::get(config('uploads.active_key_setting')));
        $this->assertSame($firstKey, $keys->key($first));
        $this->assertCount(2, File::files($this->keysPath));
    }

    public function test_rotate_command_audits_new_key(): void
    {
        $this->artisan('uploads:rotate-key')->assertSuccessful();

        $id = Setting::get(config('uploads.active_key_setting'));

        $this->assertNotNull($id);
        $this->assertDatabaseHas('activity_log', ['description' => 'uploads.key.rotated']);
        $activity = Activity::query()->where('description', 'uploads.key.rotated')->firstOrFail();
        $this->assertSame('System', $activity->properties['actor']);
        $this->assertSame($id, $activity->properties['key_id']);
    }

    public function test_missing_key_file_fails_safely(): void
    {
        $this->expectException(RuntimeException::class);

        app(UploadKeyManager::class)->key('0123456789abcdef');
    }

    public function test_invalid_key_id_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(UploadKeyManager::class)->key('../../outside');
    }
}
