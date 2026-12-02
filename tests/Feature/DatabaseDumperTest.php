<?php

namespace Tests\Feature;

use App\Services\DatabaseDumper;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class DatabaseDumperTest extends TestCase
{
    use DatabaseMigrations;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'database-dumper-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        config(['backup.batch_size' => 10]);
        DB::statement('DROP VIEW IF EXISTS `dump_people_view`');
    }

    protected function tearDown(): void
    {
        DB::statement('DROP VIEW IF EXISTS `dump_people_view`');
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_php_dumper_preserves_schema_and_edge_case_data(): void
    {
        $this->createFixtureSchema();

        $path = $this->directory.DIRECTORY_SEPARATOR.'dump.sql';
        $result = app(DatabaseDumper::class)->dump($path, 'php');
        $sql = file_get_contents($path);

        $this->assertSame('php', $result['method']);
        $this->assertSame(DB::connection()->getDatabaseName(), $result['database_name']);
        $this->assertNotNull($result['database_version']);
        $this->assertNotNull($result['migration_version']);
        $this->assertStringContainsString('CREATE TABLE `dump_people`', $sql);
        $this->assertStringContainsString('CREATE TABLE `dump_no_primary_key`', $sql);
        $this->assertStringContainsString('INSERT INTO `dump_people`', $sql);
        $this->assertStringContainsString('INSERT INTO `dump_no_primary_key`', $sql);
        $this->assertStringContainsString('é 😀', $sql);
        $this->assertStringContainsString('0x0001ff', $sql);
        $this->assertStringContainsString('{\\"json\\": true}', $sql);
        $this->assertStringContainsString('FOREIGN KEY', $sql);
        $this->assertStringContainsString('dump_people_view', $sql);
        $this->assertStringContainsString('-- Dump completed', $sql);
        $this->assertGreaterThanOrEqual(25, substr_count($sql, 'INSERT INTO `dump_big`'));
    }

    public function test_php_dumper_streams_large_table_under_memory_limit(): void
    {
        $this->createBigTable(3000);
        $oldLimit = ini_get('memory_limit');
        ini_set('memory_limit', '128M');

        try {
            $path = $this->directory.DIRECTORY_SEPARATOR.'large.sql';
            app(DatabaseDumper::class)->dump($path, 'php');

            $this->assertFileExists($path);
            $this->assertStringContainsString('INSERT INTO `dump_big`', file_get_contents($path));
        } finally {
            ini_set('memory_limit', $oldLimit);
        }
    }

    public function test_mysqldump_branch_writes_complete_dump_when_available(): void
    {
        $dumper = app(DatabaseDumper::class);

        if ($dumper->mysqldumpPath() === null) {
            $this->markTestSkipped('mysqldump tidak tersedia pada lingkungan ini.');
        }

        $this->createBigTable(3);
        $temporaryFiles = $this->temporaryCredentialFiles();

        $path = $this->directory.DIRECTORY_SEPARATOR.'mysqldump.sql';
        $result = $dumper->dump($path, 'mysqldump');
        $sql = file_get_contents($path);

        $this->assertSame('mysqldump', $result['method']);
        $this->assertFileExists($path);
        $this->assertStringContainsString('`dump_big`', $sql);
        $this->assertStringContainsString('Dump completed', $sql);
        $this->assertNoNewTemporaryCredentialFiles($temporaryFiles);
    }

    public function test_mysqldump_failure_removes_temporary_credentials(): void
    {
        $dumper = app(DatabaseDumper::class);

        if ($dumper->mysqldumpPath() === null) {
            $this->markTestSkipped('mysqldump tidak tersedia pada lingkungan ini.');
        }

        $temporaryFiles = $this->temporaryCredentialFiles();
        $originalConfig = config('database.connections.mysql');

        config(['database.connections.mysql.port' => 1]);
        DB::purge('mysql');

        try {
            $dumper->dump($this->directory.DIRECTORY_SEPARATOR.'failed.sql', 'mysqldump');
            $this->fail('mysqldump dengan koneksi tidak valid seharusnya gagal.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('mysqldump gagal', $exception->getMessage());
        } finally {
            config(['database.connections.mysql' => $originalConfig]);
            DB::purge('mysql');
        }

        $this->assertNoNewTemporaryCredentialFiles($temporaryFiles);
    }

    /**
     * @return list<string>
     */
    private function temporaryCredentialFiles(): array
    {
        return glob(sys_get_temp_dir().DIRECTORY_SEPARATOR.'dbbackup-*') ?: [];
    }

    /**
     * @param  list<string>  $before
     */
    private function assertNoNewTemporaryCredentialFiles(array $before): void
    {
        $this->assertSame([], array_values(array_diff($this->temporaryCredentialFiles(), $before)));
    }

    private function createFixtureSchema(): void
    {
        DB::statement(
            'CREATE TABLE `dump_people` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `name` varchar(191) NOT NULL,
                `nickname` varchar(191) DEFAULT NULL,
                `meta` json DEFAULT NULL,
                `payload` blob,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );

        DB::table('dump_people')->insert([
            'name' => 'unicode é 😀',
            'nickname' => null,
            'meta' => '{"json":true}',
            'payload' => null,
        ]);
        DB::statement("INSERT INTO `dump_people` (`name`, `payload`) VALUES ('binary', 0x0001ff)");

        DB::statement(
            'CREATE TABLE `dump_no_primary_key` (
                `value` varchar(191) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );

        DB::table('dump_no_primary_key')->insert([
            ['value' => 'satu'],
            ['value' => 'dua'],
            ['value' => 'tiga'],
        ]);

        DB::statement(
            'CREATE TABLE `dump_parent` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );

        DB::statement(
            'CREATE TABLE `dump_child` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `parent_id` bigint unsigned NOT NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `dump_child_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `dump_parent` (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );

        DB::table('dump_parent')->insert(['id' => 1]);
        DB::table('dump_child')->insert(['parent_id' => 1]);

        DB::statement('CREATE VIEW `dump_people_view` AS SELECT `id`, `name` FROM `dump_people`');

        $this->createBigTable(250);
    }

    private function createBigTable(int $rows): void
    {
        DB::statement(
            'CREATE TABLE IF NOT EXISTS `dump_big` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `payload` varchar(191) NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        );

        for ($offset = 0; $offset < $rows; $offset += 100) {
            $batch = [];

            for ($index = $offset; $index < min($offset + 100, $rows); $index++) {
                $batch[] = ['payload' => 'baris-'.$index];
            }

            DB::table('dump_big')->insert($batch);
        }
    }
}
