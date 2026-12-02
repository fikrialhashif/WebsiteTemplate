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
            self::DashboardView => 'Lihat beranda',
            self::UsersView => 'Lihat pengguna',
            self::UsersCreate => 'Tambah pengguna',
            self::UsersUpdate => 'Ubah pengguna',
            self::UsersDelete => 'Hapus pengguna',
            self::RolesView => 'Lihat peran',
            self::RolesManage => 'Kelola izin peran',
            self::ActivityLogView => 'Lihat log aktivitas',
            self::SettingsView => 'Lihat pengaturan',
            self::SettingsUpdate => 'Ubah pengaturan',
            self::SecurityUpdate => 'Ubah keamanan',
            self::BackupsView => 'Lihat cadangan',
            self::BackupsManage => 'Buat cadangan',
            self::BackupsDownload => 'Unduh cadangan',
            self::EnvView => 'Lihat konfigurasi .env',
            self::EnvUpdate => 'Ubah konfigurasi .env',
            self::EnvRestore => 'Pulihkan konfigurasi .env',
            self::ChecklistView => 'Lihat daftar periksa rilis',
            self::ChecklistManage => 'Kelola item manual daftar periksa rilis',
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
