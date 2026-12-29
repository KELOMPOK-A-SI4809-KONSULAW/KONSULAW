<?php

use App\Services\DatabaseBackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

    Artisan::command('inspire', function () {
        $this->comment(Inspiring::quote());
    })->purpose('Display an inspiring quote');

    Schedule::call(function (): void {
        DB::table('profil_advokat')->update(['kuota_terpakai' => 0]);
    })->name('reset-kuota-advokat')
        ->monthlyOn(1, '00:00')
        ->timezone('Asia/Jakarta')
        ->withoutOverlapping();

    Schedule::call(function (): void {
        $now = now();
        $ids = DB::table('konsultasi')->where('status', 'menunggu_pembayaran')
            ->whereNotNull('batas_bayar')->where('batas_bayar', '<=', $now)->pluck('id');
        if ($ids->isNotEmpty()) {
            DB::table('konsultasi')->whereIn('id', $ids)->update(['status' => 'dibatalkan', 'dibatalkan_at' => $now, 'updated_at' => $now]);
            DB::table('pembayaran')->whereIn('konsultasi_id', $ids)->where('status', 'pending')->update(['status' => 'dibatalkan', 'updated_at' => $now]);
        }
    })->name('batalkan-konsultasi-kadaluarsa')
        ->everyMinute()
        ->timezone('Asia/Jakarta')
        ->withoutOverlapping();

    Schedule::call(function (DatabaseBackupService $backupService): void {
        $backupService->buatBackup();
    })->name('backup-database-harian')
        ->dailyAt('02:00')
        ->timezone('Asia/Jakarta')
        ->withoutOverlapping();