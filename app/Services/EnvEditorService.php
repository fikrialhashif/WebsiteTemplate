<?php

namespace App\Services;

use App\Models\User;
use App\Support\EnvAuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class EnvEditorService
{
    public function __construct(
        private readonly EnvFileService $env,
        private readonly EnvBackupService $backups,
        private readonly EnvPendingManager $pending,
        private readonly EnvReloadService $reload,
        private readonly DatabaseConnectionTester $database,
        private readonly SmtpConnectionTester $smtp,
        private readonly EnvAuditLogger $audit,
    ) {}

    /**
     * @return array<string, string>
     */
    public function values(): array
    {
        $values = $this->env->values();
        $result = [];

        foreach (array_merge($this->env->allowedKeys(), $this->env->lockedKeys()) as $key) {
            $value = $values[$key] ?? '';

            if (in_array($key, config('env_editor.secret', []), true)) {
                $value = '';
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $deleteKeys
     * @return array{changed_keys: list<string>, warnings: list<string>, reload_warning: ?string}
     */
    public function save(array $input, string $expectedHash, User $user, array $deleteKeys = [], bool $allowEmptyDatabase = false): array
    {
        if ($this->pending->exists()) {
            throw new RuntimeException('Selesaikan atau batalkan perubahan .env yang masih tertunda terlebih dahulu.');
        }

        if (! hash_equals($this->env->hash(), $expectedHash)) {
            throw new RuntimeException('Berkas .env telah berubah. Muat ulang halaman.');
        }

        $current = $this->env->values();
        $changes = $this->changes($input, $current, $deleteKeys);
        $warnings = $this->warnings($current, $changes);
        $changedKeys = $this->changedKeys($current, $changes);

        if ($changedKeys === []) {
            throw new InvalidArgumentException('Tidak ada perubahan .env.');
        }

        $candidate = $current;

        foreach ($changes as $key => $value) {
            if ($value === null) {
                unset($candidate[$key]);
            } else {
                $candidate[$key] = $value;
            }
        }

        if (array_intersect($changedKeys, $this->databaseKeys()) !== []) {
            $result = $this->database->test($candidate, (string) config('database.default'), $allowEmptyDatabase);

            if (! $result['ok']) {
                throw new RuntimeException($result['message']);
            }
        }

        if (array_intersect($changedKeys, $this->mailKeys()) !== []) {
            $result = $this->smtp->test($candidate);

            if (! $result['ok']) {
                throw new RuntimeException($result['message']);
            }
        }

        $backup = $this->backups->create('pre-change', $user->id);

        try {
            $written = $this->env->update($changes, $expectedHash);
            $this->pending->create([
                'id' => (string) Str::uuid(),
                'user_id' => $user->id,
                'environment' => app()->environment(),
                'before_backup' => $backup['filename'],
                'changed_keys' => $written,
                'expires_at' => now()
                    ->addMinutes((int) config('env_editor.pending_ttl_minutes'))
                    ->toIso8601String(),
            ]);
        } catch (Throwable $exception) {
            try {
                $this->backups->restore($backup['filename'], true);
            } catch (Throwable) {
                // Keep the original failure; the backup remains on disk for manual recovery.
            }

            $this->pending->clear();

            throw $exception;
        }

        $reload = $this->reload->reload();

        $this->audit->log('env.updated', [
            'changed_keys' => $written,
            'backup' => $backup['filename'],
        ], $user->id, database: true);

        return [
            'changed_keys' => $written,
            'warnings' => $warnings,
            'reload_warning' => $reload['warning'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function confirm(User $user): array
    {
        $pending = $this->pending->get();

        if ((int) ($pending['user_id'] ?? 0) !== $user->id) {
            throw new RuntimeException('Konfirmasi harus dilakukan oleh pengguna yang menyimpan perubahan.');
        }

        if ($this->pending->isExpired()) {
            throw new RuntimeException('Perubahan .env sudah kedaluwarsa. Jalankan pembatalan.');
        }

        $filename = (string) ($pending['before_backup'] ?? '');
        $metadata = $this->backups->markLastKnownGood($filename);
        $this->pending->clear();

        $this->audit->log('env.confirmed', [
            'backup' => $filename,
            'changed_keys' => $pending['changed_keys'] ?? [],
        ], $user->id, database: true);

        return $metadata;
    }

    /**
     * @return array<string, mixed>
     */
    public function rollback(User $user): array
    {
        $pending = $this->pending->get();
        $filename = (string) ($pending['before_backup'] ?? '');

        if ((int) ($pending['user_id'] ?? 0) !== $user->id) {
            throw new RuntimeException('Pembatalan harus dilakukan oleh pengguna yang menyimpan perubahan.');
        }

        $this->backups->restore($filename, true);
        $this->pending->clear();
        $this->reload->reload();

        $this->audit->log('env.rolled_back', [
            'filename' => $filename,
            'changed_keys' => $pending['changed_keys'] ?? [],
            'reason' => 'manual',
        ], $user->id, database: true);

        return $pending;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function pendingSummary(): ?array
    {
        if (! $this->pending->exists()) {
            return null;
        }

        $pending = $this->pending->get();

        return [
            'changed_keys' => $pending['changed_keys'] ?? [],
            'expires_at' => isset($pending['expires_at']) ? Carbon::parse($pending['expires_at']) : null,
            'user_id' => $pending['user_id'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $current
     * @param  list<string>  $deleteKeys
     * @return array<string, string|null>
     */
    private function changes(array $input, array $current, array $deleteKeys): array
    {
        foreach ($deleteKeys as $key) {
            if (! $this->env->isAllowed($key)) {
                throw new InvalidArgumentException("Kunci {$key} tidak boleh dihapus melalui editor.");
            }
        }

        $changes = [];
        $secrets = array_values(config('env_editor.secret', []));

        foreach ($this->env->allowedKeys() as $key) {
            if (in_array($key, $deleteKeys, true)) {
                $changes[$key] = null;

                continue;
            }

            if (! array_key_exists($key, $input)) {
                continue;
            }

            $value = is_scalar($input[$key]) ? (string) $input[$key] : '';

            if (in_array($key, $secrets, true) && $value === '') {
                continue;
            }

            if ($value === '') {
                // Kolom kosong untuk kunci yang belum ada tidak ditulis; untuk kunci opsional yang sudah ada,
                // baris dihapus (KEY="" membuat Laravel memakai string kosong, bukan null).
                if (! array_key_exists($key, $current)) {
                    continue;
                }

                if (in_array($key, (array) config('env_editor.blank_removes', []), true)) {
                    $changes[$key] = null;

                    continue;
                }
            }

            $changes[$key] = $value;
        }

        return $changes;
    }

    /**
     * @param  array<string, string>  $current
     * @param  array<string, string|null>  $changes
     * @return list<string>
     */
    private function changedKeys(array $current, array $changes): array
    {
        $changed = [];

        foreach ($changes as $key => $value) {
            if (($current[$key] ?? null) !== $value) {
                $changed[] = $key;
            }
        }

        return $changed;
    }

    /**
     * @param  array<string, string>  $current
     * @param  array<string, string|null>  $changes
     * @return list<string>
     */
    private function warnings(array $current, array $changes): array
    {
        $warnings = [];

        if (app()->environment('production') && $this->truthy($changes['APP_DEBUG'] ?? $current['APP_DEBUG'] ?? false)) {
            throw new RuntimeException('APP_DEBUG tidak boleh aktif di production.');
        }

        if (isset($changes['APP_URL']) && $changes['APP_URL'] !== ($current['APP_URL'] ?? null)) {
            $warnings[] = 'APP_URL berubah. Pastikan DNS, HTTPS, dan konfigurasi reverse proxy sudah siap.';
        }

        return $warnings;
    }

    private function truthy(mixed $value): bool
    {
        return in_array(strtolower((string) $value), ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * @return list<string>
     */
    private function databaseKeys(): array
    {
        return ['DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'];
    }

    /**
     * @return list<string>
     */
    private function mailKeys(): array
    {
        return [
            'MAIL_MAILER',
            'MAIL_SCHEME',
            'MAIL_URL',
            'MAIL_HOST',
            'MAIL_PORT',
            'MAIL_USERNAME',
            'MAIL_PASSWORD',
            'MAIL_FROM_ADDRESS',
            'MAIL_FROM_NAME',
            'MAIL_EHLO_DOMAIN',
            'MAIL_SENDMAIL_PATH',
            'MAIL_LOG_CHANNEL',
        ];
    }
}
