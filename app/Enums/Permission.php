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
