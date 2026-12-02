<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class EnvExampleTest extends TestCase
{
    public function test_env_example_documents_every_project_specific_variable(): void
    {
        $root = dirname(__DIR__, 2);
        $example = file_get_contents($root.'/.env.example');

        // Variabel buatan proyek (bukan bawaan Laravel) yang dibaca lewat env().
        $sources = [
            $root.'/config/env_editor.php',
            $root.'/config/backup.php',
            $root.'/config/checklist.php',
            $root.'/database/seeders/SuperAdminSeeder.php',
        ];

        $missing = [];

        foreach ($sources as $source) {
            preg_match_all("/env\\('([A-Z0-9_]+)'/", (string) file_get_contents($source), $matches);

            foreach ($matches[1] as $key) {
                if (! preg_match('/^#?\\s*'.preg_quote($key, '/').'=/m', (string) $example)) {
                    $missing[$key] = true;
                }
            }
        }

        $this->assertSame([], array_keys($missing), 'Variabel belum ada di .env.example.');
    }

    public function test_env_example_contains_no_real_secrets(): void
    {
        $example = (string) file_get_contents(dirname(__DIR__, 2).'/.env.example');

        foreach (['APP_KEY', 'DB_PASSWORD', 'SUPERADMIN_PASSWORD', 'MAIL_PASSWORD'] as $key) {
            preg_match('/^'.$key.'=(.*)$/m', $example, $match);

            $this->assertContains(trim($match[1] ?? ''), ['', 'null'], "{$key} di .env.example harus kosong.");
        }
    }
}
