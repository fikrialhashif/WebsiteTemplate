<?php

namespace App\Console\Commands;

use App\Services\UploadKeyManager;
use App\Support\Audit;
use Illuminate\Console\Command;

class UploadKeyRotateCommand extends Command
{
    protected $signature = 'uploads:rotate-key';

    protected $description = 'Membuat kunci enkripsi upload baru dan menjadikannya aktif.';

    public function handle(UploadKeyManager $keys): int
    {
        $rotation = $keys->rotate();

        Audit::log('uploads.key.rotated', [
            'actor' => 'System',
            'previous_key_id' => $rotation['previous'],
            'key_id' => $rotation['current'],
        ]);

        $this->components->info("Kunci upload aktif: {$rotation['current']}");

        return self::SUCCESS;
    }
}
