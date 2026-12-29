<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class DatabaseBackupService
{
    private const BACKUP_DIRECTORY = 'backups';

    /**
     * Membuat arsip backup database berformat .sql.gz dan menyimpannya ke disk storage.
     *
     * @return array{path: string, size: int, connection: string, driver: string, deleted_old: int}
     */
    public function buatBackup(?string $connectionName = null, string $disk = 'local', int $retentionDays = 14): array
    {
        $resolvedConnection = $connectionName ?: (string) config('database.default');
        $config = config("database.connections.{$resolvedConnection}");

        if (! is_array($config) || empty($config['driver'])) {
            throw new RuntimeException("Konfigurasi koneksi database '{$resolvedConnection}' tidak ditemukan.");
        }

        $driver = strtolower((string) $config['driver']);
        $connection = DB::connection($resolvedConnection);

        $sql = match ($driver) {
            'sqlite' => $this->dumpSqlite($connection, $resolvedConnection),
            'mysql', 'mariadb' => $this->dumpMysql($connection, $config, $resolvedConnection),
            default => throw new RuntimeException("Driver database '{$driver}' belum didukung untuk backup otomatis."),
        };

        $compressed = gzencode($sql, 9);
        if ($compressed === false || $compressed === '') {
            throw new RuntimeException('Gagal mengompresi hasil backup database ke format gzip.');
        }

        $storage = Storage::disk($disk);
        $path = $this->tentukanPathBackup($storage, $resolvedConnection);

        if (! $storage->put($path, $compressed)) {
            throw new RuntimeException("Gagal menyimpan file backup ke '{$path}' pada disk '{$disk}'.");
        }

        $deletedOld = $retentionDays > 0
            ? $this->bersihkanBackupLama($storage, $retentionDays, $path)
            : 0;

        return [
            'path' => $path,
            'size' => strlen($compressed),
            'connection' => $resolvedConnection,
            'driver' => $driver,
            'deleted_old' => $deletedOld,
        ];
    }

    /**
     * Memulihkan database dari arsip backup (.sql.gz atau .sql) secara aman terhadap foreign key constraint (NFR-03).
     *
     * @return array{path: string, connection: string, driver: string, fk_violations: int}
     */
    public function restoreBackup(string $path, ?string $connectionName = null, string $disk = 'local'): array
    {
        $resolvedConnection = $connectionName ?: (string) config('database.default');
        $config = config("database.connections.{$resolvedConnection}");

        if (! is_array($config) || empty($config['driver'])) {
            throw new RuntimeException("Konfigurasi koneksi database '{$resolvedConnection}' tidak ditemukan.");
        }

        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            throw new RuntimeException("File arsip backup '{$path}' tidak ditemukan pada disk '{$disk}'.");
        }

        $rawContent = $storage->get($path);
        if (! is_string($rawContent) || $rawContent === '') {
            throw new RuntimeException("File arsip backup '{$path}' kosong.");
        }

        $sql = str_ends_with(strtolower($path), '.gz') ? @gzdecode($rawContent) : $rawContent;
        if (! is_string($sql) || trim($sql) === '') {
            throw new RuntimeException("File arsip backup '{$path}' rusak atau gagal didekompresi.");
        }

        $driver = strtolower((string) $config['driver']);
        $connection = DB::connection($resolvedConnection);

        $fkViolations = match ($driver) {
            'sqlite' => $this->restoreSqlite($connection, $sql),
            'mysql', 'mariadb' => $this->restoreMysql($connection, $config, $sql),
            default => throw new RuntimeException("Driver database '{$driver}' belum didukung untuk restore otomatis."),
        };

        return [
            'path' => $path,
            'connection' => $resolvedConnection,
            'driver' => $driver,
            'fk_violations' => $fkViolations,
        ];
    }

    private function restoreSqlite(Connection $connection, string $sql): int
    {
        $pdo = $connection->getPdo();
        $alreadyInTransaction = $pdo->inTransaction();

        if ($alreadyInTransaction) {
            $pdo->exec('PRAGMA defer_foreign_keys = ON;');
            $sqlToRun = (string) preg_replace('/^\s*(BEGIN\s+TRANSACTION|COMMIT)\s*;\s*$/im', '', $sql);
        } else {
            $pdo->exec('PRAGMA foreign_keys = OFF;');
            $sqlToRun = $sql;
        }

        try {
            $pdo->exec($sqlToRun);
        } catch (Throwable $exception) {
            if (! $alreadyInTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if (! $alreadyInTransaction) {
                $pdo->exec('PRAGMA foreign_keys = ON;');
            }
            throw new RuntimeException('Gagal melakukan restore SQLite: ' . $exception->getMessage(), 0, $exception);
        }

        if (! $alreadyInTransaction) {
            $pdo->exec('PRAGMA foreign_keys = ON;');
        }

        $violations = $pdo->query('PRAGMA foreign_key_check;')->fetchAll(PDO::FETCH_ASSOC);

        if ($violations !== []) {
            throw new RuntimeException('Restore selesai tetapi ditemukan ' . count($violations) . ' pelanggaran foreign key.');
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function restoreMysql(Connection $connection, array $config, string $sql): int
    {
        $wrappedSql = "SET FOREIGN_KEY_CHECKS=0;\n{$sql}\nSET FOREIGN_KEY_CHECKS=1;\n";

        $binary = $this->temukanBinaryMysqlClient();
        $database = (string) ($config['database'] ?? '');

        if ($binary !== null && $database !== '') {
            $command = [
                $binary,
                '--host=' . (string) ($config['host'] ?? '127.0.0.1'),
                '--port=' . (string) ($config['port'] ?? '3306'),
                '--user=' . (string) ($config['username'] ?? ''),
                $database,
            ];

            $env = array_merge($_ENV, [
                'MYSQL_PWD' => (string) ($config['password'] ?? ''),
            ]);

            $process = new Process($command, null, $env, $wrappedSql, 300);
            $process->run();

            if ($process->isSuccessful()) {
                return 0;
            }
        }

        $pdo = $connection->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');

        try {
            $pdo->exec($sql);
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
        }

        return 0;
    }

    private function temukanBinaryMysqlClient(): ?string
    {
        $configured = env('MYSQL_CLIENT_PATH');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = DIRECTORY_SEPARATOR === '\\'
            ? ['mysql', 'C:\\xampp\\mysql\\bin\\mysql.exe']
            : ['mysql', '/usr/bin/mysql', '/usr/local/bin/mysql'];

        foreach ($candidates as $candidate) {
            if (str_contains($candidate, DIRECTORY_SEPARATOR)) {
                if (is_file($candidate)) {
                    return $candidate;
                }

                continue;
            }

            try {
                $check = new Process([$candidate, '--version']);
                $check->run();
                if ($check->isSuccessful()) {
                    return $candidate;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function dumpSqlite(Connection $connection, string $connectionName): string
    {
        $pdo = $connection->getPdo();
        $lines = [
            '-- Konsulaw Database Backup',
            "-- Connection: {$connectionName} (sqlite)",
            '-- Generated At: ' . now('Asia/Jakarta')->toIso8601String(),
            '',
            'PRAGMA foreign_keys=OFF;',
            'BEGIN TRANSACTION;',
            '',
        ];

        $tables = $pdo->query(
            "SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND sql IS NOT NULL ORDER BY name"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($tables as $table) {
            $tableName = (string) $table['name'];
            $quotedTable = $this->quoteSqliteIdentifier($tableName);

            $lines[] = "-- Table: {$tableName}";
            $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";
            $lines[] = rtrim((string) $table['sql'], "; \r\n\t") . ';';

            $rowsStatement = $pdo->query("SELECT * FROM {$quotedTable}");
            while (($row = $rowsStatement->fetch(PDO::FETCH_ASSOC)) !== false) {
                $columns = array_map(
                    fn (string $col): string => $this->quoteSqliteIdentifier($col),
                    array_keys($row)
                );
                $values = array_map(
                    fn (mixed $value): string => $this->formatSqlValue($pdo, $value, 'sqlite'),
                    array_values($row)
                );

                $lines[] = sprintf(
                    'INSERT INTO %s (%s) VALUES (%s);',
                    $quotedTable,
                    implode(', ', $columns),
                    implode(', ', $values)
                );
            }

            $lines[] = '';
        }

        $objects = $pdo->query(
            "SELECT type, name, sql FROM sqlite_master
             WHERE type IN ('index', 'view', 'trigger')
               AND name NOT LIKE 'sqlite_%'
               AND sql IS NOT NULL
             ORDER BY CASE type WHEN 'index' THEN 1 WHEN 'view' THEN 2 ELSE 3 END, name"
        )->fetchAll(PDO::FETCH_ASSOC);

        foreach ($objects as $object) {
            $objectType = strtoupper((string) $object['type']);
            $quotedName = $this->quoteSqliteIdentifier((string) $object['name']);
            $lines[] = "DROP {$objectType} IF EXISTS {$quotedName};";
            $lines[] = rtrim((string) $object['sql'], "; \r\n\t") . ';';
        }

        $lines[] = '';
        $lines[] = 'COMMIT;';
        $lines[] = 'PRAGMA foreign_keys=ON;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function dumpMysql(Connection $connection, array $config, string $connectionName): string
    {
        $viaBinary = $this->cobaMysqldump($config);
        if ($viaBinary !== null) {
            return $viaBinary;
        }

        return $this->dumpMysqlViaPdo($connection, $connectionName);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function cobaMysqldump(array $config): ?string
    {
        $database = (string) ($config['database'] ?? '');
        if ($database === '') {
            return null;
        }

        $binary = $this->temukanBinaryMysqldump();
        if ($binary === null) {
            return null;
        }

        $command = [
            $binary,
            '--host=' . (string) ($config['host'] ?? '127.0.0.1'),
            '--port=' . (string) ($config['port'] ?? '3306'),
            '--user=' . (string) ($config['username'] ?? ''),
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--hex-blob',
            $database,
        ];

        $env = array_merge($_ENV, [
            'MYSQL_PWD' => (string) ($config['password'] ?? ''),
        ]);

        try {
            $process = new Process($command, null, $env, null, 300);
            $process->run();

            if (! $process->isSuccessful()) {
                return null;
            }

            $output = $process->getOutput();

            return trim($output) !== '' ? $output : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function temukanBinaryMysqldump(): ?string
    {
        $configured = env('MYSQLDUMP_PATH');
        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = DIRECTORY_SEPARATOR === '\\'
            ? ['mysqldump', 'C:\\xampp\\mysql\\bin\\mysqldump.exe']
            : ['mysqldump', '/usr/bin/mysqldump', '/usr/local/bin/mysqldump'];

        foreach ($candidates as $candidate) {
            if (str_contains($candidate, DIRECTORY_SEPARATOR)) {
                if (is_file($candidate)) {
                    return $candidate;
                }

                continue;
            }

            try {
                $check = new Process([$candidate, '--version']);
                $check->run();
                if ($check->isSuccessful()) {
                    return $candidate;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return null;
    }

    private function dumpMysqlViaPdo(Connection $connection, string $connectionName): string
    {
        $pdo = $connection->getPdo();
        $lines = [
            '-- Konsulaw Database Backup (PDO fallback)',
            "-- Connection: {$connectionName} (mysql)",
            '-- Generated At: ' . now('Asia/Jakarta')->toIso8601String(),
            '',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS=0;',
            '',
        ];

        $tables = [];
        $views = [];
        foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $entry) {
            $name = (string) $entry[0];
            $type = strtoupper((string) ($entry[1] ?? 'BASE TABLE'));
            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }

        foreach ($tables as $tableName) {
            $quotedTable = $this->quoteMysqlIdentifier($tableName);
            $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_ASSOC);
            $createSql = (string) ($createRow['Create Table'] ?? '');

            if ($createSql === '') {
                continue;
            }

            $lines[] = "-- Table: {$tableName}";
            $lines[] = "DROP TABLE IF EXISTS {$quotedTable};";
            $lines[] = rtrim($createSql, "; \r\n\t") . ';';

            $rowsStatement = $pdo->query("SELECT * FROM {$quotedTable}");
            while (($row = $rowsStatement->fetch(PDO::FETCH_ASSOC)) !== false) {
                $columns = array_map(
                    fn (string $col): string => $this->quoteMysqlIdentifier($col),
                    array_keys($row)
                );
                $values = array_map(
                    fn (mixed $value): string => $this->formatSqlValue($pdo, $value, 'mysql'),
                    array_values($row)
                );

                $lines[] = sprintf(
                    'INSERT INTO %s (%s) VALUES (%s);',
                    $quotedTable,
                    implode(', ', $columns),
                    implode(', ', $values)
                );
            }

            $lines[] = '';
        }

        foreach ($views as $viewName) {
            $quotedView = $this->quoteMysqlIdentifier($viewName);
            $createRow = $pdo->query("SHOW CREATE VIEW {$quotedView}")->fetch(PDO::FETCH_ASSOC);
            $createSql = (string) ($createRow['Create View'] ?? '');

            if ($createSql !== '') {
                $lines[] = "DROP VIEW IF EXISTS {$quotedView};";
                $lines[] = rtrim($createSql, "; \r\n\t") . ';';
                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function formatSqlValue(PDO $pdo, mixed $value, string $driver): string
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

        $stringValue = (string) $value;
        if (str_contains($stringValue, "\0") || ! mb_check_encoding($stringValue, 'UTF-8')) {
            return $driver === 'sqlite'
                ? "X'" . bin2hex($stringValue) . "'"
                : '0x' . bin2hex($stringValue);
        }

        return $pdo->quote($stringValue);
    }

    private function quoteSqliteIdentifier(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    private function quoteMysqlIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function tentukanPathBackup($storage, string $connectionName): string
    {
        $safeConnection = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $connectionName) ?: 'database';
        $timestamp = now('Asia/Jakarta')->format('Ymd-His');
        $base = self::BACKUP_DIRECTORY . "/backup-{$safeConnection}-{$timestamp}";
        $path = "{$base}.sql.gz";

        $suffix = 1;
        while ($storage->exists($path)) {
            $path = "{$base}-{$suffix}.sql.gz";
            $suffix++;
        }

        return $path;
    }

    private function bersihkanBackupLama($storage, int $retentionDays, string $excludePath): int
    {
        $cutoff = now()->subDays($retentionDays)->timestamp;
        $deleted = 0;

        foreach ($storage->files(self::BACKUP_DIRECTORY) as $file) {
            if ($file === $excludePath || ! str_ends_with($file, '.sql.gz')) {
                continue;
            }

            if ($storage->lastModified($file) < $cutoff) {
                $storage->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
