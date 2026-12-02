<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

class HeartbeatService
{
    /**
     * @return array<string, mixed>
     */
    public function beat(string $source): array
    {
        $this->assertSource($source);

        $path = $this->path();
        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Direktori heartbeat tidak dapat dibuat.');
        }

        $handle = fopen($path, 'c+b');

        if ($handle === false) {
            throw new RuntimeException('Heartbeat tidak dapat dibuka.');
        }

        try {
            if (! flock($handle, LOCK_EX)) {
                throw new RuntimeException('Heartbeat sedang digunakan.');
            }

            rewind($handle);
            $current = json_decode((string) stream_get_contents($handle), true);
            $current = is_array($current) ? $current : [];

            $heartbeat = [
                'at' => now()->toIso8601String(),
                'pid' => getmypid(),
            ];

            $current[$source] = $heartbeat;

            $json = json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            rewind($handle);

            if (! ftruncate($handle, 0) || fwrite($handle, $json) !== strlen($json) || ! fflush($handle)) {
                throw new RuntimeException('Heartbeat tidak dapat disimpan.');
            }

            @chmod($path, 0600);

            return $heartbeat;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return array{fresh: bool, stale: bool, last_seen: ?Carbon, age_seconds: ?int}
     */
    public function status(string $source): array
    {
        $this->assertSource($source);
        $data = $this->read();
        $lastSeen = $data[$source]['at'] ?? null;

        if (! is_string($lastSeen)) {
            return [
                'fresh' => false,
                'stale' => true,
                'last_seen' => null,
                'age_seconds' => null,
            ];
        }

        try {
            $lastSeen = Carbon::parse($lastSeen);
        } catch (\Throwable) {
            return [
                'fresh' => false,
                'stale' => true,
                'last_seen' => null,
                'age_seconds' => null,
            ];
        }

        $age = max(0, now()->timestamp - $lastSeen->timestamp);
        $fresh = $age <= max(1, (int) config('heartbeat.stale_minutes')) * 60;

        return [
            'fresh' => $fresh,
            'stale' => ! $fresh,
            'last_seen' => $lastSeen,
            'age_seconds' => $age,
        ];
    }

    /**
     * @return array<string, array{fresh: bool, stale: bool, last_seen: ?Carbon, age_seconds: ?int}>
     */
    public function snapshot(): array
    {
        $snapshot = [];

        foreach ((array) config('heartbeat.sources', []) as $source) {
            $snapshot[(string) $source] = $this->status((string) $source);
        }

        return $snapshot;
    }

    public function path(): string
    {
        return (string) config('heartbeat.path');
    }

    /**
     * @return array<string, mixed>
     */
    private function read(): array
    {
        if (! is_file($this->path())) {
            return [];
        }

        $data = json_decode((string) file_get_contents($this->path()), true);

        return is_array($data) ? $data : [];
    }

    private function assertSource(string $source): void
    {
        if (! in_array($source, (array) config('heartbeat.sources', []), true)) {
            throw new InvalidArgumentException('Sumber heartbeat tidak valid.');
        }
    }
}
