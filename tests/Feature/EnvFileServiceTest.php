<?php

namespace Tests\Feature;

use App\Services\EnvFileService;
use Dotenv\Dotenv;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class EnvFileServiceTest extends TestCase
{
    private string $directory;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-file-'.Str::uuid();
        $this->path = $this->directory.DIRECTORY_SEPARATOR.'.env';

        File::ensureDirectoryExists($this->directory);
        config(['env_editor.path' => $this->path]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_update_preserves_untouched_comments_and_quotes_and_round_trips(): void
    {
        $this->writeEnv(<<<'ENV'
# Aplikasi
APP_NAME='Contoh # aplikasi'
APP_URL=https://example.test

# Basis data
DB_HOST=127.0.0.1
DB_PASSWORD=lama
MAIL_FROM_NAME="${APP_NAME}"
ENV);

        $service = app(EnvFileService::class);
        $hash = $service->hash();
        $value = 'p@ss "kata" $rahasia # aman = ya';

        $changed = $service->update([
            'DB_PASSWORD' => $value,
        ], $hash);

        $this->assertSame(['DB_PASSWORD'], $changed);

        $content = file_get_contents($this->path);
        $parsed = Dotenv::parse($content);

        $this->assertSame($value, $parsed['DB_PASSWORD']);
        $this->assertSame('Contoh # aplikasi', $parsed['APP_NAME']);
        $this->assertSame('Contoh # aplikasi', $parsed['MAIL_FROM_NAME']);
        $this->assertStringContainsString('# Aplikasi', $content);
        $this->assertStringContainsString("APP_NAME='Contoh # aplikasi'", $content);
        $this->assertStringContainsString('DB_PASSWORD="p@ss \"kata\" \$rahasia # aman = ya"', $content);
    }

    public function test_new_keys_are_appended_and_null_deletes_keys(): void
    {
        $this->writeEnv("APP_URL=https://example.test\nDB_PASSWORD=lama\n");

        $service = app(EnvFileService::class);

        $service->update([
            'LOG_LEVEL' => 'debug',
        ]);

        $this->assertSame('debug', $service->values()['LOG_LEVEL']);

        $service->update([
            'DB_PASSWORD' => null,
        ]);

        $this->assertArrayNotHasKey('DB_PASSWORD', $service->values());
        $this->assertStringNotContainsString('DB_PASSWORD', $service->read());
    }

    public function test_locked_and_unknown_keys_are_rejected(): void
    {
        $this->writeEnv("APP_URL=https://example.test\n");

        $service = app(EnvFileService::class);

        foreach (['APP_KEY', 'APP_NAME', 'TURNSTILE_SECRET_KEY'] as $key) {
            try {
                $service->update([$key => 'baru']);
                $this->fail("Key {$key} seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_write_replaces_file_atomically_without_leftovers(): void
    {
        $this->writeEnv('APP_URL=https://lama.example.test
');
        $service = app(EnvFileService::class);
        $before = file_get_contents($this->path);

        $service->update(['APP_URL' => 'https://atomik.example.test'], hash('sha256', $before));

        $this->assertStringContainsString('APP_URL=https://atomik.example.test', file_get_contents($this->path));
        // Penulisan atomik memakai file kunci terpisah dan file sementara yang dipindahkan ke tujuan.
        $this->assertFileExists($this->path.'.lock');
        $this->assertSame([], glob($this->path.'.tmp-*') ?: []);
    }

    public function test_stale_version_does_not_overwrite_the_file(): void
    {
        $this->writeEnv("DB_HOST=lama\n");

        $service = app(EnvFileService::class);
        $hash = $service->hash();

        $this->writeEnv("DB_HOST=baru\n");

        try {
            $service->update(['DB_HOST' => 'lain'], $hash);
            $this->fail('Versi lama seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('telah berubah', $exception->getMessage());
        }

        $this->assertSame("DB_HOST=baru\n", file_get_contents($this->path));
    }

    public function test_newlines_and_control_characters_are_rejected(): void
    {
        $this->writeEnv("DB_HOST=lama\n");

        $service = app(EnvFileService::class);

        foreach (["baris\nbaru", "baris\rbaru", "kontrol\x01"] as $value) {
            try {
                $service->update(['DB_HOST' => $value]);
                $this->fail('Nilai berbahaya seharusnya ditolak.');
            } catch (InvalidArgumentException) {
                $this->assertTrue(true);
            }
        }

        $this->assertSame("DB_HOST=lama\n", file_get_contents($this->path));
    }

    private function writeEnv(string $content): void
    {
        File::put($this->path, $content);
    }
}
