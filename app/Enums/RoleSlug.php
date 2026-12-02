<?php

namespace App\Enums;

enum RoleSlug: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Superadmin',
            self::Admin => 'Admin',
            self::User => 'Pengguna biasa',
        };
    }
}
