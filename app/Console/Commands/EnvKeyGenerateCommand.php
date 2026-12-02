<?php

namespace App\Console\Commands;

use App\Services\EnvKeyManager;
use Illuminate\Console\Command;

class EnvKeyGenerateCommand extends Command
{
    protected $signature = 'env-key:generate';

    protected $description = 'Buat kunci backup environment terenkripsi';

    public function handle(EnvKeyManager $keys): int
    {
        if ($keys->exists()) {
            $this->components->error('Kunci backup environment sudah ada. Tidak ada perubahan.');

            return self::FAILURE;
        }

        $keys->create();
        $this->components->info('Kunci backup environment dibuat.');
        $this->line('Fingerprint: '.$keys->fingerprint());

        return self::SUCCESS;
    }
}
