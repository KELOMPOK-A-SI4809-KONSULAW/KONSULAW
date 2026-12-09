<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KONSULTASI_STATUSES = [
        'menunggu_pembayaran',
        'diajukan',
        'berlangsung',
        'selesai',
        'ditolak',
        'dibatalkan',
    ];

    public function up(): void
    {
        // 1. Tambah nik & alamat pada tabel users sesuai erd.md
        if (Schema::hasTable('users')) {
            $addNik = ! Schema::hasColumn('users', 'nik');
            $addAlamat = ! Schema::hasColumn('users', 'alamat');

            if ($addNik || $addAlamat) {
                Schema::table('users', function (Blueprint $table) use ($addNik, $addAlamat) {
                    if ($addNik) {
                        $table->string('nik', 20)->nullable();
                    }
                    if ($addAlamat) {
                        $table->text('alamat')->nullable();
                    }
                });
            }
        }

        // 2. Tambah tersedia & rating_rata pada profil_advokat sesuai erd.md, sinkron dari ketersediaan
        if (Schema::hasTable('profil_advokat')) {
            $addTersedia = ! Schema::hasColumn('profil_advokat', 'tersedia');
            $addRatingRata = ! Schema::hasColumn('profil_advokat', 'rating_rata');

            if ($addTersedia || $addRatingRata) {
                Schema::table('profil_advokat', function (Blueprint $table) use ($addTersedia, $addRatingRata) {
                    if ($addTersedia) {
                        $table->boolean('tersedia')->default(true);
                    }
                    if ($addRatingRata) {
                        $table->decimal('rating_rata', 3, 2)->default(0);
                    }
                });
            }

            if ($addTersedia && Schema::hasColumn('profil_advokat', 'ketersediaan')) {
                DB::table('profil_advokat')->update([
                    'tersedia' => DB::raw('ketersediaan'),
                ]);
            }
        }

        // 3. Selaraskan kolom status & index pada tabel konsultasi sesuai erd.md & flowbisnis.md
        if (Schema::hasTable('konsultasi')) {
            if (Schema::hasColumn('konsultasi', 'status')) {
                $driver = DB::getDriverName();
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    DB::statement("ALTER TABLE `konsultasi` MODIFY COLUMN `status` VARCHAR(50) NOT NULL DEFAULT 'menunggu_pembayaran'");
                    $this->normalizeExistingStatuses();
                    $enumList = "'" . implode("','", self::KONSULTASI_STATUSES) . "'";
                    DB::statement("ALTER TABLE `konsultasi` MODIFY COLUMN `status` ENUM({$enumList}) NOT NULL DEFAULT 'menunggu_pembayaran'");
                } elseif ($driver === 'sqlite') {
                    $tableDef = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'konsultasi'");
                    $sql = $tableDef->sql ?? '';

                    // Jika tabel konsultasi masih memakai CHECK constraint lama dari migrasi awal,
                    // bangun ulang tabel konsultasi dengan enum/check 6 status kanonis tanpa kehilangan data.
                    if ($sql !== '' && (str_contains($sql, "'diproses'") || ! str_contains($sql, "'menunggu_pembayaran'"))) {
                        $this->rebuildSqliteKonsultasiTable();
                    } else {
                        $this->normalizeExistingStatuses();
                    }
                }
            }

            if (
                Schema::hasColumns('konsultasi', ['advokat_id', 'status'])
                && ! Schema::hasIndex('konsultasi', 'konsultasi_advokat_status_index')
                && ! Schema::hasIndex('konsultasi', ['advokat_id', 'status'])
            ) {
                Schema::table('konsultasi', function (Blueprint $table) {
                    $table->index(['advokat_id', 'status'], 'konsultasi_advokat_status_index');
                });
            }

            if (
                Schema::hasColumns('konsultasi', ['masyarakat_id', 'status'])
                && ! Schema::hasIndex('konsultasi', 'konsultasi_masyarakat_status_index')
                && ! Schema::hasIndex('konsultasi', ['masyarakat_id', 'status'])
            ) {
                Schema::table('konsultasi', function (Blueprint $table) {
                    $table->index(['masyarakat_id', 'status'], 'konsultasi_masyarakat_status_index');
                });
            }
        }
    }

    private function normalizeExistingStatuses(): void
    {
        DB::table('konsultasi')->where('status', 'diproses')->update(['status' => 'berlangsung']);
        DB::table('konsultasi')->where('status', 'kedaluwarsa')->update(['status' => 'dibatalkan']);

        if (Schema::hasColumn('konsultasi', 'jenis_layanan')) {
            DB::table('konsultasi')
                ->where('status', 'menunggu_tanggapan')
                ->where('jenis_layanan', 'pro_bono')
                ->update(['status' => 'diajukan']);
            DB::table('konsultasi')
                ->where('status', 'menunggu_tanggapan')
                ->where('jenis_layanan', 'reguler')
                ->update(['status' => 'menunggu_pembayaran']);
        }
    }

    private function rebuildSqliteKonsultasiTable(): void
    {
        $existingColumns = Schema::getColumnListing('konsultasi');
        $rows = DB::table('konsultasi')->get();

        $hasTarif = in_array('tarif', $existingColumns, true);
        $hasDiterimaAt = in_array('diterima_at', $existingColumns, true);
        $hasSelesaiAt = in_array('selesai_at', $existingColumns, true);
        $hasDibatalkanAt = in_array('dibatalkan_at', $existingColumns, true);

        Schema::disableForeignKeyConstraints();
        DB::statement('PRAGMA legacy_alter_table = ON');
        Schema::dropIfExists('konsultasi_temp_sync');
        Schema::rename('konsultasi', 'konsultasi_temp_sync');

        Schema::create('konsultasi', function (Blueprint $table) use (
            $hasTarif,
            $hasDiterimaAt,
            $hasSelesaiAt,
            $hasDibatalkanAt
        ) {
            $table->id();
            $table->foreignId('masyarakat_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('advokat_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('bidang_id')
                ->constrained('bidang_hukum')
                ->cascadeOnDelete();
            $table->enum('jenis_layanan', ['reguler', 'pro_bono']);
            if ($hasTarif) {
                $table->unsignedInteger('tarif')->default(0);
            }
            $table->string('judul', 255);
            $table->text('kronologi');
            $table->text('pertanyaan_hukum')->nullable();
            $table->text('lampiran')->nullable();
            $table->enum('status', self::KONSULTASI_STATUSES)->default('menunggu_pembayaran');
            $table->text('alasan_penolakan')->nullable();
            if ($hasDiterimaAt) {
                $table->timestamp('diterima_at')->nullable();
            }
            if ($hasSelesaiAt) {
                $table->timestamp('selesai_at')->nullable();
            }
            if ($hasDibatalkanAt) {
                $table->timestamp('dibatalkan_at')->nullable();
            }
            $table->timestamp('batas_bayar')->nullable();
            $table->timestamps();
        });

        $targetColumns = Schema::getColumnListing('konsultasi');
        $copyColumns = array_values(array_intersect($existingColumns, $targetColumns));

        foreach ($rows as $row) {
            $payload = [];
            foreach ($copyColumns as $col) {
                $payload[$col] = $row->{$col};
            }

            if (isset($payload['status'])) {
                $payload['status'] = match ($payload['status']) {
                    'diproses'           => 'berlangsung',
                    'kedaluwarsa'        => 'dibatalkan',
                    'menunggu_tanggapan' => (($payload['jenis_layanan'] ?? 'reguler') === 'pro_bono' ? 'diajukan' : 'menunggu_pembayaran'),
                    default              => in_array($payload['status'], self::KONSULTASI_STATUSES, true) ? $payload['status'] : 'diajukan',
                };
            }

            DB::table('konsultasi')->insert($payload);
        }

        Schema::dropIfExists('konsultasi_temp_sync');
        DB::statement('PRAGMA legacy_alter_table = OFF');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Pertahankan kolom dan enum kanonis untuk menghindari kehilangan data aktif.
    }
};
