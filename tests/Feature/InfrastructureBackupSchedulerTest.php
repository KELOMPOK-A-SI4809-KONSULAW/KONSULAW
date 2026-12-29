<?php

namespace Tests\Feature;

use App\Models\BidangHukum;
use App\Models\Konsultasi;
use App\Models\Pembayaran;
use App\Models\ProfilAdvokat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InfrastructureBackupSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private function buatProfilAdvokat(int $kuotaTerpakai = 2): ProfilAdvokat
    {
        $advokat = User::factory()->create([
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        return ProfilAdvokat::create([
            'user_id' => $advokat->id,
            'tarif_konsultasi' => 175000,
            'kuota_probono' => 3,
            'kuota_terpakai' => $kuotaTerpakai,
            'tersedia' => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);
    }

    public function test_scheduler_mereset_kuota_pada_tanggal_satu(): void
    {
        $profil = $this->buatProfilAdvokat(2);

        // Event memakai withoutOverlapping, jadi bersihkan lock cache untuk tes.
        Cache::flush();

        $this->travelTo(
            now()->setTimezone('Asia/Jakarta')
                ->startOfMonth()
                ->startOfDay()
        );

        $this->artisan('schedule:run')
            ->assertSuccessful();

        $this->assertSame(
            0,
            $profil->fresh()->kuota_terpakai,
            'Scheduler seharusnya mereset kuota advokat pada tanggal 1 pukul 00:00 WIB.'
        );
    }

    public function test_scheduler_tidak_mereset_kuota_di_luar_tanggal_satu(): void
    {
        $profil = $this->buatProfilAdvokat(2);

        Cache::flush();

        $this->travelTo(
            now()->setTimezone('Asia/Jakarta')
                ->startOfMonth()
                ->addDays(2)
                ->startOfDay()
        );

        $this->artisan('schedule:run')
            ->assertSuccessful();

        $this->assertSame(
            2,
            $profil->fresh()->kuota_terpakai,
            'Kuota tidak seharusnya direset di luar jadwal bulanan.'
        );
    }

    public function test_scheduler_membatalkan_konsultasi_dan_pembayaran_yang_lewat_batas(): void
    {
        $this->travelTo(
            now()->setTimezone('Asia/Jakarta')
                ->startOfMonth()
                ->addDays(2)
                ->setTime(12, 0)
        );

        $advokat = User::factory()->create([
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        $warga = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $bidang = BidangHukum::create([
            'nama' => 'Hukum Perdata',
        ]);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => 'Konsultasi uji scheduler',
            'kronologi' => 'Data untuk menguji batas waktu pembayaran.',
            'status' => 'menunggu_pembayaran',
            'batas_bayar' => now()->subMinute(),
        ]);

        $pembayaran = Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-CRON-TEST-001',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'pending',
        ]);

        Cache::flush();

        $this->artisan('schedule:run')
            ->assertSuccessful();

        $this->assertSame(
            'dibatalkan',
            $konsultasi->fresh()->status
        );

        $this->assertSame(
            'dibatalkan',
            $pembayaran->fresh()->status
        );
    }

    public function test_perintah_backup_membuat_file_arsip_database(): void
    {
        Storage::fake('local');

        /*
         * KONTRAK TES:
         * Mengasumsikan ada perintah `backup:database` yang menulis
         * arsip `.sql.gz` ke disk local di folder `backups/`.
         *
         * Pada kode proyek saat ini perintah ini belum tersedia,
         * jadi tes ini diperkirakan gagal sampai implementasi backup dibuat.
         */
        $this->artisan('backup:database')
            ->assertSuccessful();

        $files = Storage::disk('local')->allFiles('backups');

        $this->assertNotEmpty(
            $files,
            'Perintah backup seharusnya menghasilkan file di folder backups.'
        );

        $backupFile = collect($files)
            ->first(fn(string $file) => str_ends_with($file, '.sql.gz'));

        $this->assertNotNull(
            $backupFile,
            'File backup seharusnya berformat .sql.gz.'
        );

        $this->assertGreaterThan(
            0,
            Storage::disk('local')->size($backupFile),
            'File backup tidak boleh kosong.'
        );
    }

    public function test_arsip_backup_dapat_direstore_tanpa_kendala_foreign_key(): void
    {
        Storage::fake('local');

        $advokat = User::factory()->create([
            'role' => 'advokat',
            'status_akun' => 'aktif',
        ]);

        ProfilAdvokat::create([
            'user_id' => $advokat->id,
            'tarif_konsultasi' => 200000,
            'kuota_probono' => 3,
            'kuota_terpakai' => 1,
            'tersedia' => true,
            'status_verifikasi' => ProfilAdvokat::STATUS_TERVERIFIKASI,
        ]);

        $warga = User::factory()->create([
            'role' => 'masyarakat',
            'status_akun' => 'aktif',
        ]);

        $bidang = BidangHukum::create([
            'nama' => 'Hukum Pidana',
        ]);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 200000,
            'judul' => 'Uji Restore Backup Konsulaw',
            'kronologi' => 'Memastikan relasi foreign key pulih mulus saat restore.',
            'status' => 'diajukan',
        ]);

        Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-RESTORE-TEST-001',
            'gross_amount' => 200000,
            'jumlah' => 200000,
            'status' => 'lunas',
        ]);

        $this->artisan('backup:database')
            ->assertSuccessful();

        $backupFile = collect(Storage::disk('local')->allFiles('backups'))
            ->first(fn (string $file) => str_ends_with($file, '.sql.gz'));

        $this->assertNotNull($backupFile);

        $compressed = Storage::disk('local')->get($backupFile);
        $sql = gzdecode($compressed);

        $this->assertIsString($sql);
        $this->assertStringContainsString('PRAGMA foreign_keys=OFF;', $sql);
        $this->assertStringContainsString('PRAGMA foreign_keys=ON;', $sql);
        $this->assertStringContainsString('KSL-RESTORE-TEST-001', $sql);

        $restorePdo = new \PDO('sqlite::memory:');
        $restorePdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $restorePdo->exec('PRAGMA foreign_keys = ON;');
        $restorePdo->exec($sql);

        $fkViolations = $restorePdo->query('PRAGMA foreign_key_check;')->fetchAll(\PDO::FETCH_ASSOC);
        $this->assertSame([], $fkViolations, 'Restore database tidak boleh menimbulkan pelanggaran foreign key.');

        $restoredOrderId = $restorePdo->query("SELECT order_id FROM pembayaran WHERE order_id = 'KSL-RESTORE-TEST-001'")->fetchColumn();
        $this->assertSame('KSL-RESTORE-TEST-001', $restoredOrderId);

        $restoredJudul = $restorePdo->query("SELECT judul FROM konsultasi WHERE id = {$konsultasi->id}")->fetchColumn();
        $this->assertSame('Uji Restore Backup Konsulaw', $restoredJudul);
    }

    public function test_scheduler_menjalankan_backup_database_harian_pukul_dua_pagi(): void
    {
        Storage::fake('local');
        Cache::flush();

        $this->travelTo(
            now()->setTimezone('Asia/Jakarta')
                ->startOfMonth()
                ->addDays(3)
                ->setTime(2, 0)
        );

        $this->artisan('schedule:run')
            ->assertSuccessful();

        $backupFile = collect(Storage::disk('local')->allFiles('backups'))
            ->first(fn (string $file) => str_ends_with($file, '.sql.gz'));

        $this->assertNotNull(
            $backupFile,
            'Scheduler harian pukul 02:00 WIB seharusnya menjalankan backup:database dan membuat file .sql.gz.'
        );
    }

    public function test_command_backup_restore_memulihkan_data_tanpa_error_foreign_key_dan_file_infra_tersedia(): void
    {
        Storage::fake('local');

        $advokat = User::factory()->create(['role' => 'advokat', 'status_akun' => 'aktif']);
        $warga = User::factory()->create(['role' => 'masyarakat', 'status_akun' => 'aktif']);
        $bidang = BidangHukum::create(['nama' => 'Hukum Agraria']);

        $konsultasi = Konsultasi::create([
            'masyarakat_id' => $warga->id,
            'advokat_id' => $advokat->id,
            'bidang_id' => $bidang->id,
            'jenis_layanan' => 'reguler',
            'tarif' => 175000,
            'judul' => 'Data Sebelum Restore CLI',
            'kronologi' => 'Data untuk verifikasi command backup:restore.',
            'status' => 'diajukan',
        ]);

        Pembayaran::create([
            'konsultasi_id' => $konsultasi->id,
            'order_id' => 'KSL-RESTORE-CLI-001',
            'gross_amount' => 175000,
            'jumlah' => 175000,
            'status' => 'lunas',
        ]);

        $this->artisan('backup:database')->assertSuccessful();

        $backupFile = collect(Storage::disk('local')->allFiles('backups'))
            ->first(fn (string $file) => str_ends_with($file, '.sql.gz'));
        $this->assertNotNull($backupFile);

        // Pulihkan arsip ke koneksi SQLite target terpisah (tanpa outer transaction RefreshDatabase)
        config([
            'database.connections.sqlite_restore_target' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);

        $this->artisan('backup:restore', [
            'path' => $backupFile,
            '--connection' => 'sqlite_restore_target',
            '--force' => true,
        ])->assertSuccessful();

        $restoredConn = \Illuminate\Support\Facades\DB::connection('sqlite_restore_target');
        $this->assertSame(
            'KSL-RESTORE-CLI-001',
            $restoredConn->table('pembayaran')->where('order_id', 'KSL-RESTORE-CLI-001')->value('order_id')
        );
        $this->assertSame(
            'Data Sebelum Restore CLI',
            $restoredConn->table('konsultasi')->where('judul', 'Data Sebelum Restore CLI')->value('judul')
        );

        // Pastikan konfigurasi HTTPS/SSL & script deploy/backup tersedia (TR-05 & NFR-03)
        $this->assertIsBool(config('app.force_https'));
        $this->assertFileExists(base_path('scripts/backup-db.sh'));
        $this->assertFileExists(base_path('scripts/restore-db.sh'));
        $this->assertFileExists(base_path('deploy/nginx-konsulaw-ssl.conf'));
        $this->assertFileExists(base_path('docs/panduan_infrastruktur_ssl_backup.md'));
    }
}