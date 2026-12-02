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

        return view('dashboard', compact('stats', 'backupStale', 'backupStaleDays'));
    }
}
