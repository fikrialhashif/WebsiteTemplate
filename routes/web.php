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
use App\Http\Controllers\Admin\UploadedFileController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::view('/offline', 'offline')->name('pwa.offline');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/login/captcha/image', [LoginController::class, 'captchaImage'])->name('login.captcha.image');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
Route::post('/two-factor/verify', [TwoFactorController::class, 'verify'])->name('two-factor.verify');

Route::post('/two-factor/enable', [TwoFactorController::class, 'enable'])
    ->middleware(['auth', 'password.changed'])->name('two-factor.enable');
Route::post('/two-factor/disable', [TwoFactorController::class, 'disable'])
    ->middleware(['auth', 'password.changed'])->name('two-factor.disable');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::view('/styleguide', 'styleguide')
        ->middleware('permission:'.Permission::SettingsView->value)->name('styleguide');

    Route::get('/account/security', [AccountController::class, 'security'])->name('account.security');

    Route::get('/password/change', [ForcePasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/password/change', [ForcePasswordChangeController::class, 'update'])->name('password.change.update');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [UserController::class, 'index'])
            ->middleware('permission:'.Permission::UsersView->value)->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])
            ->middleware('permission:'.Permission::UsersCreate->value)->name('users.create');
        Route::post('users', [UserController::class, 'store'])
            ->middleware('permission:'.Permission::UsersCreate->value)->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:'.Permission::UsersUpdate->value)->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])
            ->middleware('permission:'.Permission::UsersUpdate->value)->name('users.update');
        Route::post('users/{user}/two-factor/reset', [UserController::class, 'resetTwoFactor'])
            ->middleware('permission:'.Permission::UsersUpdate->value)->name('users.two-factor.reset');
        Route::delete('users/{user}', [UserController::class, 'destroy'])
            ->middleware('permission:'.Permission::UsersDelete->value)->name('users.destroy');

        Route::get('roles', [RoleController::class, 'index'])
            ->middleware('permission:'.Permission::RolesView->value)->name('roles.index');
        Route::get('roles/create', [RoleController::class, 'create'])
            ->middleware('permission:'.Permission::RolesManage->value)->name('roles.create');
        Route::post('roles', [RoleController::class, 'store'])
            ->middleware('permission:'.Permission::RolesManage->value)->name('roles.store');
        Route::get('roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:'.Permission::RolesManage->value)->name('roles.edit');
        Route::put('roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:'.Permission::RolesManage->value)->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:'.Permission::RolesManage->value)->name('roles.destroy');

        Route::get('activity-log', [ActivityLogController::class, 'index'])
            ->middleware('permission:'.Permission::ActivityLogView->value)->name('activity-log.index');

        Route::get('sessions', [SessionController::class, 'index'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('sessions.index');
        Route::get('sessions/history', [SessionController::class, 'history'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('sessions.history');
        Route::delete('sessions/others', [SessionController::class, 'destroyOthers'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('sessions.destroy-others');
        Route::get('settings', [SettingsController::class, 'index'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('settings.index');
        Route::get('settings/appearance', [SettingsController::class, 'appearance'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('appearance.index');
        Route::get('settings/notifications', [SettingsController::class, 'notifications'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('notifications.index');
        Route::get('settings/system', [SettingsController::class, 'system'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('system.index');
        Route::get('security', [SettingsController::class, 'security'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('security.index');
        Route::put('settings/maintenance', [SettingsController::class, 'updateMaintenance'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('settings.maintenance');
        Route::put('settings/two-factor', [SettingsController::class, 'updateTwoFactor'])
            ->middleware('permission:'.Permission::SecurityUpdate->value)->name('settings.two-factor');
        Route::put('settings/lockout', [SettingsController::class, 'updateLockout'])
            ->middleware('permission:'.Permission::SecurityUpdate->value)->name('settings.lockout');
        Route::put('settings/captcha', [SettingsController::class, 'updateCaptcha'])
            ->middleware('permission:'.Permission::SecurityUpdate->value)->name('settings.captcha');
        Route::put('settings/theme', [SettingsController::class, 'updateTheme'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('settings.theme');
        Route::put('settings/branding', [SettingsController::class, 'updateBranding'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('settings.branding');
        Route::put('settings/notifications', [SettingsController::class, 'updateNotifications'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('settings.notifications');

        Route::get('backups', [BackupController::class, 'index'])
            ->middleware('permission:'.Permission::BackupsView->value)->name('backups.index');
        Route::post('backups', [BackupController::class, 'store'])
            ->middleware('permission:'.Permission::BackupsManage->value)->name('backups.store');
        Route::post('backups/{backup}/run', [BackupController::class, 'run'])
            ->middleware('permission:'.Permission::BackupsManage->value)->name('backups.run');
        Route::get('backups/{backup}', [BackupController::class, 'show'])
            ->middleware('permission:'.Permission::BackupsView->value)->name('backups.show');
        Route::post('backups/{backup}/download', [BackupController::class, 'download'])
            ->middleware('permission:'.Permission::BackupsDownload->value)->name('backups.download');

        Route::get('env', [EnvController::class, 'index'])
            ->middleware('permission:'.Permission::EnvView->value)->name('env.index');
        Route::post('env', [EnvController::class, 'update'])
            ->middleware('permission:'.Permission::EnvUpdate->value)->name('env.update');
        Route::post('env/confirm', [EnvController::class, 'confirm'])
            ->middleware('permission:'.Permission::EnvUpdate->value)->name('env.confirm');
        Route::post('env/rollback', [EnvController::class, 'rollback'])
            ->middleware('permission:'.Permission::EnvUpdate->value)->name('env.rollback');
        Route::post('env/restore', [EnvController::class, 'restore'])
            ->middleware('permission:'.Permission::EnvRestore->value)->name('env.restore');

        Route::get('checklist', [ChecklistController::class, 'index'])
            ->middleware('permission:'.Permission::ChecklistView->value)->name('checklist.index');
        Route::post('checklist/run', [ChecklistController::class, 'run'])
            ->middleware('permission:'.Permission::ChecklistView->value)->name('checklist.run');
        Route::post('checklist/manual', [ChecklistController::class, 'manual'])
            ->middleware('permission:'.Permission::ChecklistManage->value)->name('checklist.manual');
        Route::get('checklist/pdf', [ChecklistController::class, 'pdf'])
            ->middleware('permission:'.Permission::ChecklistView->value)->name('checklist.pdf');

        Route::get('files', [UploadedFileController::class, 'index'])
            ->middleware('permission:'.Permission::FilesView->value)->name('files.index');
        Route::post('files', [UploadedFileController::class, 'store'])
            ->middleware('permission:'.Permission::FilesUpload->value)->name('files.store');
        Route::get('files/{file}/download', [UploadedFileController::class, 'download'])
            ->middleware('permission:'.Permission::FilesDownload->value)->name('files.download');
        Route::delete('files/{file}', [UploadedFileController::class, 'destroy'])
            ->middleware('permission:'.Permission::FilesDelete->value)->name('files.destroy');

        Route::get('menus', [MenuController::class, 'index'])
            ->middleware('permission:'.Permission::SettingsView->value)->name('menus.index');
        Route::put('menus/order', [MenuController::class, 'order'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('menus.order');
        Route::post('menus/{menu}/move/{direction}', [MenuController::class, 'move'])
            ->whereIn('direction', ['up', 'down'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('menus.move');
        Route::patch('menus/{menu}/toggle', [MenuController::class, 'toggle'])
            ->middleware('permission:'.Permission::SettingsUpdate->value)->name('menus.toggle');
    });
});
