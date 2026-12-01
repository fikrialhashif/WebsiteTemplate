<?php

namespace Database\Seeders;

use App\Enums\RoleSlug;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL', 'superadmin@example.com');

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Superadmin {$email} sudah ada, dilewati.");

            return;
        }

        $password = env('SUPERADMIN_PASSWORD');
        $generated = blank($password);

        if ($generated && app()->isProduction()) {
            throw new RuntimeException('SUPERADMIN_PASSWORD wajib diisi di production.');
        }

        if ($generated) {
            $password = Str::password(16);
        }

        $role = Role::query()->where('slug', RoleSlug::SuperAdmin->value)->firstOrFail();

        User::query()->create([
            'name' => 'Super Admin',
            'email' => $email,
            'password' => $password,
            'role_id' => $role->id,
            'is_active' => true,
            'must_change_password' => true,
        ]);

        if ($generated && ! app()->isProduction()) {
            $this->command?->warn("Password superadmin sementara ({$email}): {$password}");
        }
    }
}
