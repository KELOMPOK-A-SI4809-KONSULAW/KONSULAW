<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AlignWorkflowsMigrationTest extends TestCase
{
    private function siapkanSchemaPraMigrasi(): void
    {
        $this->assertSame('sqlite', DB::getDriverName());
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::dropAllTables();

        $migrations = glob(database_path('migrations/*.php')) ?: [];
        sort($migrations);

        foreach ($migrations as $file) {
            if (str_ends_with($file, '2026_12_03_090000_align_workflows_with_final_docs.php')) {
                continue;
            }

            $migration = require $file;
            $migration->up();
        }
    }

    private function jalankanMigrasiTarget(): void
    {
        $migration = require database_path('migrations/2026_12_03_090000_align_workflows_with_final_docs.php');
        $migration->up();
    }

    private function buatUser(string $email, string $statusEkonomi = 'reguler', string $role = 'masyarakat'): int
    {
        return DB::table('users')->insertGetId([
            'nama'           => 'Pengguna Uji',
            'email'          => $email,
            'password'       => Hash::make('password'),
            'role'           => $role,
            'status_akun'    => 'aktif',
            'status_ekonomi' => $statusEkonomi,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);
    }

    public function test_sinkronisasi_status_ekonomi_memakai_record_terbaru_normalisasi_legacy_dan_menjaga_user_tanpa_record(): void
    {
        $this->siapkanSchemaPraMigrasi();

        // 1. User dengan riwayat legacy: disetujui lama, ditolak terbaru -> harus jadi reguler
        $userProBonoLaluReguler = $this->buatUser('a@example.test', 'pro_bono');
        DB::table('verifikasi_ekonomi')->insert([
            [
                'user_id'    => $userProBonoLaluReguler,
                'dokumen'    => 'verifikasi-ekonomi/a-1.pdf',
                'status'     => 'disetujui',
                'created_at' => '2026-12-01 08:00:00',
                'updated_at' => '2026-12-01 08:00:00',
            ],
            [
                'user_id'    => $userProBonoLaluReguler,
                'dokumen'    => 'verifikasi-ekonomi/a-2.pdf',
                'status'     => 'ditolak',
                'created_at' => '2026-12-02 09:00:00',
                'updated_at' => '2026-12-02 09:00:00',
            ],
        ]);

        // 2. User dengan riwayat legacy: ditolak lama, disetujui terbaru -> harus jadi pro_bono
        $userRegulerLaluProBono = $this->buatUser('b@example.test', 'reguler');
        DB::table('verifikasi_ekonomi')->insert([
            [
                'user_id'    => $userRegulerLaluProBono,
                'dokumen'    => 'verifikasi-ekonomi/b-1.pdf',
                'status'     => 'ditolak',
                'created_at' => '2026-12-01 08:00:00',
                'updated_at' => '2026-12-01 08:00:00',
            ],
            [
                'user_id'    => $userRegulerLaluProBono,
                'dokumen'    => 'verifikasi-ekonomi/b-2.pdf',
                'status'     => 'disetujui',
                'created_at' => '2026-12-02 09:00:00',
                'updated_at' => '2026-12-02 09:00:00',
            ],
        ]);

        // 3. Satu record legacy disetujui -> dinormalisasi ke pro_bono & user jadi pro_bono
        $userSatuDisetujui = $this->buatUser('c@example.test', 'pending');
        $idSatuDisetujui = DB::table('verifikasi_ekonomi')->insertGetId([
            'user_id'    => $userSatuDisetujui,
            'dokumen'    => 'verifikasi-ekonomi/c-1.pdf',
            'status'     => 'disetujui',
            'created_at' => '2026-12-01 10:00:00',
            'updated_at' => '2026-12-01 10:00:00',
        ]);

        // 4. Satu record legacy ditolak -> dinormalisasi ke reguler & user jadi reguler
        $userSatuDitolak = $this->buatUser('d@example.test', 'pending');
        $idSatuDitolak = DB::table('verifikasi_ekonomi')->insertGetId([
            'user_id'    => $userSatuDitolak,
            'dokumen'    => 'verifikasi-ekonomi/d-1.pdf',
            'status'     => 'ditolak',
            'created_at' => '2026-12-01 10:00:00',
            'updated_at' => '2026-12-01 10:00:00',
        ]);

        // 5. Tie-breaker deterministik: created_at sama -> id terbesar menang
        $userTieBreaker = $this->buatUser('e@example.test', 'reguler');
        DB::table('verifikasi_ekonomi')->insert([
            [
                'user_id'    => $userTieBreaker,
                'dokumen'    => 'verifikasi-ekonomi/e-1.pdf',
                'status'     => 'ditolak',
                'created_at' => '2026-12-02 12:00:00',
                'updated_at' => '2026-12-02 12:00:00',
            ],
            [
                'user_id'    => $userTieBreaker,
                'dokumen'    => 'verifikasi-ekonomi/e-2.pdf',
                'status'     => 'disetujui',
                'created_at' => '2026-12-02 12:00:00',
                'updated_at' => '2026-12-02 12:00:00',
            ],
        ]);

        // 6. User tanpa record verifikasi: status_ekonomi tidak boleh diubah
        $userTanpaRecordReguler = $this->buatUser('f@example.test', 'reguler');
        $userTanpaRecordProBono = $this->buatUser('g@example.test', 'pro_bono');

        // Jalankan migrasi target
        $this->jalankanMigrasiTarget();

        $this->assertSame('reguler', DB::table('users')->where('id', $userProBonoLaluReguler)->value('status_ekonomi'));
        $this->assertSame('pro_bono', DB::table('users')->where('id', $userRegulerLaluProBono)->value('status_ekonomi'));
        $this->assertSame('pro_bono', DB::table('users')->where('id', $userSatuDisetujui)->value('status_ekonomi'));
        $this->assertSame('reguler', DB::table('users')->where('id', $userSatuDitolak)->value('status_ekonomi'));
        $this->assertSame('pro_bono', DB::table('users')->where('id', $userTieBreaker)->value('status_ekonomi'));
        $this->assertSame('reguler', DB::table('users')->where('id', $userTanpaRecordReguler)->value('status_ekonomi'));
        $this->assertSame('pro_bono', DB::table('users')->where('id', $userTanpaRecordProBono)->value('status_ekonomi'));

        // Normalisasi nilai status di verifikasi_ekonomi
        $this->assertSame('pro_bono', DB::table('verifikasi_ekonomi')->where('id', $idSatuDisetujui)->value('status'));
        $this->assertSame('reguler', DB::table('verifikasi_ekonomi')->where('id', $idSatuDitolak)->value('status'));
        $this->assertSame(8, DB::table('verifikasi_ekonomi')->count());

        // Uji juga saat status sudah memakai 'pro_bono' dan 'reguler' (simulasi Opsi D / re-run parsial):
        // Tambahkan record lebih baru yang berlawanan pada dua user pertama, lalu jalankan ulang migrasi.
        DB::table('verifikasi_ekonomi')->insert([
            'user_id'    => $userProBonoLaluReguler,
            'dokumen'    => 'verifikasi-ekonomi/a-3.pdf',
            'status'     => 'pro_bono',
            'created_at' => '2026-12-03 10:00:00',
            'updated_at' => '2026-12-03 10:00:00',
        ]);
        DB::table('verifikasi_ekonomi')->insert([
            'user_id'    => $userRegulerLaluProBono,
            'dokumen'    => 'verifikasi-ekonomi/b-3.pdf',
            'status'     => 'reguler',
            'created_at' => '2026-12-03 10:00:00',
            'updated_at' => '2026-12-03 10:00:00',
        ]);

        // Set status user sementara menjadi salah agar terbukti sinkronisasi memperbaiki ke record terbaru
        DB::table('users')->where('id', $userProBonoLaluReguler)->update(['status_ekonomi' => 'reguler']);
        DB::table('users')->where('id', $userRegulerLaluProBono)->update(['status_ekonomi' => 'pro_bono']);

        $this->jalankanMigrasiTarget();

        $this->assertSame('pro_bono', DB::table('users')->where('id', $userProBonoLaluReguler)->value('status_ekonomi'));
        $this->assertSame('reguler', DB::table('users')->where('id', $userRegulerLaluProBono)->value('status_ekonomi'));
    }

    public function test_index_pembayaran_unik_konsultasi_dan_idempoten_serta_mempertahankan_data(): void
    {
        $this->siapkanSchemaPraMigrasi();

        $wargaId = $this->buatUser('warga@example.test', 'reguler', 'masyarakat');
        $advokatId = $this->buatUser('advokat@example.test', 'reguler', 'advokat');
        $bidangId = DB::table('bidang_hukum')->insertGetId([
            'nama'       => 'Hukum Perdata',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $konsultasiId = DB::table('konsultasi')->insertGetId([
            'masyarakat_id' => $wargaId,
            'advokat_id'    => $advokatId,
            'bidang_id'     => $bidangId,
            'jenis_layanan' => 'reguler',
            'judul'         => 'Sengketa Kontrak',
            'kronologi'     => 'Kronologi lengkap perkara perdata untuk pengujian migrasi.',
            'status'        => 'diajukan',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $pembayaranId = DB::table('pembayaran')->insertGetId([
            'konsultasi_id' => $konsultasiId,
            'order_id'      => 'ORDER-MIG-001',
            'jumlah'        => 150000,
            'status'        => 'paid',
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);

        $this->assertTrue(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_id_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_status_index'));

        // Eksekusi pertama: schema awal -> baru
        $this->jalankanMigrasiTarget();

        $this->assertFalse(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_id_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_status_index'));
        $this->assertTrue(Schema::hasIndex('kamus_hukum', 'kamus_hukum_istilah_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('ulasan', 'ulasan_konsultasi_unique', 'unique'));

        $pembayaran = DB::table('pembayaran')->where('id', $pembayaranId)->first();
        $this->assertSame('lunas', $pembayaran->status);
        $this->assertSame(150000, (int) $pembayaran->gross_amount);

        // Eksekusi kedua (idempoten): index tujuan sudah ada & unique lama sudah tidak ada
        $this->jalankanMigrasiTarget();

        $this->assertFalse(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_id_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_status_index'));
        $this->assertSame(1, DB::table('pembayaran')->count());
    }

    public function test_migrasi_aman_saat_kolom_prasyarat_after_tidak_ada_dan_index_pembayaran_sudah_parsial(): void
    {
        $this->siapkanSchemaPraMigrasi();

        // Simulasikan kondisi schema parsial pada profil_advokat tanpa kuota_probono
        Schema::dropIfExists('profil_advokat');
        Schema::create('profil_advokat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status_verifikasi', 30)->default('pending');
            $table->timestamps();
        });

        // Simulasikan kondisi pembayaran tanpa unique konsultasi_id dan index status sudah terpasang
        Schema::dropIfExists('pembayaran');
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('konsultasi_id')->constrained('konsultasi')->cascadeOnDelete();
            $table->string('order_id', 100)->unique();
            $table->string('status', 50)->default('pending');
            $table->timestamps();
            $table->index(['konsultasi_id', 'status'], 'pembayaran_konsultasi_status_index');
        });

        $this->jalankanMigrasiTarget();

        $this->assertTrue(Schema::hasColumn('profil_advokat', 'kuota_terpakai'));
        $this->assertTrue(Schema::hasColumns('pembayaran', [
            'gross_amount',
            'payment_type',
            'fraud_status',
            'raw_notification',
            'paid_at',
            'expired_at',
        ]));
        $this->assertTrue(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_status_index'));
        $this->assertFalse(Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_id_unique', 'unique'));
    }
}
