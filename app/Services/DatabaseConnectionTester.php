<?php

namespace App\Services;

use PDO;
use PDOException;
use Throwable;

class DatabaseConnectionTester
{
    /**
     * @param  array<string, string>  $values
     * @return array{ok: bool, message: string, missing_tables: list<string>}
     */
    public function test(array $values, ?string $driver = null, bool $allowEmpty = false): array
    {
        $driver ??= (string) config('database.default');
        $timeout = max(1, (int) config('env_editor.db_test_timeout'));
        $required = array_values(config('checklist.required_tables', ['migrations', 'users']));

        try {
            $pdo = match ($driver) {
                'sqlite' => $this->sqlite($values, $timeout),
                'pgsql' => $this->pgsql($values, $timeout),
                default => $this->mysql($values, $timeout),
            };

            $missing = $this->missingTables($pdo, $driver, $required);

            if ($missing !== [] && ! $allowEmpty) {
                return [
                    'ok' => false,
                    'message' => 'Database terhubung, tetapi tabel wajib tidak ditemukan: '.implode(', ', $missing).'.',
                    'missing_tables' => $missing,
                ];
            }

            return [
                'ok' => true,
                'message' => $missing === []
                    ? 'Koneksi database dan tabel wajib valid.'
                    : 'Database kosong diizinkan atas pilihan eksplisit.',
                'missing_tables' => $missing,
            ];
        } catch (PDOException) {
            return [
                'ok' => false,
                'message' => 'Koneksi database gagal. Periksa host, port, nama database, dan kredensial.',
                'missing_tables' => [],
            ];
        } catch (Throwable) {
            return [
                'ok' => false,
                'message' => 'Koneksi database tidak dapat diuji.',
                'missing_tables' => [],
            ];
        }
    }

    /**
     * @param  array<string, string>  $values
     */
    private function mysql(array $values, int $timeout): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $values['DB_HOST'] ?? '127.0.0.1',
            $values['DB_PORT'] ?? '3306',
            $values['DB_DATABASE'] ?? '',
        );

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => $timeout,
        ];

        if (defined('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')) {
            $options[constant('PDO::MYSQL_ATTR_CONNECT_TIMEOUT')] = $timeout;
        }

        return new PDO($dsn, $values['DB_USERNAME'] ?? '', $values['DB_PASSWORD'] ?? '', $options);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function pgsql(array $values, int $timeout): PDO
    {
        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;connect_timeout=%d',
            $values['DB_HOST'] ?? '127.0.0.1',
            $values['DB_PORT'] ?? '5432',
            $values['DB_DATABASE'] ?? '',
            $timeout,
        );

        return new PDO($dsn, $values['DB_USERNAME'] ?? '', $values['DB_PASSWORD'] ?? '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => $timeout,
        ]);
    }

    /**
     * @param  array<string, string>  $values
     */
    private function sqlite(array $values, int $timeout): PDO
    {
        $path = $values['DB_DATABASE'] ?? '';

        if ($path === '' || $path === ':memory:') {
            $path = ':memory:';
        }

        return new PDO('sqlite:'.$path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => $timeout,
        ]);
    }

    /**
     * @param  list<string>  $required
     * @return list<string>
     */
    private function missingTables(PDO $pdo, string $driver, array $required): array
    {
        if ($driver === 'sqlite') {
            $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table'")
                ->fetchAll(PDO::FETCH_COLUMN);
        } elseif ($driver === 'pgsql') {
            $rows = $pdo->query("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname = 'public'")
                ->fetchAll(PDO::FETCH_COLUMN);
        } else {
            $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        }

        return array_values(array_diff($required, array_map('strval', $rows)));
    }
}
