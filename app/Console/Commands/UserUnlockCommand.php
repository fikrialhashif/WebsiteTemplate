<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\LoginThrottle;
use Illuminate\Console\Command;

class UserUnlockCommand extends Command
{
    protected $signature = 'user:unlock {email : Email pengguna}';

    protected $description = 'Membuka kunci login pengguna yang terkena lockout.';

    public function handle(LoginThrottle $throttle): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->components->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $throttle->reset($user);

        $this->components->info("Kunci login {$user->email} dibuka.");

        return self::SUCCESS;
    }
}
