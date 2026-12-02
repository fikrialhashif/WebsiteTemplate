<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $menus = [
            [
                'slug' => 'dashboard',
                'label' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'heroicon-o-home',
                'group_name' => 'Umum',
                'sort_order' => 10,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'dashboard.view',
            ],
            [
                'slug' => 'styleguide',
                'label' => 'Styleguide',
                'route' => 'styleguide',
                'icon' => 'heroicon-o-swatch',
                'group_name' => 'Umum',
                'sort_order' => 20,
                'is_core' => false,
                'is_visible' => true,
                'permission' => 'settings.view',
            ],
            [
                'slug' => 'users',
                'label' => 'Pengguna',
                'route' => 'admin.users.index',
                'icon' => 'heroicon-o-users',
                'group_name' => 'Administrasi',
                'sort_order' => 30,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'users.view',
            ],
            [
                'slug' => 'roles',
                'label' => 'Role',
                'route' => 'admin.roles.index',
                'icon' => 'heroicon-o-shield-check',
                'group_name' => 'Administrasi',
                'sort_order' => 40,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'roles.view',
            ],
            [
                'slug' => 'activity-log',
                'label' => 'Activity log',
                'route' => 'admin.activity-log.index',
                'icon' => 'heroicon-o-document-text',
                'group_name' => 'Administrasi',
                'sort_order' => 50,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'activity-log.view',
            ],
            [
                'slug' => 'settings',
                'label' => 'Pengaturan',
                'route' => 'admin.settings.index',
                'icon' => 'heroicon-o-cog-6-tooth',
                'group_name' => 'Administrasi',
                'sort_order' => 60,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'settings.view',
            ],
            [
                'slug' => 'backups',
                'label' => 'Backup database',
                'route' => 'admin.backups.index',
                'icon' => 'heroicon-o-circle-stack',
                'group_name' => 'Administrasi',
                'sort_order' => 65,
                'is_core' => false,
                'is_visible' => true,
                'permission' => 'backups.view',
            ],
            [
                'slug' => 'files',
                'label' => 'Berkas',
                'route' => 'admin.files.index',
                'icon' => 'heroicon-o-folder',
                'group_name' => 'Administrasi',
                'sort_order' => 68,
                'is_core' => false,
                'is_visible' => true,
                'permission' => 'files.view',
            ],
            [
                'slug' => 'env-editor',
                'label' => 'Environment',
                'route' => 'admin.env.index',
                'icon' => 'heroicon-o-adjustments-horizontal',
                'group_name' => 'Administrasi',
                'sort_order' => 66,
                'is_core' => false,
                'is_visible' => true,
                'permission' => 'env.view',
            ],
            [
                'slug' => 'go-live-checklist',
                'label' => 'Go-live checklist',
                'route' => 'admin.checklist.index',
                'icon' => 'heroicon-o-clipboard-document-check',
                'group_name' => 'Administrasi',
                'sort_order' => 67,
                'is_core' => false,
                'is_visible' => true,
                'permission' => 'checklist.view',
            ],
            [
                'slug' => 'menus',
                'label' => 'Menu',
                'route' => 'admin.menus.index',
                'icon' => 'heroicon-o-bars-3',
                'group_name' => 'Administrasi',
                'sort_order' => 70,
                'is_core' => true,
                'is_visible' => true,
                'permission' => 'settings.view',
            ],
        ];

        foreach ($menus as $menu) {
            Menu::query()->updateOrCreate(['slug' => $menu['slug']], $menu);
        }
    }
}
