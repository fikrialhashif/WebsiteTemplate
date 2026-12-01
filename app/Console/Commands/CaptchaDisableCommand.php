<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Console\Command;

class CaptchaDisableCommand extends Command
{
    protected $signature = 'captcha:disable';

    protected $description = 'Mematikan captcha login dalam keadaan darurat.';

    public function handle(): int
    {
        Setting::set('security.captcha_enabled', false, 'security', 'boolean');
        Audit::log('captcha.disabled', ['actor' => 'System']);
        $this->components->info('Captcha login dimatikan.');

        return self::SUCCESS;
    }
}
