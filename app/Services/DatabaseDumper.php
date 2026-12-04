<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseDumper
{
    /**
     * @return array{method: string, database_name: string, database_version: ?string, migration_version: ?string}
     */
    public function dump(string $destinationPath, string $method = 'auto'): array
    {
        $method = $this->resolveMethod($method);

        if ($method === 'mysqldump') {
            $this->dumpWithMysqldump($destinationPath);
        } else {
            $this->dumpWithPhp($destinationPath);
        }

        return [
            'method' => $method,
            'database_name' => $this->databaseName(),
            'database_version' => $this->databaseVersion(),
            'migration_version' => $this->migrationVersion(),
        ];
    }

    public function resolveMethod(string $method): string
    {
        if (! in_array($method, ['auto', 'mysqldump', 'php'], true)) {
            throw new RuntimeException('Metode dump database tidak dikenal.');
        }

        if ($method === 'auto') {
            return $this->mysqldumpPath() === null ? 'php' : 'mysqldump';
        }

        if ($method === 'mysqldump' && $this->mysqldumpPath() === null) {
            throw new RuntimeException('mysqldump tidak tersedia.');
        }

        return $method;
    }

    public function mysqldumpPath(): ?string
    {
        $configured = config('backup.mysqldump_path');

        if (is_string($configured) && is_file($configured)) {
            return $configured;
        }

        $found = (new ExecutableFinder)->find('mysqldump');

        if (is_string($found) && is_file($found)) {
            return $found;
        }

        $candidates = DIRECTORY_SEPARATOR === '\\'
            ? glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysqldump.exe') ?: []
            : ['/usr/bin/mysqldump', '/usr/local/bin/mysqldump', '/opt/homebrew/bin/mysqldump'];

        rsort($candidates);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function dumpWithMysqldump(string $destinationPath): void
    {
        $binary = $this->mysqldumpPath();

        if ($binary === null) {
            throw new RuntimeException('mysqldump tidak tersedia.');
        }

        $config = DB::connection()->getConfig();
        $defaultsPath = tempnam(sys_get_temp_dir(), 'dbbackup-');

        if ($defaultsPath === false) {
            throw new RuntimeException('File konfigurasi sementara tidak dapat dibuat.');
        }

        @chmod($defaultsPath, 0600);

        $lines = [
            '[client]',
            'host="'.$this->optionValue((string) ($config['host'] ?? '127.0.0.1')).'"',
            'port="'.$this->optionValue((string) ($config['port'] ?? '3306')).'"',
            'user="'.$this->optionValue((string) ($config['username'] ?? 'root')).'"',
            'password="'.$this->optionValue((string) ($config['password'] ?? '')).'"',
        ];

        if (! empty($config['unix_socket'])) {
            $lines[] = 'socket="'.$this->optionValue((string) $config['unix_socket']).'"';
        }

        if (file_put_contents($defaultsPath, implode(PHP_EOL, $lines).PHP_EOL) === false) {
            @unlink($defaultsPath);

            throw new RuntimeException('File konfigurasi sementara tidak dapat ditulis.');
        }

        try {
            $process = new Process([
                $binary,
                '--defaults-extra-file='.$defaultsPath,
                '--single-transaction',
                '--quick',
                '--lock-tables=false',
                '--routines',
                '--triggers',
                '--events',
                '--no-tablespaces',
                '--default-character-set=utf8mb4',
                '--result-file='.$destinationPath,
                $this->databaseName(),
            ], null, $this->processEnvironment());
            $process->setTimeout(3600);
            $process->run();

            if (! $process->isSuccessful()) {
                @unlink($destinationPath);

                throw new RuntimeException('mysqldump gagal: '.$this->sanitizeError(
                    $process->getErrorOutput(),
                    (string) ($config['password'] ?? ''),
                    $defaultsPath,
                ));
            }

            $tail = $this->tail($destinationPath, 8192);

            if (! str_contains($tail, 'Dump completed')) {
                @unlink($destinationPath);

                throw new RuntimeException('Dump database tidak lengkap: penutup mysqldump tidak ditemukan.');
            }
        } finally {
            @unlink($defaultsPath);
        }
    }

    /**
     * Di Windows, server PHP bawaan (artisan serve) bisa tidak mewarisi SystemRoot, sehingga
     * mysqldump gagal membuat soket TCP (error 10106). Pastikan variabel itu selalu ada.
     *
     * @return array<string, string>
     */
    private function processEnvironment(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        return ['SystemRoot' => (string) (getenv('SystemRoot') ?: getenv('windir') ?: 'C:\\Windows')];
    }

    private function dumpWithPhp(string $destinationPath): void
    {
        $pdo = DB::connection()->getPdo();
        $output = fopen($destinationPath, 'wb');

        if ($output === false) {
            throw new RuntimeException('File dump tidak dapat dibuat.');
        }

        $buffered = null;

        try {
            if (defined('PDO::MYSQL_ATTR_USE_BUFFERED_QUERY')) {
                $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
            }

            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $startedTransaction = ! $pdo->inTransaction();

            if ($startedTransaction) {
                $pdo->beginTransaction();
            }

            $tables = $this->tableNames($pdo, 'BASE TABLE');
            $views = $this->tableNames($pdo, 'VIEW');

            fwrite($output, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\n\n");

            foreach ($views as $view) {
                fwrite($output, 'DROP VIEW IF EXISTS `'.$this->quoteIdentifier($view)."`;\n");
            }

            foreach ($tables as $table) {
                fwrite($output, 'DROP TABLE IF EXISTS `'.$this->quoteIdentifier($table)."`;\n");
            }

            fwrite($output, "\n");

            foreach ($tables as $table) {
                fwrite($output, $this->showCreate($pdo, 'TABLE', $table).";\n\n");
            }

            foreach ($views as $view) {
                fwrite($output, $this->showCreate($pdo, 'VIEW', $view).";\n\n");
            }

            foreach ($tables as $table) {
                $this->writeTableData($pdo, $output, $table);
            }

            $this->writeTriggers($pdo, $output);
            $this->writeRoutines($pdo, $output);

            fwrite($output, "SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- Dump completed\n");

            if ($startedTransaction) {
                $pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            @unlink($destinationPath);

            throw $exception;
        } finally {
            if ($buffered !== null) {
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
            }

            fclose($output);
        }
    }

    /**
     * @return list<string>
     */
    private function tableNames(PDO $pdo, string $type): array
    {
        $statement = $pdo->query("SHOW FULL TABLES WHERE Table_type = '".$type."'");
        $tables = [];

        while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
            $tables[] = (string) $row[0];
        }

        return $tables;
    }

    private function showCreate(PDO $pdo, string $type, string $name): string
    {
        $statement = $pdo->query('SHOW CREATE '.$type.' `'.$this->quoteIdentifier($name).'`');
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (! is_array($row)) {
            throw new RuntimeException('Definisi objek database tidak dapat dibaca: '.$name);
        }

        foreach ($row as $key => $value) {
            if (is_string($value) && str_starts_with(ltrim($value), 'CREATE')) {
                return rtrim($value, ';');
            }

            if (is_string($key) && str_starts_with($key, 'Create ')) {
                return rtrim((string) $value, ';');
            }
        }

        throw new RuntimeException('Definisi objek database tidak dapat dibaca: '.$name);
    }

    /**
     * @param  resource  $output
     */
    private function writeTableData(PDO $pdo, $output, string $table): void
    {
        $binaryColumns = $this->binaryColumns($pdo, $table);
        $primaryKey = $this->primaryKey($pdo, $table);
        $batchSize = max(1, (int) config('backup.batch_size', 500));

        if ($primaryKey !== null) {
            $last = null;

            do {
                $sql = 'SELECT * FROM `'.$this->quoteIdentifier($table).'`';

                if ($last !== null) {
                    $sql .= ' WHERE `'.$this->quoteIdentifier($primaryKey).'` > ?';
                }

                $sql .= ' ORDER BY `'.$this->quoteIdentifier($primaryKey).'` ASC LIMIT '.$batchSize;
                $statement = $pdo->prepare($sql);

                if ($last !== null) {
                    $statement->bindValue(1, $last);
                }

                $statement->execute();
                $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

                if ($rows === []) {
                    break;
                }

                $this->writeInserts($pdo, $output, $table, $rows, $binaryColumns);
                $last = $rows[array_key_last($rows)][$primaryKey];
            } while (count($rows) === $batchSize);

            return;
        }

        $statement = $pdo->query('SELECT * FROM `'.$this->quoteIdentifier($table).'`');
        $rows = [];

        while (($row = $statement->fetch(PDO::FETCH_ASSOC)) !== false) {
            $rows[] = $row;

            if (count($rows) >= $batchSize) {
                $this->writeInserts($pdo, $output, $table, $rows, $binaryColumns);
                $rows = [];
            }
        }

        if ($rows !== []) {
            $this->writeInserts($pdo, $output, $table, $rows, $binaryColumns);
        }
    }

    /**
     * @param  resource  $output
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, bool>  $binaryColumns
     */
    private function writeInserts(PDO $pdo, $output, string $table, array $rows, array $binaryColumns): void
    {
        $columns = array_keys($rows[0]);
        $columnSql = implode(', ', array_map(
            fn (string $column): string => '`'.$this->quoteIdentifier($column).'`',
            $columns,
        ));
        $values = [];

        foreach ($rows as $row) {
            $literals = [];

            foreach ($columns as $column) {
                $literals[] = $this->literal($pdo, $row[$column], isset($binaryColumns[$column]));
            }

            $values[] = '('.implode(', ', $literals).')';
        }

        fwrite(
            $output,
            'INSERT INTO `'.$this->quoteIdentifier($table).'` ('.$columnSql.') VALUES '.implode(', ', $values).";\n",
        );
    }

    private function literal(PDO $pdo, mixed $value, bool $binary): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if ($binary) {
            return '0x'.bin2hex((string) $value);
        }

        return $pdo->quote((string) $value);
    }

    private function primaryKey(PDO $pdo, string $table): ?string
    {
        $statement = $pdo->prepare(
            'SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = \'PRIMARY\'
             ORDER BY ORDINAL_POSITION',
        );
        $statement->execute([$table]);
        $columns = $statement->fetchAll(PDO::FETCH_COLUMN);

        return count($columns) === 1 ? (string) $columns[0] : null;
    }

    /**
     * @return array<string, bool>
     */
    private function binaryColumns(PDO $pdo, string $table): array
    {
        $statement = $pdo->prepare(
            'SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        );
        $statement->execute([$table]);
        $binary = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $column) {
            if (in_array(strtolower((string) $column['DATA_TYPE']), [
                'binary',
                'varbinary',
                'tinyblob',
                'blob',
                'mediumblob',
                'longblob',
            ], true)) {
                $binary[(string) $column['COLUMN_NAME']] = true;
            }
        }

        return $binary;
    }

    /**
     * @param  resource  $output
     */
    private function writeTriggers(PDO $pdo, $output): void
    {
        try {
            $triggers = $pdo->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC);

            foreach ($triggers as $trigger) {
                $name = (string) $trigger['Trigger'];

                try {
                    $sql = $this->showCreate($pdo, 'TRIGGER', $name);
                    fwrite($output, 'DROP TRIGGER IF EXISTS `'.$this->quoteIdentifier($name)."`;\n".$sql.";\n\n");
                } catch (PDOException) {
                    // Trigger dilewati bila pengguna database tidak punya hak baca.
                }
            }
        } catch (PDOException) {
            // Daftar trigger tidak dapat dibaca dengan hak akses saat ini.
        }
    }

    /**
     * @param  resource  $output
     */
    private function writeRoutines(PDO $pdo, $output): void
    {
        try {
            $statement = $pdo->query(
                'SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()',
            );
            $routines = $statement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($routines as $routine) {
                $name = (string) $routine['ROUTINE_NAME'];
                $type = (string) $routine['ROUTINE_TYPE'];

                try {
                    $sql = $this->showCreate($pdo, $type, $name);
                    fwrite($output, 'DROP '.$type.' IF EXISTS `'.$this->quoteIdentifier($name)."`;\n".$sql.";\n\n");
                } catch (PDOException) {
                    // Routine dilewati bila pengguna database tidak punya hak baca.
                }
            }
        } catch (PDOException) {
            // Daftar routine tidak dapat dibaca dengan hak akses saat ini.
        }
    }

    private function quoteIdentifier(string $identifier): string
    {
        return str_replace('`', '``', $identifier);
    }

    private function optionValue(string $value): string
    {
        return addcslashes($value, "\\\"\n\r\t");
    }

    private function sanitizeError(string $error, string $password, string $defaultsPath): string
    {
        $error = trim($error);

        if ($error === '') {
            return 'tanpa pesan kesalahan';
        }

        if ($password !== '') {
            $error = str_replace($password, '[REDACTED]', $error);
        }

        return str_replace($defaultsPath, '[REDACTED]', $error);
    }

    private function tail(string $path, int $bytes): string
    {
        if (! is_file($path)) {
            return '';
        }

        $size = filesize($path);

        if ($size === false || $size === 0) {
            return '';
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        try {
            fseek($handle, max(0, $size - $bytes));

            return (string) stream_get_contents($handle);
        } finally {
            fclose($handle);
        }
    }

    private function databaseName(): string
    {
        return (string) DB::connection()->getDatabaseName();
    }

    private function databaseVersion(): ?string
    {
        try {
            $row = DB::selectOne('SELECT VERSION() AS version');

            return is_object($row) ? (string) $row->version : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function migrationVersion(): ?string
    {
        try {
            $version = DB::table('migrations')->orderByDesc('id')->value('migration');

            return $version === null ? null : (string) $version;
        } catch (Throwable) {
            return null;
        }
    }
}
