<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use PDO;
use PDOException;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class DatabaseRestorer
{
    /**
     * @return array{method: string, statements: int}
     */
    public function restore(string $sqlPath, string $database, string $method = 'auto'): array
    {
        $method = $this->resolveMethod($method);

        if ($method === 'mysql') {
            $this->restoreWithMysql($sqlPath, $database);

            return ['method' => 'mysql', 'statements' => 0];
        }

        $statements = $this->restoreWithPdo($sqlPath, $database);

        return ['method' => 'pdo', 'statements' => $statements];
    }

    public function resolveMethod(string $method): string
    {
        if (! in_array($method, ['auto', 'mysql', 'pdo'], true)) {
            throw new RuntimeException('Metode restore database tidak dikenal.');
        }

        if ($method === 'auto') {
            return $this->mysqlPath() === null ? 'pdo' : 'mysql';
        }

        if ($method === 'mysql' && $this->mysqlPath() === null) {
            throw new RuntimeException('Klien mysql tidak tersedia.');
        }

        return $method;
    }

    public function mysqlPath(): ?string
    {
        $found = (new ExecutableFinder)->find('mysql');

        if (is_string($found) && is_file($found)) {
            return $found;
        }

        $candidates = DIRECTORY_SEPARATOR === '\\'
            ? glob('C:\\laragon\\bin\\mysql\\*\\bin\\mysql.exe') ?: []
            : ['/usr/bin/mysql', '/usr/local/bin/mysql', '/opt/homebrew/bin/mysql'];

        rsort($candidates);

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    public function emptyDatabase(PDO $pdo, string $database): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

        try {
            $views = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($views as $view) {
                $pdo->exec('DROP VIEW IF EXISTS `'.$this->quoteIdentifier((string) $view).'`');
            }

            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $pdo->exec('DROP TABLE IF EXISTS `'.$this->quoteIdentifier((string) $table).'`');
            }

            $routines = $pdo->prepare(
                'SELECT ROUTINE_NAME, ROUTINE_TYPE FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = ?',
            );
            $routines->execute([$database]);

            foreach ($routines->fetchAll(PDO::FETCH_ASSOC) as $routine) {
                $type = strtoupper((string) $routine['ROUTINE_TYPE']);

                if (in_array($type, ['PROCEDURE', 'FUNCTION'], true)) {
                    $pdo->exec('DROP '.$type.' IF EXISTS `'.$this->quoteIdentifier((string) $routine['ROUTINE_NAME']).'`');
                }
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    private function restoreWithMysql(string $sqlPath, string $database): void
    {
        $binary = $this->mysqlPath();

        if ($binary === null) {
            throw new RuntimeException('Klien mysql tidak tersedia.');
        }

        $this->emptyDatabase($this->targetPdo($database), $database);
        $config = $this->connectionConfig();
        $defaultsPath = tempnam(sys_get_temp_dir(), 'dbrestore-');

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

        $input = fopen($sqlPath, 'rb');

        if ($input === false) {
            @unlink($defaultsPath);

            throw new RuntimeException('File SQL restore tidak dapat dibuka.');
        }

        try {
            $process = new Process([
                $binary,
                '--defaults-extra-file='.$defaultsPath,
                '--database='.$database,
                '--default-character-set=utf8mb4',
            ]);
            $process->setInput($input);
            $process->setTimeout(3600);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new RuntimeException('Restore mysql gagal: '.$this->sanitizeError(
                    $process->getErrorOutput(),
                    (string) ($config['password'] ?? ''),
                    $defaultsPath,
                ));
            }
        } finally {
            fclose($input);
            @unlink($defaultsPath);
        }
    }

    private function restoreWithPdo(string $sqlPath, string $database): int
    {
        $pdo = $this->targetPdo($database);

        if (filesize($sqlPath) === false) {
            throw new RuntimeException('File SQL restore tidak ditemukan.');
        }

        $sql = file_get_contents($sqlPath);

        if ($sql === false) {
            throw new RuntimeException('File SQL restore tidak dapat dibaca.');
        }

        $this->emptyDatabase($pdo, $database);
        $statements = $this->statements($sql);

        foreach ($statements as $statement) {
            $pdo->exec($statement);
        }

        return count($statements);
    }

    private function targetPdo(string $database): PDO
    {
        $config = $this->connectionConfig();

        $dsn = ! empty($config['unix_socket'])
            ? "mysql:unix_socket={$config['unix_socket']};dbname={$database};charset=utf8mb4"
            : "mysql:host={$config['host']};port={$config['port']};dbname={$database};charset=utf8mb4";

        try {
            return new PDO(
                $dsn,
                (string) ($config['username'] ?? 'root'),
                (string) ($config['password'] ?? ''),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ],
            );
        } catch (PDOException $exception) {
            throw new RuntimeException('Database tujuan tidak dapat dihubungi.', 0, $exception);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function connectionConfig(): array
    {
        return DB::connection()->getConfig();
    }

    /**
     * @return list<string>
     */
    private function statements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $quote = null;
        $lineComment = false;
        $blockComment = false;

        for ($index = 0; $index < $length; $index++) {
            $character = $sql[$index];
            $next = $sql[$index + 1] ?? '';

            if ($lineComment) {
                if ($character === "\n") {
                    $lineComment = false;
                    $buffer .= $character;
                }

                continue;
            }

            if ($blockComment) {
                if ($character === '*' && $next === '/') {
                    $blockComment = false;
                    $index++;
                }

                continue;
            }

            if ($quote !== null) {
                $buffer .= $character;

                if ($character === '\\' && $quote !== '`') {
                    if ($next !== '') {
                        $buffer .= $next;
                        $index++;
                    }

                    continue;
                }

                if ($character === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $index++;
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                $buffer .= $character;

                continue;
            }

            if ($character === '-' && $next === '-') {
                $third = $sql[$index + 2] ?? '';

                if ($third === '' || $third === ' ' || $third === "\t" || $third === "\n") {
                    $lineComment = true;
                    $index++;

                    continue;
                }
            }

            if ($character === '#') {
                $lineComment = true;

                continue;
            }

            if ($character === '/' && $next === '*') {
                $blockComment = true;
                $index++;

                continue;
            }

            if ($character === ';') {
                $statement = trim($buffer);

                if ($statement !== '') {
                    $statements[] = $statement;
                }

                $buffer = '';

                continue;
            }

            $buffer .= $character;
        }

        $statement = trim($buffer);

        if ($statement !== '') {
            $statements[] = $statement;
        }

        return $statements;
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
}
