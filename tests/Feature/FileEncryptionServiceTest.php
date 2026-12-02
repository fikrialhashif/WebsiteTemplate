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
        } catch (RuntimeException) {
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
        } catch (RuntimeException) {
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
        } catch (RuntimeException) {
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
        } catch (RuntimeException) {
            $this->assertFileDoesNotExist($output);
        }
    }

    public function test_file_encrypted_with_fase_5_format_still_decrypts(): void
    {
        $key = str_repeat("\x5a", 32);
        $keyId = '0123456789abcdef';
        $plaintext = 'Fase 5 compatibility: 0123456789abcdefghijklmnop';
        $legacy = $this->encryptWithFase5Format($plaintext, $keyId, $key);
        $encrypted = $this->path('fase-5.fenc');
        $output = $this->path('fase-5-output.txt');

        file_put_contents($encrypted, $legacy['data']);

        $header = substr($legacy['data'], 0, FileEncryptionService::HEADER_SIZE);

        $this->assertSame('FENC', substr($header, 0, 4));
        $this->assertSame(1, ord($header[4]));
        $this->assertSame(16, ord($header[5]));
        $this->assertSame($keyId, substr($header, 6, 16));
        $this->assertSame((int) config('uploads.chunk_size'), unpack('N', substr($header, 22, 4))[1]);
        $this->assertSame(strlen($plaintext), unpack('J', substr($header, 26, 8))[1]);
        $this->assertSame("\x01\x02\x03\x04\x05\x06\x07\x08", substr($header, 34, 8));

        app(FileEncryptionService::class)->decryptFileWithKey(
            $encrypted,
            $output,
            $keyId,
            $key,
            $legacy['content_hmac'],
        );

        $this->assertSame($plaintext, file_get_contents($output));
    }

    /**
     * @return array{data: string, content_hmac: string}
     */
    private function encryptWithFase5Format(string $plaintext, string $keyId, string $key): array
    {
        $chunkSize = (int) config('uploads.chunk_size');
        $tagLength = (int) config('uploads.tag_length');
        $noncePrefix = "\x01\x02\x03\x04\x05\x06\x07\x08";
        $header = pack(
            'a4CCa16NJa8',
            'FENC',
            1,
            16,
            $keyId,
            $chunkSize,
            strlen($plaintext),
            $noncePrefix,
        );
        $hmacKey = hash_hkdf('sha256', $key, 32, 'uploads/content-hmac');
        $hmac = hash_init('sha256', HASH_HMAC, $hmacKey);
        $data = $header;

        hash_update($hmac, $header);

        $remaining = strlen($plaintext);
        $chunkCount = $remaining === 0 ? 1 : intdiv($remaining - 1, $chunkSize) + 1;

        for ($chunkIndex = 0; $chunkIndex < $chunkCount; $chunkIndex++) {
            $length = min($chunkSize, $remaining);
            $chunk = $length > 0 ? substr($plaintext, $chunkIndex * $chunkSize, $length) : '';
            $final = $remaining === $length;
            $nonce = $noncePrefix.pack('N', $chunkIndex);
            $aad = $header.pack('N', $chunkIndex).($final ? "\x01" : "\x00");
            $tag = '';
            $ciphertext = openssl_encrypt(
                $chunk,
                'aes-256-gcm',
                $key,
                OPENSSL_RAW_DATA,
                $nonce,
                $tag,
                $aad,
                $tagLength,
            );

            if ($ciphertext === false) {
                throw new RuntimeException('Gagal membuat fixture Fase 5.');
            }

            $payload = $ciphertext.$tag;
            $data .= $payload;
            hash_update($hmac, $payload);
            $remaining -= $length;
        }

        return ['data' => $data, 'content_hmac' => hash_final($hmac)];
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
