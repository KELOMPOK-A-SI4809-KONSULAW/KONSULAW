<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class RestoreDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:restore
        {path : Path relatif file arsip (.sql.gz atau .sql) pada disk storage, misal backups/backup-mysql-20261229-020000.sql.gz}
        {--connection= : Nama koneksi database tujuan}
        {--disk=local : Disk storage tempat arsip disimpan}
        {--force : Jalankan restore tanpa pertanyaan konfirmasi}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Memulihkan database dari arsip backup (.sql.gz/.sql) secara aman terhadap foreign key constraint';

    public function handle(DatabaseBackupService $backupService): int
    {
        $path = (string) $this->argument('path');
        $connection = $this->option('connection');
        $disk = (string) ($this->option('disk') ?: 'local');

        if (! $this->option('force') && ! $this->confirm("Pulihkan database dari arsip '{$path}'? Data saat ini pada tabel target akan ditimpa.")) {
            $this->warn('Proses restore dibatalkan.');

            return self::INVALID;
        }

        try {
            $hasil = $backupService->restoreBackup(
                $path,
                is_string($connection) && $connection !== '' ? $connection : null,
                $disk
            );
        } catch (Throwable $exception) {
            $this->error('Restore database gagal: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Restore database berhasil dari %s (koneksi: %s, driver: %s, pelanggaran FK: %d).',
            $hasil['path'],
            $hasil['connection'],
            $hasil['driver'],
            $hasil['fk_violations']
        ));

        return self::SUCCESS;
    }
}
