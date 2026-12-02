<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Activity;
use App\Models\Backup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $stats = [];

        if ($user->can(Permission::UsersView->value)) {
            $stats['users'] = ['label' => __('Pengguna'), 'value' => User::query()->count(), 'icon' => 'heroicon-o-users', 'hint' => __(':count aktif', ['count' => User::query()->where('is_active', true)->count()])];
        }

        if ($user->can(Permission::RolesView->value)) {
            $stats['roles'] = ['label' => __('Peran'), 'value' => Role::query()->count(), 'icon' => 'heroicon-o-shield-check', 'hint' => __('Total peran')];
        }

        if ($user->can(Permission::ActivityLogView->value)) {
            $stats['activity'] = ['label' => __('Log aktivitas'), 'value' => Activity::query()->count(), 'icon' => 'heroicon-o-document-text', 'hint' => __(':count dalam 24 jam', ['count' => Activity::query()->where('created_at', '>=', now()->subDay())->count()])];
        }

        $backupStaleDays = (int) config('backup.dashboard_stale_days', 2);
        $backupStale = false;

        if ($user->can(Permission::BackupsView->value)) {
            $successful = Backup::query()->where('status', 'success');
            $lastBackup = (clone $successful)->latest('created_at')->first();
            $backupStale = ! $lastBackup || $lastBackup->created_at->lt(now()->subDays($backupStaleDays));
            $stats['backups'] = [
                'label' => __('Cadangan'),
                'value' => $successful->count(),
                'icon' => 'heroicon-o-circle-stack',
                'hint' => $lastBackup ? __('Terakhir :time', ['time' => $lastBackup->created_at->diffForHumans()]) : __('Belum ada cadangan berhasil'),
            ];
        }

        $charts = [];

        if ($user->can(Permission::ActivityLogView->value)) {
            $charts['login'] = $this->loginChart();
        }

        if ($user->can(Permission::UsersView->value)) {
            $charts['roles'] = $this->rolesChart();
        }

        if ($user->can(Permission::BackupsView->value)) {
            $charts['backups'] = $this->backupsChart();
        }

        return view('dashboard', compact('stats', 'backupStale', 'backupStaleDays', 'charts'));
    }

    /**
     * Percobaan masuk berhasil vs gagal per hari selama 14 hari terakhir.
     *
     * @return array<string, mixed>
     */
    private function loginChart(): array
    {
        $days = 14;
        $start = now()->subDays($days - 1)->startOfDay();

        $counts = Activity::query()
            ->whereIn('description', ['login.success', 'login.failed'])
            ->where('created_at', '>=', $start)
            ->get(['description', 'created_at'])
            ->groupBy(fn (Activity $activity): string => $activity->created_at->toDateString().'|'.$activity->description)
            ->map->count();

        $dates = collect(range(0, $days - 1))->map(fn (int $i) => $start->copy()->addDays($i));
        $series = fn (string $description): array => $dates->map(fn ($date): int => (int) ($counts[$date->toDateString().'|'.$description] ?? 0))->all();

        return [
            'title' => __('Aktivitas masuk'),
            'description' => __('Percobaan masuk berhasil dan gagal, 14 hari terakhir.'),
            'span' => 'lg:col-span-2',
            'options' => [
                'chart' => ['type' => 'area', 'toolbar' => ['show' => false], 'zoom' => ['enabled' => false]],
                'series' => [
                    ['name' => __('Berhasil'), 'data' => $series('login.success')],
                    ['name' => __('Gagal'), 'data' => $series('login.failed')],
                ],
                'xaxis' => ['categories' => $dates->map(fn ($date): string => $date->translatedFormat('d M'))->all()],
                'yaxis' => ['min' => 0, 'forceNiceScale' => true],
                'dataLabels' => ['enabled' => false],
                'stroke' => ['curve' => 'smooth', 'width' => 2],
                'fill' => ['type' => 'gradient', 'gradient' => ['opacityFrom' => 0.3, 'opacityTo' => 0.02]],
                'legend' => ['position' => 'top', 'horizontalAlign' => 'right'],
                'colorTokens' => ['--success', '--danger'],
            ],
        ];
    }

    /**
     * Jumlah pengguna per peran.
     *
     * @return array<string, mixed>
     */
    private function rolesChart(): array
    {
        $roles = Role::query()->withCount('users')->orderBy('name')->get();

        return [
            'title' => __('Pengguna per peran'),
            'description' => __('Sebaran seluruh akun menurut peran.'),
            'span' => '',
            'options' => [
                'chart' => ['type' => 'donut'],
                'series' => $roles->pluck('users_count')->map(fn ($count): int => (int) $count)->all(),
                'labels' => $roles->pluck('name')->all(),
                'legend' => ['position' => 'bottom'],
                'dataLabels' => ['enabled' => true],
                'stroke' => ['width' => 0],
                'plotOptions' => ['pie' => ['donut' => ['size' => '62%']]],
                'colorTokens' => ['--primary', '--secondary', '--info', '--success', '--warning', '--danger'],
            ],
        ];
    }

    /**
     * Ukuran 10 cadangan berhasil terbaru (MB), dari yang terlama.
     *
     * @return array<string, mixed>
     */
    private function backupsChart(): array
    {
        $backups = Backup::query()->where('status', 'success')->latest('created_at')->latest('id')->limit(10)->get()->reverse()->values();

        return [
            'title' => __('Ukuran cadangan'),
            'description' => __('10 cadangan berhasil terbaru (MB).'),
            'span' => 'lg:col-span-3',
            'empty' => $backups->isEmpty() ? __('Belum ada cadangan berhasil untuk ditampilkan.') : null,
            'options' => [
                'chart' => ['type' => 'bar', 'toolbar' => ['show' => false]],
                'series' => [['name' => __('Ukuran (MB)'), 'data' => $backups->map(fn (Backup $backup): float => round($backup->size / 1048576, 2))->all()]],
                'xaxis' => ['categories' => $backups->map(fn (Backup $backup): string => $backup->created_at->translatedFormat('d M H:i'))->all()],
                'yaxis' => ['min' => 0],
                'plotOptions' => ['bar' => ['borderRadius' => 4, 'columnWidth' => '45%']],
                'dataLabels' => ['enabled' => false],
                'colorTokens' => ['--primary'],
            ],
        ];
    }
}
