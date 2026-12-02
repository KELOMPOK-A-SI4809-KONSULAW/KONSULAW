<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('profil_advokat') && ! Schema::hasColumn('profil_advokat', 'kuota_terpakai')) {
            Schema::table('profil_advokat', function (Blueprint $table) {
                $table->unsignedInteger('kuota_terpakai')->default(0)->after('kuota_probono');
            });
        }

        if (Schema::hasTable('konsultasi') && ! Schema::hasColumn('konsultasi', 'tarif')) {
            Schema::table('konsultasi', function (Blueprint $table) {
                $table->unsignedInteger('tarif')->default(0)->after('jenis_layanan');
            });
        }
        if (Schema::hasTable('konsultasi') && ! Schema::hasColumn('konsultasi', 'diterima_at')) {
            Schema::table('konsultasi', fn (Blueprint $table) => $table->timestamp('diterima_at')->nullable());
        }
        if (Schema::hasTable('konsultasi')) {
            Schema::table('konsultasi', function (Blueprint $table) {
                if (! Schema::hasColumn('konsultasi', 'selesai_at')) $table->timestamp('selesai_at')->nullable();
                if (! Schema::hasColumn('konsultasi', 'dibatalkan_at')) $table->timestamp('dibatalkan_at')->nullable();
            });
        }

        if (Schema::hasTable('pembayaran')) {
            Schema::table('pembayaran', function (Blueprint $table) {
                if (! Schema::hasColumn('pembayaran', 'gross_amount')) $table->unsignedInteger('gross_amount')->default(0);
                if (! Schema::hasColumn('pembayaran', 'payment_type')) $table->string('payment_type')->nullable();
                if (! Schema::hasColumn('pembayaran', 'fraud_status')) $table->string('fraud_status')->nullable();
                if (! Schema::hasColumn('pembayaran', 'raw_notification')) $table->json('raw_notification')->nullable();
                if (! Schema::hasColumn('pembayaran', 'paid_at')) $table->timestamp('paid_at')->nullable();
                if (! Schema::hasColumn('pembayaran', 'expired_at')) $table->timestamp('expired_at')->nullable();
            });

            DB::table('pembayaran')->where('gross_amount', 0)->update(['gross_amount' => DB::raw('jumlah')]);
            DB::table('pembayaran')->where('status', 'paid')->update(['status' => 'lunas']);
            DB::table('pembayaran')->where('status', 'failed')->update(['status' => 'gagal']);
            DB::table('pembayaran')->where('status', 'expired')->update(['status' => 'kedaluwarsa']);
            DB::table('pembayaran')->where('status', 'cancelled')->update(['status' => 'dibatalkan']);

            Schema::table('pembayaran', function (Blueprint $table) {
                $table->dropUnique('pembayaran_konsultasi_id_unique');
                $table->index(['konsultasi_id', 'status'], 'pembayaran_konsultasi_status_index');
            });
        }

        if (Schema::hasTable('konsultasi')) {
            DB::table('konsultasi')->where('status', 'diproses')->update(['status' => 'berlangsung']);
            DB::table('konsultasi')->where('status', 'kedaluwarsa')->update(['status' => 'dibatalkan']);
            DB::table('konsultasi')->where('status', 'menunggu_tanggapan')->where('jenis_layanan', 'pro_bono')->update(['status' => 'diajukan']);
            DB::table('konsultasi')->where('status', 'menunggu_tanggapan')->where('jenis_layanan', 'reguler')->update(['status' => 'menunggu_pembayaran']);
            DB::table('konsultasi')->where('status', 'dibatalkan')->whereNull('dibatalkan_at')->update(['dibatalkan_at' => DB::raw('updated_at')]);
        }

        if (Schema::hasTable('verifikasi_ekonomi')) {
            try {
                DB::statement("ALTER TABLE verifikasi_ekonomi MODIFY status VARCHAR(30) NOT NULL DEFAULT 'pending'");
            } catch (Throwable) {
                Schema::table('verifikasi_ekonomi', fn (Blueprint $table) => $table->string('status', 30)->default('pending')->change());
            }
            DB::table('verifikasi_ekonomi')->where('status', 'disetujui')->update(['status' => 'pro_bono']);
            DB::table('verifikasi_ekonomi')->where('status', 'ditolak')->update(['status' => 'reguler']);
            DB::table('users')->whereIn('id', DB::table('verifikasi_ekonomi')->where('status', 'pro_bono')->select('user_id'))
                ->update(['status_ekonomi' => 'pro_bono']);
            DB::table('users')->whereIn('id', DB::table('verifikasi_ekonomi')->where('status', 'reguler')->select('user_id'))
                ->where('status_ekonomi', '!=', 'pro_bono')->update(['status_ekonomi' => 'reguler']);
        }

        if (Schema::hasTable('kamus_hukum')) {
            Schema::table('kamus_hukum', function (Blueprint $table) {
                $table->string('istilah', 100)->change();
            });
            try {
                Schema::table('kamus_hukum', fn (Blueprint $table) => $table->unique('istilah', 'kamus_hukum_istilah_unique'));
            } catch (Throwable) {
                // The uniqueness constraint may already exist.
            }
        }

        if (Schema::hasTable('ulasan')) {
            try {
                Schema::table('ulasan', fn (Blueprint $table) => $table->unique('konsultasi_id', 'ulasan_konsultasi_unique'));
            } catch (Throwable) {
                // Enforce one review per consultation when the legacy database does not already have it.
            }
        }

        if (Schema::hasTable('laporan')) {
            try {
                DB::statement("ALTER TABLE laporan MODIFY status VARCHAR(30) NOT NULL DEFAULT 'baru'");
            } catch (Throwable) {
                Schema::table('laporan', fn (Blueprint $table) => $table->string('status', 30)->default('baru')->change());
            }
            DB::table('laporan')->where('status', 'pending')->update(['status' => 'baru']);
            DB::table('laporan')->where('status', 'diselesaikan')->update(['status' => 'selesai']);
            DB::table('laporan')->where('target_tipe', 'konsultasi')->update(['target_tipe' => 'layanan']);
        }
    }

    public function down(): void
    {
        // Keep normalized statuses and added columns to avoid destructive rollback of active records.
    }
};
