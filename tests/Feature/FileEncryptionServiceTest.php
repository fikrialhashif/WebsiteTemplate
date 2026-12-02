<?php

namespace Tests\Feature;

use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class FileEncryptionServiceTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'upload-encryption-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);

        config([
            'uploads.keys_path' => $this->directory.DIRECTORY_SEPARATOR.'keys',
            'uploads.chunk_size' => 16,
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_file_round_trip_preserves_content_and_records_integrity(): void
    {
        $service = app(FileEncryptionService::class);
        $plaintext = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $source = $this->write('source.txt', $plaintext);
        $encrypted = $this->path('encrypted.fenc');
        $output = $this->path('output.txt');

        $metadata = $service->encryptFile($source, $encrypted);

        $this->assertSame($plaintext, file_get_contents($source));
        $this->assertSame(36, $metadata['size']);
        $this->assertSame(3, $metadata['chunk_count']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $metadata['key_id']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $metadata['content_hmac']);
        $this->assertSame('FENC', substr(file_get_contents($encrypted), 0, 4));
        $this->assertStringNotContainsString($plaintext, file_get_contents($encrypted));

        $service->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);

        $this->assertSame($plaintext, file_get_contents($output));
    }

    public function test_empty_file_round_trip(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('empty.txt', '');
        $encrypted = $this->path('empty.fenc');
        $output = $this->path('empty-output.txt');

        $metadata = $service->encryptFile($source, $encrypted);

        $this->assertSame(0, $metadata['size']);
        $this->assertSame(1, $metadata['chunk_count']);

        $service->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);

        $this->assertSame('', file_get_contents($output));
    }

    public function test_reordered_chunks_fail_verification(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('reorder.txt', str_repeat('a', 48));
        $encrypted = $this->path('reorder.fenc');
        $output = $this->path('reorder-output.txt');
        $metadata = $service->encryptFile($source, $encrypted);

        $data = file_get_contents($encrypted);
        $payloadSize = 16 + (int) config('uploads.tag_length');
        $first = substr($data, FileEncryptionService::HEADER_SIZE, $payloadSize);
        $second = substr($data, FileEncryptionService::HEADER_SIZE + $payloadSize, $payloadSize);
        $tampered = substr($data, 0, FileEncryptionService::HEADER_SIZE)
            .$second
            .$first
            .substr($data, FileEncryptionService::HEADER_SIZE + $payloadSize * 2);
        file_put_contents($encrypted, $tampered);

        try {
            $service->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);
            $this->fail('Chunk yang ditukar seharusnya gagal diverifikasi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('gagal diverifikasi', $e->getMessage());
            $this->assertNoTemporaryFiles();
            $this->assertFileDoesNotExist($output);
        }
    }

    public function test_truncated_file_fails_verification(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('truncated.txt', str_repeat('b', 48));
        $encrypted = $this->path('truncated.fenc');
        $output = $this->path('truncated-output.txt');
        $metadata = $service->encryptFile($source, $encrypted);

        file_put_contents($encrypted, substr(file_get_contents($encrypted), 0, -5));

        try {
            $service->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);
            $this->fail('File terpotong seharusnya gagal diverifikasi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('terpotong', $e->getMessage());
            $this->assertNoTemporaryFiles();
            $this->assertFileDoesNotExist($output);
        }
    }

    public function test_wrong_content_hmac_fails_verification(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('hmac.txt', str_repeat('d', 32));
        $encrypted = $this->path('hmac.fenc');
        $output = $this->path('hmac-output.txt');
        $metadata = $service->encryptFile($source, $encrypted);

        try {
            $service->decryptFile($encrypted, $output, $metadata['key_id'], str_repeat('0', 64));
            $this->fail('HMAC yang salah seharusnya gagal diverifikasi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HMAC upload tidak cocok', $e->getMessage());
            $this->assertNoTemporaryFiles();
            $this->assertFileDoesNotExist($output);
        }
    }

    public function test_tampered_header_fails_verification(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('header.txt', str_repeat('c', 32));
        $encrypted = $this->path('header.fenc');
        $output = $this->path('header-output.txt');
        $metadata = $service->encryptFile($source, $encrypted);

        $data = file_get_contents($encrypted);
        $data[25] = chr(ord($data[25]) ^ 0x01);
        file_put_contents($encrypted, $data);

        try {
            $service->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);
            $this->fail('Header yang diubah seharusnya gagal diverifikasi.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('gagal diverifikasi', $e->getMessage());
            $this->assertNoTemporaryFiles();
            $this->assertFileDoesNotExist($output);
        }
    }

    public function test_flipped_ciphertext_bit_fails_gcm_verification(): void
    {
        [$encrypted, $output, $metadata] = $this->encrypted('flip', str_repeat('e', 40));

        $data = file_get_contents($encrypted);
        $data[FileEncryptionService::HEADER_SIZE + 3] = chr(ord($data[FileEncryptionService::HEADER_SIZE + 3]) ^ 0x01);
        file_put_contents($encrypted, $data);

        $this->assertDecryptFails('gagal diverifikasi', $encrypted, $output, $metadata);
    }

    public function test_dropping_whole_last_chunk_is_detected(): void
    {
        [$encrypted, $output, $metadata] = $this->encrypted('droplast', str_repeat('f', 48));

        $payloadSize = 16 + (int) config('uploads.tag_length');
        file_put_contents($encrypted, substr(file_get_contents($encrypted), 0, -$payloadSize));

        $this->assertDecryptFails('terpotong', $encrypted, $output, $metadata);
    }

    public function test_trailing_data_is_rejected(): void
    {
        [$encrypted, $output, $metadata] = $this->encrypted('trailing', str_repeat('g', 32));

        file_put_contents($encrypted, 'x', FILE_APPEND);

        $this->assertDecryptFails('berlebih', $encrypted, $output, $metadata);
    }

    public function test_every_encryption_uses_a_fresh_nonce_prefix(): void
    {
        $service = app(FileEncryptionService::class);
        $source = $this->write('nonce.txt', str_repeat('h', 32));
        $prefixes = [];

        foreach (range(1, 5) as $i) {
            $service->encryptFile($source, $this->path("nonce-$i.fenc"));
            $prefixes[] = substr(file_get_contents($this->path("nonce-$i.fenc")), 34, 8);
        }

        $this->assertCount(5, array_unique($prefixes));
    }

    public function test_real_fase_5_fixture_decrypts_with_same_content(): void
    {
        $directory = base_path('tests/Fixtures/upload-fase5');
        $metadata = json_decode(file_get_contents($directory.'/metadata.json'), true, flags: JSON_THROW_ON_ERROR);
        $key = hex2bin(trim(file_get_contents($directory.'/test-key.hex')));
        $encrypted = $directory.'/plaintext.txt.fenc';
        $output = $this->path('fase-5-output.txt');

        $this->assertIsString($key);
        $this->assertSame(32, strlen($key));
        $this->assertFileExists($encrypted);

        $header = substr(file_get_contents($encrypted), 0, FileEncryptionService::HEADER_SIZE);

        $this->assertSame('FENC', substr($header, 0, 4));
        $this->assertSame(1, ord($header[4]));
        $this->assertSame(16, ord($header[5]));
        $this->assertSame($metadata['key_id'], substr($header, 6, 16));
        $this->assertSame($metadata['size'], unpack('J', substr($header, 26, 8))[1]);

        app(FileEncryptionService::class)->decryptFileWithKey(
            $encrypted,
            $output,
            $metadata['key_id'],
            $key,
            $metadata['content_hmac'],
        );

        $this->assertSame(
            file_get_contents($directory.'/plaintext.txt'),
            file_get_contents($output),
        );
    }

    /**
     * @return array{0: string, 1: string, 2: array<string, mixed>}
     */
    private function encrypted(string $name, string $plaintext): array
    {
        $encrypted = $this->path("$name.fenc");
        $metadata = app(FileEncryptionService::class)->encryptFile($this->write("$name.txt", $plaintext), $encrypted);

        return [$encrypted, $this->path("$name-output.txt"), $metadata];
    }

    private function assertDecryptFails(string $message, string $encrypted, string $output, array $metadata): void
    {
        try {
            app(FileEncryptionService::class)->decryptFile($encrypted, $output, $metadata['key_id'], $metadata['content_hmac']);
            $this->fail('Dekripsi seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
            $this->assertFileDoesNotExist($output);
            $this->assertNoTemporaryFiles();
        }
    }

    private function assertNoTemporaryFiles(): void
    {
        $this->assertSame([], glob($this->directory.DIRECTORY_SEPARATOR.'*.tmp-*') ?: []);
    }

    private function path(string $name): string
    {
        return $this->directory.DIRECTORY_SEPARATOR.$name;
    }

    private function write(string $name, string $content): string
    {
        $path = $this->path($name);
        file_put_contents($path, $content);

        return $path;
    }
}
