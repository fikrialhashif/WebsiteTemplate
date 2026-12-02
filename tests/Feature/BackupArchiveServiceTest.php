<?php

namespace Tests\Feature;

use App\Services\BackupArchiveService;
use App\Services\BackupKeyManager;
use App\Services\BackupMetadataService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class BackupArchiveServiceTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'backup-archive-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        Storage::fake('backups');

        config([
            'backup.disk' => 'backups',
            'backup.key_path' => $this->directory.DIRECTORY_SEPARATOR.'keys'.DIRECTORY_SEPARATOR.'backup.key',
            'uploads.chunk_size' => 16,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_backup_key_is_created_once_with_stable_fingerprint(): void
    {
        $keys = app(BackupKeyManager::class);

        $fingerprint = $keys->fingerprint();
        $keyId = $keys->keyId();

        $this->assertSame(32, strlen($keys->key()));
        $this->assertSame(64, strlen($fingerprint));
        $this->assertSame(16, strlen($keyId));
        $this->assertSame($fingerprint, $keys->fingerprint());
        $this->assertSame($keyId, $keys->keyId());
        $this->assertFileExists($keys->path());
    }

    public function test_generate_key_command_creates_key_and_only_shows_fingerprint(): void
    {
        $this->assertSame(0, Artisan::call('backup:generate-key'));

        $keys = app(BackupKeyManager::class);
        $key = file_get_contents($keys->path());
        $output = Artisan::output();

        $this->assertIsString($key);
        $this->assertSame(32, strlen($key));
        $this->assertStringContainsString('Fingerprint: '.$keys->fingerprint(), $output);
        $this->assertStringNotContainsString($key, $output);
    }

    public function test_generate_key_command_does_not_overwrite_existing_key(): void
    {
        $keys = app(BackupKeyManager::class);
        $keys->create();
        $before = file_get_contents($keys->path());

        $this->assertSame(0, Artisan::call('backup:generate-key'));

        $this->assertSame($before, file_get_contents($keys->path()));
        $this->assertStringContainsString('sudah ada dan tidak ditimpa', Artisan::output());
    }

    public function test_missing_key_outside_local_and_testing_fails_without_creating_key(): void
    {
        $this->app['env'] = 'production';
        $keys = app(BackupKeyManager::class);

        try {
            $keys->key();
            $this->fail('Kunci yang hilang di production seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('backup:generate-key', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($keys->path());
    }

    public function test_archive_extract_without_key_outside_local_and_testing_fails_clearly(): void
    {
        $sqlPath = $this->directory.DIRECTORY_SEPARATOR.'dump.sql';
        file_put_contents($sqlPath, 'SELECT 1;');
        $archivePath = Storage::disk('backups')->path('backup.sql.gz.enc');
        $metadata = app(BackupArchiveService::class)->create($sqlPath, $archivePath);
        $keyPath = (string) config('backup.key_path');

        File::delete($keyPath);
        $this->app['env'] = 'production';

        try {
            app(BackupArchiveService::class)->extract(
                $archivePath,
                $this->directory.DIRECTORY_SEPARATOR.'restored.sql',
                $metadata['key_id'],
                $metadata['content_hmac'],
            );
            $this->fail('Restore tanpa kunci di production seharusnya gagal.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('backup:generate-key', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($keyPath);
        $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'restored.sql');
    }

    public function test_archive_round_trip_gzip_and_encrypts_sql(): void
    {
        $sql = "CREATE TABLE contoh (isi text);\nINSERT INTO contoh VALUES ('unicode é 😀'), (NULL), ('{\"json\":true}');\n";
        $sqlPath = $this->directory.DIRECTORY_SEPARATOR.'dump.sql';
        file_put_contents($sqlPath, $sql);
        $archivePath = Storage::disk('backups')->path('backup.sql.gz.enc');
        $outputPath = $this->directory.DIRECTORY_SEPARATOR.'restored.sql';

        $metadata = app(BackupArchiveService::class)->create($sqlPath, $archivePath);

        $this->assertFileExists($archivePath);
        $this->assertStringStartsWith('FENC', file_get_contents($archivePath));
        $this->assertStringNotContainsString('unicode', file_get_contents($archivePath));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $metadata['key_id']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $metadata['content_hmac']);

        app(BackupArchiveService::class)->extract(
            $archivePath,
            $outputPath,
            $metadata['key_id'],
            $metadata['content_hmac'],
        );

        $this->assertSame($sql, file_get_contents($outputPath));
    }

    public function test_archive_extract_fails_with_changed_key(): void
    {
        $sqlPath = $this->directory.DIRECTORY_SEPARATOR.'dump.sql';
        file_put_contents($sqlPath, 'SELECT 1;');
        $archivePath = Storage::disk('backups')->path('backup.sql.gz.enc');
        $metadata = app(BackupArchiveService::class)->create($sqlPath, $archivePath);

        file_put_contents(config('backup.key_path'), random_bytes(32));

        $this->expectException(RuntimeException::class);

        app(BackupArchiveService::class)->extract(
            $archivePath,
            $this->directory.DIRECTORY_SEPARATOR.'restored.sql',
            $metadata['key_id'],
            $metadata['content_hmac'],
        );
    }

    public function test_metadata_sidecar_round_trip(): void
    {
        $metadata = app(BackupMetadataService::class);
        $payload = [
            'filename' => 'backup.sql.gz.enc',
            'status' => 'success',
            'key_id' => '0123456789abcdef',
        ];

        $metadata->write('backup.sql.gz.enc', $payload);

        $this->assertSame($payload, $metadata->read('backup.sql.gz.enc'));
        $this->assertSame('backup.sql.gz.enc.json', $metadata->path('backup.sql.gz.enc'));

        $metadata->delete('backup.sql.gz.enc');

        $this->assertFalse(Storage::disk('backups')->exists('backup.sql.gz.enc.json'));
    }
}
