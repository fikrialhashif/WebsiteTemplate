<?php

use App\Enums\Permission;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\ChecklistController;
use App\Http\Controllers\Admin\EnvController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Models\Backup;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/styleguide', fn () => view('styleguide'))->name('styleguide');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/login/captcha', [LoginController::class, 'showCaptcha'])->name('login.captcha');
    Route::post('/login/captcha', [LoginController::class, 'verifyCaptcha'])->name('login.captcha.verify');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');

Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])
    ->middleware(['auth', 'password.changed'])->name('two-factor.disable');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/dashboard', function () {
        $backupStaleDays = (int) config('backup.dashboard_stale_days', 2);
        $backupStale = false;

        if (auth()->user()->can(Permission::BackupsView->value)) {
            $lastBackup = Backup::query()->where('status', 'success')->latest('created_at')->first();
            $backupStale = ! $lastBackup || $lastBackup->created_at->lt(now()->subDays($backupStaleDays));
        }

        return view('dashboard', compact('backupStale', 'backupStaleDays'));
    })->name('dashboard');

    Route::get('/password/change', [ForcePasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/password/change', [ForcePasswordChangeController::class, 'update'])->name('password.change.update');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:users.view')->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])
            ->middleware('permission:users.create')->name('users.create');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:users.create')->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:users.update')->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.update')->name('users.update');
        Route::post('users/{user}/two-factor/reset', [UserController::class, 'resetTwoFactor'])
            ->middleware('permission:users.update')->name('users.two-factor.reset');
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:users.delete')->name('users.destroy');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')->name('roles.index');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:roles.manage')->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.manage')->name('roles.update');

        Route::get('activity-log', [ActivityLogController::class, 'index'])
            ->middleware('permission:activity-log.view')->name('activity-log.index');

        Route::get('sessions', [SessionController::class, 'index'])
            ->middleware('permission:settings.view')->name('sessions.index');
        Route::delete('sessions/others', [SessionController::class, 'destroyOthers'])
            ->middleware('permission:settings.update')->name('sessions.destroy-others');
        Route::get('settings', [SettingsController::class, 'index'])
            ->middleware('permission:settings.view')->name('settings.index');
        Route::post('settings/captcha/test', [SettingsController::class, 'testCaptchaConnection'])
            ->middleware('permission:security.update')->name('settings.captcha.test');
        Route::put('settings/maintenance', [SettingsController::class, 'updateMaintenance'])
            ->middleware('permission:settings.update')->name('settings.maintenance');
        Route::put('settings/lockout', [SettingsController::class, 'updateLockout'])
            ->middleware('permission:security.update')->name('settings.lockout');
        Route::put('settings/captcha', [SettingsController::class, 'updateCaptcha'])
            ->middleware('permission:security.update')->name('settings.captcha');
        Route::put('settings/theme', [SettingsController::class, 'updateTheme'])
            ->middleware('permission:settings.update')->name('settings.theme');
        Route::put('settings/branding', [SettingsController::class, 'updateBranding'])
            ->middleware('permission:settings.update')->name('settings.branding');
        Route::put('settings/notifications', [SettingsController::class, 'updateNotifications'])
            ->middleware('permission:settings.update')->name('settings.notifications');

        Route::get('backups', [BackupController::class, 'index'])
            ->middleware('permission:backups.view')->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])
            ->middleware('permission:backups.manage')->name('backups.store');
        Route::get('backups/{backup}', [BackupController::class, 'show'])
            ->middleware('permission:backups.view')->name('backups.show');
        Route::post('backups/{backup}/download', [BackupController::class, 'download'])
            ->middleware('permission:backups.download')->name('backups.download');

        Route::get('env', [EnvController::class, 'index'])
            ->middleware('permission:env.view')->name('env.index');
        Route::post('env', [EnvController::class, 'update'])
            ->middleware('permission:env.update')->name('env.update');
        Route::post('env/confirm', [EnvController::class, 'confirm'])
            ->middleware('permission:env.update')->name('env.confirm');
        Route::post('env/rollback', [EnvController::class, 'rollback'])
            ->middleware('permission:env.update')->name('env.rollback');
        Route::post('env/restore', [EnvController::class, 'restore'])
            ->middleware('permission:env.restore')->name('env.restore');

        Route::get('checklist', [ChecklistController::class, 'index'])
            ->middleware('permission:checklist.view')->name('checklist.index');
        Route::post('checklist/run', [ChecklistController::class, 'run'])
            ->middleware('permission:checklist.view')->name('checklist.run');
        Route::post('checklist/manual', [ChecklistController::class, 'manual'])
            ->middleware('permission:checklist.manage')->name('checklist.manual');
        Route::get('checklist/pdf', [ChecklistController::class, 'pdf'])
            ->middleware('permission:checklist.view')->name('checklist.pdf');

        Route::get('menus', [MenuController::class, 'index'])
            ->middleware('permission:settings.view')->name('menus.index');
        Route::post('menus/{menu}/move/{direction}', [MenuController::class, 'move'])
            ->whereIn('direction', ['up', 'down'])
            ->middleware('permission:settings.update')->name('menus.move');
        Route::patch('menus/{menu}/toggle', [MenuController::class, 'toggle'])
            ->middleware('permission:settings.update')->name('menus.toggle');
    });
});
