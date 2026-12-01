<?php

namespace Tests\Feature;

use App\Models\UploadedFile as UploadedFileRecord;
use App\Services\UploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile as PendingUpload;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'upload-service-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);

        Storage::fake('local');

        config([
            'uploads.keys_path' => $this->directory.DIRECTORY_SEPARATOR.'keys',
            'uploads.disk' => 'local',
            'uploads.directory' => 'uploads',
            'uploads.chunk_size' => 16,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_store_encrypts_file_and_persists_protected_metadata(): void
    {
        $service = app(UploadService::class);
        $plaintext = 'isi rahasia yang tidak boleh terlihat';
        $upload = PendingUpload::fake()->createWithContent('dokumen-rahasia.txt', $plaintext);

        $file = $service->store($upload);

        $path = 'uploads/'.$file->stored_name;

        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertStringNotContainsString($plaintext, Storage::disk('local')->get($path));
        $this->assertStringStartsWith('FENC', Storage::disk('local')->get($path));
        $this->assertStringNotContainsString('dokumen-rahasia.txt', $file->stored_name);
        $this->assertSame(strlen($plaintext), $file->size);
        $this->assertSame('active', $file->status);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $file->key_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $file->content_hmac);

        $raw = DB::table('uploaded_files')->where('id', $file->id)->first();

        $this->assertNotSame('dokumen-rahasia.txt', $raw->original_name);
        $this->assertNotSame($file->stored_name, $raw->stored_name);
        $this->assertSame('dokumen-rahasia.txt', $file->fresh()->original_name);
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.stored']);
    }

    public function test_decrypt_restores_original_content_and_audits_download(): void
    {
        $service = app(UploadService::class);
        $plaintext = 'konten untuk diunduh kembali';
        $file = $service->store(PendingUpload::fake()->createWithContent('unduh.txt', $plaintext));
        $destination = $this->directory.DIRECTORY_SEPARATOR.'downloaded.txt';

        $service->decrypt($file, $destination);

        $this->assertSame($plaintext, file_get_contents($destination));
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.downloaded']);
    }

    public function test_delete_removes_encrypted_file_record_and_audits(): void
    {
        $service = app(UploadService::class);
        $file = $service->store(PendingUpload::fake()->createWithContent('hapus.txt', 'konten'));
        $path = 'uploads/'.$file->stored_name;

        $service->delete($file);

        $this->assertFalse(Storage::disk('local')->exists($path));
        $this->assertDatabaseMissing('uploaded_files', ['id' => $file->id]);
        $this->assertDatabaseHas('activity_log', ['description' => 'upload.deleted']);
    }

    public function test_decrypt_rejects_missing_encrypted_file(): void
    {
        $file = UploadedFileRecord::query()->create([
            'original_name' => 'hilang.txt',
            'stored_name' => 'missing.fenc',
            'key_id' => '0123456789abcdef',
            'mime' => 'text/plain',
            'size' => 1,
            'content_hmac' => str_repeat('a', 64),
            'chunk_count' => 1,
            'status' => 'active',
        ]);

        $this->expectException(\RuntimeException::class);

        app(UploadService::class)->decrypt($file, $this->directory.DIRECTORY_SEPARATOR.'missing.txt');
    }
}
