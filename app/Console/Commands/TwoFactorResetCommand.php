<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Console\Command;

class TwoFactorResetCommand extends Command
{
    protected $signature = '2fa:reset {user : User ID or email}';

    protected $description = 'Reset 2FA user.';

    public function handle(): int
    {
        $value = $this->argument('user');
        $user = User::query()->whereKey($value)->orWhere('email', $value)->first();

        if (! $user) {
            $this->components->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_challenge_expires_at' => null,
            'two_factor_failed_attempts' => 0,
            'two_factor_last_code' => null,
            'two_factor_last_used_at' => null,
        ])->saveQuietly();

        Audit::log('2fa.reset', ['email' => $user->email, 'actor' => 'System']);

        $this->components->info('2FA direset.');

        return self::SUCCESS;
    }
}
