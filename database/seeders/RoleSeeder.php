<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Enums\RoleSlug;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'slug' => RoleSlug::SuperAdmin->value,
                'name' => RoleSlug::SuperAdmin->label(),
                'permissions' => Permission::values(),
                'is_protected' => true,
            ],
            [
                'slug' => RoleSlug::Admin->value,
                'name' => RoleSlug::Admin->label(),
                'permissions' => [
                    Permission::DashboardView->value,
                    Permission::UsersView->value,
                    Permission::UsersCreate->value,
                    Permission::UsersUpdate->value,
                    Permission::UsersDelete->value,
                    Permission::RolesView->value,
                    Permission::ActivityLogView->value,
                    Permission::SettingsView->value,
                    Permission::FilesView->value,
                    Permission::FilesUpload->value,
                    Permission::FilesDownload->value,
                ],
                'is_protected' => false,
            ],
            [
                'slug' => RoleSlug::User->value,
                'name' => RoleSlug::User->label(),
                'permissions' => [
                    Permission::DashboardView->value,
                ],
                'is_protected' => false,
            ],
        ];

        foreach ($roles as $role) {
            Role::query()->updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
