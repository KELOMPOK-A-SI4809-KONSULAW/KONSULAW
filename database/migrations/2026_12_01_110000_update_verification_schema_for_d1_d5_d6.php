<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // D1: Konversi data lama 'disetujui' menjadi 'terverifikasi' dan hapus 'disetujui' dari enum
        DB::table('profil_advokat')
            ->where('status_verifikasi', 'disetujui')
            ->update(['status_verifikasi' => 'terverifikasi']);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `profil_advokat` MODIFY COLUMN `status_verifikasi` ENUM('belum_diajukan','pending','terverifikasi','ditolak') NOT NULL DEFAULT 'belum_diajukan'");
        } else {
            Schema::table('profil_advokat', function (Blueprint $table) {
                $table->string('status_verifikasi', 30)->default('belum_diajukan')->change();
            });
        }

        // D6: Tambah kolom audit verifikasi pada profil_advokat
        Schema::table('profil_advokat', function (Blueprint $table) {
            if (! Schema::hasColumn('profil_advokat', 'diajukan_pada')) {
                $table->timestamp('diajukan_pada')->nullable()->after('catatan_verifikasi');
            }
            if (! Schema::hasColumn('profil_advokat', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')
                    ->nullable()
                    ->after('diajukan_pada')
                    ->constrained('users')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('profil_advokat', 'diverifikasi_pada')) {
                $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
            }
        });

        // D5: Tambah kolom judul dan tautan pada tabel notifikasi (pertahankan dibaca_pada)
        if (Schema::hasTable('notifikasi')) {
            Schema::table('notifikasi', function (Blueprint $table) {
                if (! Schema::hasColumn('notifikasi', 'judul')) {
                    $table->string('judul')->nullable()->after('tipe');
                }
                if (! Schema::hasColumn('notifikasi', 'tautan')) {
                    $table->string('tautan')->nullable()->after('isi');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notifikasi')) {
            Schema::table('notifikasi', function (Blueprint $table) {
                foreach (['judul', 'tautan'] as $kolom) {
                    if (Schema::hasColumn('notifikasi', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }

        Schema::table('profil_advokat', function (Blueprint $table) {
            if (Schema::hasColumn('profil_advokat', 'diverifikasi_oleh')) {
                $table->dropConstrainedForeignId('diverifikasi_oleh');
            }
            foreach (['diajukan_pada', 'diverifikasi_pada'] as $kolom) {
                if (Schema::hasColumn('profil_advokat', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `profil_advokat` MODIFY COLUMN `status_verifikasi` ENUM('belum_diajukan','pending','disetujui','terverifikasi','ditolak') NOT NULL DEFAULT 'belum_diajukan'");
        }
    }
};
