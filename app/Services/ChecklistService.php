<?php

namespace App\Services;

use App\Enums\RoleSlug;
use App\Models\Backup;
use App\Models\ChecklistRun;
use App\Models\ChecklistState;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class ChecklistService
{
    public function __construct(
        private readonly HeartbeatService $heartbeat,
        private readonly BackupKeyManager $backupKeys,
        private readonly EnvKeyManager $envKeys,
    ) {}

    public function run(?User $user = null): ChecklistRun
    {
        $results = [];
        $informational = in_array(app()->environment(), ['local', 'testing'], true);

        $results[] = $this->result('server.php', 'Versi PHP', 'Server',
            version_compare(PHP_VERSION, (string) config('checklist.php_min_version'), '>=')
                ? 'pass' : 'fail',
            'PHP '.PHP_VERSION);

        $missingExtensions = array_values(array_filter(
            (array) config('checklist.required_php_extensions', []),
            fn (string $extension): bool => ! extension_loaded($extension),
        ));

        $results[] = $this->result('server.extensions', 'Ekstensi PHP wajib', 'Server',
            $missingExtensions === [] ? 'pass' : 'fail',
            $missingExtensions === [] ? 'Semua ekstensi tersedia.' : 'Hilang: '.implode(', ', $missingExtensions));

        $writable = $this->writablePaths();

        $results[] = $this->result('server.storage', 'Direktori dapat ditulis', 'Server',
            $writable === [] ? 'pass' : 'fail',
            $writable === [] ? 'storage dan bootstrap/cache dapat ditulis.' : 'Tidak dapat ditulis: '.implode(', ', $writable));

        $brandingPath = Storage::disk('branding')->path('');
        $brandingWritable = is_dir($brandingPath) && is_writable($brandingPath);

        $results[] = $this->result('server.branding', 'Direktori logo', 'Server',
            $brandingWritable ? 'pass' : 'fail',
            $brandingWritable ? 'public/branding tersedia dan dapat ditulis.' : 'public/branding tidak tersedia atau tidak dapat ditulis.');

        $webp = function_exists('imagewebp');

        $results[] = $this->result('server.webp', 'Dukungan WebP', 'Server',
            $webp ? 'pass' : 'warning',
            $webp ? 'imagewebp tersedia.' : 'imagewebp tidak tersedia; logo memakai fallback PNG.');

        $debug = (bool) config('app.debug');
        $debugStatus = app()->environment('production') ? ($debug ? 'fail' : 'pass') : ($debug ? 'warning' : 'pass');

        $results[] = $this->result('security.debug', 'APP_DEBUG', 'Keamanan',
            $debugStatus, $debug ? 'Aktif' : 'Nonaktif');

        $results[] = $this->result('security.app_key', 'APP_KEY', 'Keamanan',
            config('app.key') ? 'pass' : 'fail',
            config('app.key') ? 'Tersedia' : 'Belum diatur');

        $appUrl = (string) config('app.url');
        $urlStatus = 'pass';
        $urlMessage = $appUrl;

        if (app()->environment('production')) {
            $urlStatus = str_starts_with($appUrl, 'https://') ? 'pass' : 'warning';
            $urlMessage = $urlStatus === 'pass' ? $appUrl : 'APP_URL production sebaiknya menggunakan HTTPS.';
        }

        $results[] = $this->result('security.app_url', 'APP_URL', 'Keamanan', $urlStatus, $urlMessage);

        $twoFactor = $this->twoFactorCheck();
        $results[] = $this->result('security.two_factor', '2FA superadmin', 'Keamanan', $twoFactor['status'], $twoFactor['message']);

        $defaultEmail = (string) config('checklist.default_superadmin_email');
        $defaultEmailExists = User::query()->where('email', $defaultEmail)->exists();

        $results[] = $this->result('security.default_email', 'Email superadmin bawaan', 'Keamanan',
            $defaultEmailExists ? 'warning' : 'pass',
            $defaultEmailExists ? 'Email seeder bawaan masih digunakan.' : 'Email bawaan tidak ditemukan.');

        $mustChange = User::query()
            ->where('is_active', true)
            ->where('must_change_password', true)
            ->whereHas('role', fn ($query) => $query->where('slug', RoleSlug::SuperAdmin->value))
            ->exists();

        $results[] = $this->result('security.initial_password', 'Kata sandi awal superadmin', 'Keamanan',
            $mustChange ? 'warning' : 'pass',
            $mustChange ? 'Masih ada superadmin aktif yang harus mengganti kata sandi.' : 'Tidak ada kata sandi awal yang tertunda.');

        $results[] = $this->databaseCheck();

        $lastBackup = Backup::query()->where('status', 'success')->latest('created_at')->first();
        $staleDays = max(1, (int) config('backup.dashboard_stale_days', 2));

        if ($lastBackup === null) {
            $results[] = $this->result('data.backup', 'Cadangan basis data terbaru', 'Data & Cadangan', 'fail', 'Belum ada cadangan berhasil.');
        } else {
            $ageDays = max(0, now()->timestamp - $lastBackup->created_at->timestamp) / 86400;
            $results[] = $this->result('data.backup', 'Cadangan basis data terbaru', 'Data & Cadangan',
                $ageDays > $staleDays ? 'warning' : 'pass',
                'Cadangan terakhir '.$lastBackup->created_at->diffForHumans().' ('.$lastBackup->filename.').');
        }

        $results[] = $this->result('data.backup_key', 'Kunci cadangan basis data', 'Data & Cadangan',
            is_file($this->backupKeys->path()) ? 'pass' : 'fail',
            is_file($this->backupKeys->path()) ? 'Kunci tersedia.' : 'Jalankan backup:generate-key.');

        $results[] = $this->result('data.env_backup_key', 'Kunci cadangan .env', 'Data & Cadangan',
            is_file($this->envKeys->path()) ? 'pass' : 'fail',
            is_file($this->envKeys->path()) ? 'Kunci tersedia.' : 'Jalankan env-key:generate.');

        foreach (['scheduler', 'queue'] as $source) {
            $status = $this->heartbeat->status($source);
            $key = 'ops.'.$source;
            $label = $source === 'scheduler' ? 'Detak penjadwal' : 'Detak antrean';

            $results[] = $this->result($key, $label, 'Operasional',
                $status['fresh'] ? 'pass' : ($informational ? 'warning' : 'fail'),
                $status['fresh']
                    ? 'Terakhir '.$status['last_seen']?->diffForHumans()
                    : 'Belum ada detak segar. Jalankan penjadwal dan pekerja antrean.');
        }

        $queueDriver = (string) config('queue.default');
        $results[] = $this->result('ops.queue_driver', 'Driver antrean', 'Operasional',
            $queueDriver === 'sync' && ! $informational ? 'warning' : 'pass',
            'Driver: '.$queueDriver);

        if (! $informational) {
            foreach ($this->urlChecks() as $check) {
                $results[] = $check;
            }
        }

        $run = ChecklistRun::query()->create([
            'environment' => app()->environment(),
            'results' => $results,
            'run_by' => $user?->id,
        ]);

        $counts = $this->counts($results);

        Audit::log('checklist.run', [
            'environment' => app()->environment(),
            'profile' => $informational ? 'informational' : app()->environment(),
            'counts' => $counts,
        ], $user);

        return $run;
    }

    public function latest(): ?ChecklistRun
    {
        return ChecklistRun::query()
            ->where('environment', app()->environment())
            ->latest('created_at')
            ->first();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function manualItems(): array
    {
        $states = ChecklistState::query()
            ->where('environment', app()->environment())
            ->with('checker')
            ->get()
            ->keyBy('key');

        return array_map(function (array $item) use ($states): array {
            $state = $states->get($item['key']);

            return [
                ...$item,
                'status' => $state?->status ?? 'manual',
                'note' => $state?->note,
                'checked_at' => $state?->checked_at,
                'checked_by' => $state?->checker?->name,
            ];
        }, (array) config('checklist.manual_items', []));
    }

    public function saveManual(string $key, string $status, ?string $note, User $user): ChecklistState
    {
        $allowed = array_column((array) config('checklist.manual_items', []), 'key');

        if (! in_array($key, $allowed, true)) {
            throw new InvalidArgumentException('Item manual tidak valid.');
        }

        if (! in_array($status, ['pass', 'fail', 'not_applicable', 'manual'], true)) {
            throw new InvalidArgumentException('Status manual tidak valid.');
        }

        return ChecklistState::query()->updateOrCreate(
            [
                'environment' => app()->environment(),
                'key' => $key,
            ],
            [
                'status' => $status,
                'note' => $note === null ? null : trim($note),
                'checked_at' => now(),
                'checked_by' => $user->id,
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $results
     * @return array<string, int>
     */
    public function counts(array $results): array
    {
        $counts = [
            'pass' => 0,
            'fail' => 0,
            'warning' => 0,
            'not_applicable' => 0,
            'manual' => 0,
        ];

        foreach ($results as $result) {
            $status = (string) ($result['status'] ?? 'warning');

            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        return $counts;
    }

    /**
     * @return array{status: string, message: string}
     */
    private function twoFactorCheck(): array
    {
        $admins = User::query()
            ->where('is_active', true)
            ->whereHas('role', fn ($query) => $query->where('slug', RoleSlug::SuperAdmin->value))
            ->get(['id', 'two_factor_confirmed_at']);

        if ($admins->isEmpty()) {
            return ['status' => 'fail', 'message' => 'Tidak ada superadmin aktif.'];
        }

        $enabled = $admins->filter(fn (User $user): bool => $user->two_factor_confirmed_at !== null)->count();

        if ($enabled === $admins->count()) {
            return ['status' => 'pass', 'message' => 'Semua superadmin aktif memakai 2FA.'];
        }

        if ($enabled === 0) {
            return ['status' => 'fail', 'message' => 'Belum ada superadmin aktif yang memakai 2FA.'];
        }

        return ['status' => 'warning', 'message' => $enabled.' dari '.$admins->count().' superadmin memakai 2FA.'];
    }

    /**
     * @return array<string, mixed>
     */
    private function databaseCheck(): array
    {
        try {
            DB::connection()->getPdo();

            if (! Schema::hasTable('migrations') || ! Schema::hasTable('users')) {
                return $this->result('data.database', 'Koneksi basis data', 'Data & Cadangan', 'fail', 'Tabel migrations/users tidak ditemukan.');
            }

            return $this->result('data.database', 'Koneksi basis data', 'Data & Cadangan', 'pass', 'Koneksi dan tabel wajib valid.');
        } catch (Throwable) {
            return $this->result('data.database', 'Koneksi basis data', 'Data & Cadangan', 'fail', 'Koneksi basis data gagal.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function urlChecks(): array
    {
        $base = rtrim((string) config('app.url'), '/');
        $timeout = max(1, (int) config('checklist.url_timeout'));
        $results = [];

        foreach ((array) config('checklist.production_urls', []) as $path) {
            $url = $base.$path;

            try {
                $response = Http::withoutRedirecting()->timeout($timeout)->get($url);
                $code = $response->status();

                if ($code === 403 || $code === 404) {
                    $status = 'pass';
                    $message = 'Terlindungi (HTTP '.$code.').';
                } elseif ($code === 200) {
                    $status = 'fail';
                    $message = $path === '/composer.json'
                        ? 'HTTP 200 pada composer.json; document root kemungkinan salah.'
                        : 'HTTP 200; berkas seharusnya tidak dapat diakses.';
                } else {
                    $status = 'warning';
                    $message = 'HTTP '.$code.'.';
                }
            } catch (Throwable) {
                $status = 'warning';
                $message = 'Tidak dapat dijangkau.';
            }

            $results[] = $this->result('security.url.'.$path, 'Akses '.$path, 'Keamanan', $status, $message);
        }

        return $results;
    }

    /**
     * @return list<string>
     */
    private function writablePaths(): array
    {
        $paths = [
            'storage/app' => storage_path('app'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        $failed = [];

        foreach ($paths as $label => $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                $failed[] = $label;
            }
        }

        return $failed;
    }

    /**
     * @return array<string, mixed>
     */
    private function result(string $key, string $label, string $group, string $status, string $message): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'group' => $group,
            'status' => $status,
            'message' => $message,
            'checked_at' => now()->toIso8601String(),
        ];
    }
}
