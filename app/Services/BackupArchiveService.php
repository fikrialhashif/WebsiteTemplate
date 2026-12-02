<?php

namespace App\Services;

use RuntimeException;

class BackupArchiveService
{
    public function __construct(
        private readonly FileEncryptionService $encryption,
        private readonly BackupKeyManager $keys,
    ) {}

    /**
     * @return array{key_id: string, size: int, chunk_count: int, content_hmac: string}
     */
    public function create(string $sqlPath, string $destinationPath): array
    {
        $gzipPath = $destinationPath.'.gz.tmp-'.bin2hex(random_bytes(4));

        try {
            $this->gzip($sqlPath, $gzipPath);

            return $this->encryption->encryptFileWithKey(
                $gzipPath,
                $destinationPath,
                $this->keys->keyId(),
                $this->keys->key(),
            );
        } finally {
            @unlink($gzipPath);
        }
    }

    public function extract(string $archivePath, string $destinationSqlPath, string $keyId, string $contentHmac): void
    {
        $gzipPath = $destinationSqlPath.'.gz.tmp-'.bin2hex(random_bytes(4));

        try {
            $this->encryption->decryptFileWithKey(
                $archivePath,
                $gzipPath,
                $keyId,
                $this->keys->key(),
                $contentHmac,
            );

            $this->gunzip($gzipPath, $destinationSqlPath);
        } finally {
            @unlink($gzipPath);
        }
    }

    private function gzip(string $sourcePath, string $destinationPath): void
    {
        $source = fopen($sourcePath, 'rb');
        $destination = gzopen($destinationPath, 'wb9');

        if ($source === false || $destination === false) {
            throw new RuntimeException('File dump tidak dapat dikompresi.');
        }

        try {
            while (! feof($source)) {
                $chunk = fread($source, 1024 * 1024);

                if ($chunk === false) {
                    throw new RuntimeException('File dump gagal dibaca.');
                }

                if ($chunk !== '' && gzwrite($destination, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('File dump gagal dikompresi.');
                }
            }
        } finally {
            fclose($source);
            gzclose($destination);
        }
    }

    private function gunzip(string $sourcePath, string $destinationPath): void
    {
        $source = gzopen($sourcePath, 'rb');
        $destination = fopen($destinationPath, 'wb');

        if ($source === false || $destination === false) {
            throw new RuntimeException('File dump tidak dapat dibuka.');
        }

        try {
            while (! gzeof($source)) {
                $chunk = gzread($source, 1024 * 1024);

                if ($chunk === false) {
                    throw new RuntimeException('File dump gagal dibaca.');
                }

                if ($chunk !== '' && fwrite($destination, $chunk) !== strlen($chunk)) {
                    throw new RuntimeException('File dump gagal ditulis.');
                }
            }
        } finally {
            gzclose($source);
            fclose($destination);
        }
    }
}
