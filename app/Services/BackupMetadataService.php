<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;

class BackupMetadataService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function write(string $filename, array $metadata): void
    {
        try {
            $json = json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Metadata backup tidak dapat dibuat.', 0, $exception);
        }

        if (! Storage::disk(config('backup.disk'))->put($this->path($filename), $json)) {
            throw new RuntimeException('Metadata backup tidak dapat disimpan.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function read(string $filename): array
    {
        $json = Storage::disk(config('backup.disk'))->get($this->path($filename));

        if ($json === null) {
            throw new RuntimeException('Metadata backup tidak ditemukan.');
        }

        try {
            $metadata = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('Metadata backup tidak valid.', 0, $exception);
        }

        if (! is_array($metadata)) {
            throw new RuntimeException('Metadata backup tidak valid.');
        }

        return $metadata;
    }

    public function delete(string $filename): void
    {
        Storage::disk(config('backup.disk'))->delete($this->path($filename));
    }

    public function path(string $filename): string
    {
        return $filename.'.json';
    }
}
