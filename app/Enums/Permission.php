<?php

namespace App\Enums;

enum Permission: string
{
    case DashboardView = 'dashboard.view';
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';
    case RolesView = 'roles.view';
    case RolesManage = 'roles.manage';
    case ActivityLogView = 'activity-log.view';
    case SettingsView = 'settings.view';
    case SettingsUpdate = 'settings.update';
    case SecurityUpdate = 'security.update';
    case BackupsView = 'backups.view';
    case BackupsManage = 'backups.manage';
    case BackupsDownload = 'backups.download';
    case EnvView = 'env.view';
    case EnvUpdate = 'env.update';
    case EnvRestore = 'env.restore';
    case ChecklistView = 'checklist.view';
    case ChecklistManage = 'checklist.manage';
    case FilesView = 'files.view';
    case FilesUpload = 'files.upload';
    case FilesDownload = 'files.download';
    case FilesDelete = 'files.delete';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Lihat dashboard',
            self::UsersView => 'Lihat pengguna',
            self::UsersCreate => 'Tambah pengguna',
            self::UsersUpdate => 'Ubah pengguna',
            self::UsersDelete => 'Hapus pengguna',
            self::RolesView => 'Lihat role',
            self::RolesManage => 'Kelola permission role',
            self::ActivityLogView => 'Lihat activity log',
            self::SettingsView => 'Lihat pengaturan',
            self::SettingsUpdate => 'Ubah pengaturan',
            self::SecurityUpdate => 'Ubah keamanan',
            self::BackupsView => 'Lihat backup',
            self::BackupsManage => 'Buat backup',
            self::BackupsDownload => 'Unduh backup',
            self::EnvView => 'Lihat konfigurasi environment',
            self::EnvUpdate => 'Ubah konfigurasi environment',
            self::EnvRestore => 'Restore konfigurasi environment',
            self::ChecklistView => 'Lihat go-live checklist',
            self::ChecklistManage => 'Kelola item manual go-live checklist',
            self::FilesView => 'Lihat berkas',
            self::FilesUpload => 'Unggah berkas',
            self::FilesDownload => 'Unduh berkas',
            self::FilesDelete => 'Hapus berkas',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $permission) => $permission->value, self::cases());
    }
}
