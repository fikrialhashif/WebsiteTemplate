<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class FileEncryptionService
{
    public const HEADER_SIZE = 42;

    private const MAX_CHUNK_SIZE = 16 * 1024 * 1024;

    public function __construct(private readonly UploadKeyManager $keys) {}

    /**
     * @return array{key_id: string, size: int, chunk_count: int, content_hmac: string}
     */
    public function encryptFile(string $sourcePath, string $destinationPath): array
    {
        $keyId = $this->keys->activeKeyId();

        return $this->encryptFileWithKey($sourcePath, $destinationPath, $keyId, $this->keys->key($keyId));
    }

    /**
     * @return array{key_id: string, size: int, chunk_count: int, content_hmac: string}
     */
    public function encryptFileWithKey(string $sourcePath, string $destinationPath, string $keyId, string $key): array
    {
        if (! preg_match('/^[a-f0-9]{16}$/', $keyId) || strlen($key) !== 32) {
            throw new RuntimeException('Kunci enkripsi tidak valid.');
        }

        $sourceSize = filesize($sourcePath);

        if ($sourceSize === false) {
            throw new RuntimeException('File upload tidak ditemukan.');
        }

        $chunkSize = (int) config('uploads.chunk_size');
        $tagLength = (int) config('uploads.tag_length');
        $noncePrefix = random_bytes((int) config('uploads.nonce_prefix_size'));
        $header = $this->header($keyId, $chunkSize, $sourceSize, $noncePrefix);
        $hmacKey = hash_hkdf('sha256', $key, 32, 'uploads/content-hmac');
        $hmac = hash_init('sha256', HASH_HMAC, $hmacKey);

        hash_update($hmac, $header);

        $source = fopen($sourcePath, 'rb');

        if ($source === false) {
            throw new RuntimeException('File upload tidak dapat dibuka.');
        }

        $destination = fopen($destinationPath, 'wb');

        if ($destination === false) {
            fclose($source);

            throw new RuntimeException('File upload tidak dapat dibuka.');
        }

        try {
            if (fwrite($destination, $header) !== self::HEADER_SIZE) {
                throw new RuntimeException('Header upload tidak dapat ditulis.');
            }

            $remaining = $sourceSize;
            $chunkIndex = 0;
            $chunkCount = $sourceSize === 0 ? 1 : intdiv($sourceSize - 1, $chunkSize) + 1;

            do {
                $length = min($chunkSize, $remaining);
                $plaintext = $length > 0 ? $this->readExact($source, $length) : '';
                $final = $remaining === $length;
                $nonce = $noncePrefix.pack('N', $chunkIndex);
                $aad = $header.pack('N', $chunkIndex).($final ? "\x01" : "\x00");
                $tag = '';

                $ciphertext = openssl_encrypt(
                    $plaintext,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $nonce,
                    $tag,
                    $aad,
                    $tagLength,
                );

                if ($ciphertext === false) {
                    throw new RuntimeException('File upload gagal dienkripsi.');
                }

                $payload = $ciphertext.$tag;

                if (fwrite($destination, $payload) !== strlen($payload)) {
                    throw new RuntimeException('File upload gagal disimpan.');
                }

                hash_update($hmac, $payload);

                $remaining -= $length;
                $chunkIndex++;
            } while (! $final);

            return [
                'key_id' => $keyId,
                'size' => $sourceSize,
                'chunk_count' => $chunkCount,
                'content_hmac' => hash_final($hmac),
            ];
        } catch (Throwable $exception) {
            fclose($source);
            fclose($destination);
            $source = null;
            $destination = null;
            @unlink($destinationPath);

            throw $exception;
        } finally {
            if (is_resource($source)) {
                fclose($source);
            }

            if (is_resource($destination)) {
                fclose($destination);
            }
        }
    }

    public function decryptFile(string $sourcePath, string $destinationPath, string $keyId, string $expectedHmac): void
    {
        $this->decryptFileWithKey($sourcePath, $destinationPath, $keyId, $this->keys->key($keyId), $expectedHmac);
    }

    public function decryptFileWithKey(string $sourcePath, string $destinationPath, string $keyId, string $key, string $expectedHmac): void
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $expectedHmac) || strlen($key) !== 32) {
            throw new RuntimeException('HMAC upload tidak valid.');
        }

        $source = fopen($sourcePath, 'rb');

        if ($source === false) {
            throw new RuntimeException('File upload tidak dapat dibuka.');
        }

        $temporaryPath = $destinationPath.'.tmp-'.bin2hex(random_bytes(4));
        $destination = null;

        try {
            $header = $this->readExact($source, self::HEADER_SIZE);
            $parsed = $this->parseHeader($header);

            if (! hash_equals($parsed['key_id'], $keyId)) {
                throw new RuntimeException('Kunci upload tidak cocok.');
            }

            $hmacKey = hash_hkdf('sha256', $key, 32, 'uploads/content-hmac');
            $hmac = hash_init('sha256', HASH_HMAC, $hmacKey);
            $noncePrefix = $parsed['nonce_prefix'];
            $tagLength = (int) config('uploads.tag_length');
            $chunkSize = $parsed['chunk_size'];
            $originalSize = $parsed['original_size'];
            $chunkCount = $originalSize === 0 ? 1 : intdiv($originalSize - 1, $chunkSize) + 1;

            hash_update($hmac, $header);

            $destination = fopen($temporaryPath, 'wb');

            if ($destination === false) {
                throw new RuntimeException('File hasil dekripsi tidak dapat dibuat.');
            }

            $remaining = $originalSize;

            for ($chunkIndex = 0; $chunkIndex < $chunkCount; $chunkIndex++) {
                $length = min($chunkSize, $remaining);
                $final = $remaining === $length;
                $payload = $this->readExact($source, $length + $tagLength);
                $tag = substr($payload, -$tagLength);
                $ciphertext = substr($payload, 0, -$tagLength);
                $nonce = $noncePrefix.pack('N', $chunkIndex);
                $aad = $header.pack('N', $chunkIndex).($final ? "\x01" : "\x00");

                $plaintext = openssl_decrypt(
                    $ciphertext,
                    'aes-256-gcm',
                    $key,
                    OPENSSL_RAW_DATA,
                    $nonce,
                    $tag,
                    $aad,
                );

                if ($plaintext === false) {
                    throw new RuntimeException('File upload gagal diverifikasi.');
                }

                if (fwrite($destination, $plaintext) !== strlen($plaintext)) {
                    throw new RuntimeException('File upload gagal didekripsi.');
                }

                hash_update($hmac, $payload);
                $remaining -= $length;
            }

            if (fread($source, 1) !== '') {
                throw new RuntimeException('File upload memiliki data berlebih.');
            }

            if (! hash_equals($expectedHmac, hash_final($hmac))) {
                throw new RuntimeException('HMAC upload tidak cocok.');
            }

            fclose($destination);
            $destination = null;

            if (! rename($temporaryPath, $destinationPath)) {
                throw new RuntimeException('File hasil dekripsi tidak dapat disimpan.');
            }
        } catch (Throwable $exception) {
            if (is_resource($destination)) {
                fclose($destination);
            }

            @unlink($temporaryPath);

            throw $exception;
        } finally {
            fclose($source);
        }
    }

    /**
     * @return array{key_id: string, chunk_size: int, original_size: int, nonce_prefix: string}
     */
    private function parseHeader(string $header): array
    {
        $parsed = unpack(
            'a4magic/Cversion/Ckey_id_length/a16key_id/Nchunk_size/Joriginal_size/a8nonce_prefix',
            $header,
        );

        if ($parsed === false || $parsed['magic'] !== config('uploads.header_magic')) {
            throw new RuntimeException('Header upload tidak valid.');
        }

        if ($parsed['version'] !== config('uploads.version') || $parsed['key_id_length'] !== 16) {
            throw new RuntimeException('Versi header upload tidak didukung.');
        }

        if (! preg_match('/^[a-f0-9]{16}$/', $parsed['key_id'])) {
            throw new RuntimeException('ID kunci upload tidak valid.');
        }

        if ($parsed['chunk_size'] < 1 || $parsed['chunk_size'] > self::MAX_CHUNK_SIZE) {
            throw new RuntimeException('Ukuran chunk upload tidak valid.');
        }

        if ($parsed['original_size'] < 0) {
            throw new RuntimeException('Ukuran file upload tidak valid.');
        }

        return $parsed;
    }

    private function header(string $keyId, int $chunkSize, int $originalSize, string $noncePrefix): string
    {
        return pack(
            'a4CCa16NJa8',
            config('uploads.header_magic'),
            config('uploads.version'),
            strlen($keyId),
            $keyId,
            $chunkSize,
            $originalSize,
            $noncePrefix,
        );
    }

    /**
     * @param  resource  $handle
     */
    private function readExact($handle, int $length): string
    {
        $data = '';

        while (strlen($data) < $length) {
            $chunk = fread($handle, $length - strlen($data));

            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('File upload terpotong.');
            }

            $data .= $chunk;
        }

        return $data;
    }
}
