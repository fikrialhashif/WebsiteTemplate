<?php

namespace Tests\Feature;

use App\Services\DatabaseConnectionTester;
use App\Services\SmtpConnectionTester;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class EnvConnectionTesterTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'env-connection-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_mysql_database_requires_migrations_and_users_tables(): void
    {
        $result = app(DatabaseConnectionTester::class)->test([
            'DB_HOST' => (string) env('DB_HOST', '127.0.0.1'),
            'DB_PORT' => (string) env('DB_PORT', '3306'),
            'DB_DATABASE' => (string) env('DB_DATABASE', 'website_template_test'),
            'DB_USERNAME' => (string) env('DB_USERNAME', 'root'),
            'DB_PASSWORD' => (string) env('DB_PASSWORD', ''),
        ], 'mysql');

        $this->assertTrue($result['ok'], $result['message']);
        $this->assertSame([], $result['missing_tables']);
    }

    public function test_database_failure_is_safe_and_does_not_leak_password(): void
    {
        config(['env_editor.db_test_timeout' => 1]);

        $result = app(DatabaseConnectionTester::class)->test([
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => '1',
            'DB_DATABASE' => 'tidak_ada',
            'DB_USERNAME' => 'root',
            'DB_PASSWORD' => 'sentinel-password',
        ], 'mysql');

        $this->assertFalse($result['ok']);
        $this->assertStringNotContainsString('sentinel-password', $result['message']);
    }

    public function test_smtp_is_skipped_for_non_smtp_mailer(): void
    {
        $result = app(SmtpConnectionTester::class)->test(['MAIL_MAILER' => 'array']);

        $this->assertTrue($result['ok']);
        $this->assertStringContainsString('dilewati', $result['message']);
    }

    public function test_smtp_failure_is_safe_and_does_not_leak_password(): void
    {
        config(['env_editor.smtp_test_timeout' => 1]);

        $result = app(SmtpConnectionTester::class)->test([
            'MAIL_MAILER' => 'smtp',
            'MAIL_HOST' => '127.0.0.1',
            'MAIL_PORT' => '1',
            'MAIL_USERNAME' => 'user',
            'MAIL_PASSWORD' => 'sentinel-password',
        ]);

        $this->assertFalse($result['ok']);
        $this->assertStringNotContainsString('sentinel-password', $result['message']);
    }
}
