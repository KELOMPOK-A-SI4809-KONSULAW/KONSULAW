<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class BackupDatabaseCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'backup:database
        {--connection= : Nama koneksi database yang akan dicadangkan}
        {--disk=local : Disk storage tujuan penyimpanan arsip backup}
        {--retention=14 : Jumlah hari retensi arsip lama (0 untuk menonaktifkan penghapusan)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Membuat arsip cadangan database (.sql.gz) ke folder backups pada storage lokal';

    public function handle(DatabaseBackupService $backupService): int
    {
        $connection = $this->option('connection');
        $disk = (string) ($this->option('disk') ?: 'local');
        $retention = max(0, (int) $this->option('retention'));

        try {
            $hasil = $backupService->buatBackup(
                is_string($connection) && $connection !== '' ? $connection : null,
                $disk,
                $retention
            );
        } catch (Throwable $exception) {
            $this->error('Backup database gagal: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Backup database berhasil disimpan: %s (%d bytes, koneksi: %s).',
            $hasil['path'],
            $hasil['size'],
            $hasil['connection']
        ));

        if ($hasil['deleted_old'] > 0) {
            $this->line("Arsip backup lama yang dihapus: {$hasil['deleted_old']} file.");
        }

        return self::SUCCESS;
    }
}
