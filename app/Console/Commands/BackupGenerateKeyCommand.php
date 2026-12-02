<?php

namespace App\Console\Commands;

use App\Services\BackupKeyManager;
use Illuminate\Console\Command;

class BackupGenerateKeyCommand extends Command
{
    protected $signature = 'backup:generate-key';

    protected $description = 'Membuat kunci enkripsi backup database untuk environment ini.';

    public function handle(BackupKeyManager $keys): int
    {
        if (is_file($keys->path())) {
            $this->components->warn('Kunci backup sudah ada dan tidak ditimpa.');
        } else {
            $keys->create();
            $this->components->info('Kunci backup dibuat.');
        }

        $this->components->info('Fingerprint: '.$keys->fingerprint());

        return self::SUCCESS;
    }
}
