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
            $hasKuotaProbono = Schema::hasColumn('profil_advokat', 'kuota_probono');
            Schema::table('profil_advokat', function (Blueprint $table) use ($hasKuotaProbono) {
                $kolom = $table->unsignedInteger('kuota_terpakai')->default(0);
                if ($hasKuotaProbono) {
                    $kolom->after('kuota_probono');
                }
            });
        }

        if (Schema::hasTable('konsultasi')) {
            $addTarif = ! Schema::hasColumn('konsultasi', 'tarif');
            $hasJenisLayanan = Schema::hasColumn('konsultasi', 'jenis_layanan');
            $addDiterimaAt = ! Schema::hasColumn('konsultasi', 'diterima_at');
            $addSelesaiAt = ! Schema::hasColumn('konsultasi', 'selesai_at');
            $addDibatalkanAt = ! Schema::hasColumn('konsultasi', 'dibatalkan_at');

            if ($addTarif || $addDiterimaAt || $addSelesaiAt || $addDibatalkanAt) {
                Schema::table('konsultasi', function (Blueprint $table) use (
                    $addTarif,
                    $hasJenisLayanan,
                    $addDiterimaAt,
                    $addSelesaiAt,
                    $addDibatalkanAt
                ) {
                    if ($addTarif) {
                        $kolomTarif = $table->unsignedInteger('tarif')->default(0);
                        if ($hasJenisLayanan) {
                            $kolomTarif->after('jenis_layanan');
                        }
                    }
                    if ($addDiterimaAt) {
                        $table->timestamp('diterima_at')->nullable();
                    }
                    if ($addSelesaiAt) {
                        $table->timestamp('selesai_at')->nullable();
                    }
                    if ($addDibatalkanAt) {
                        $table->timestamp('dibatalkan_at')->nullable();
                    }
                });
            }
        }

        if (Schema::hasTable('pembayaran')) {
            $addGrossAmount = ! Schema::hasColumn('pembayaran', 'gross_amount');
            $addPaymentType = ! Schema::hasColumn('pembayaran', 'payment_type');
            $addFraudStatus = ! Schema::hasColumn('pembayaran', 'fraud_status');
            $addRawNotification = ! Schema::hasColumn('pembayaran', 'raw_notification');
            $addPaidAt = ! Schema::hasColumn('pembayaran', 'paid_at');
            $addExpiredAt = ! Schema::hasColumn('pembayaran', 'expired_at');

            if ($addGrossAmount || $addPaymentType || $addFraudStatus || $addRawNotification || $addPaidAt || $addExpiredAt) {
                Schema::table('pembayaran', function (Blueprint $table) use (
                    $addGrossAmount,
                    $addPaymentType,
                    $addFraudStatus,
                    $addRawNotification,
                    $addPaidAt,
                    $addExpiredAt
                ) {
                    if ($addGrossAmount) {
                        $table->unsignedInteger('gross_amount')->default(0);
                    }
                    if ($addPaymentType) {
                        $table->string('payment_type')->nullable();
                    }
                    if ($addFraudStatus) {
                        $table->string('fraud_status')->nullable();
                    }
                    if ($addRawNotification) {
                        $table->json('raw_notification')->nullable();
                    }
                    if ($addPaidAt) {
                        $table->timestamp('paid_at')->nullable();
                    }
                    if ($addExpiredAt) {
                        $table->timestamp('expired_at')->nullable();
                    }
                });
            }

            if (Schema::hasColumns('pembayaran', ['gross_amount', 'jumlah'])) {
                DB::table('pembayaran')
                    ->where('gross_amount', 0)
                    ->whereNotNull('jumlah')
                    ->update(['gross_amount' => DB::raw('jumlah')]);
            }

            if (Schema::hasColumn('pembayaran', 'status')) {
                DB::table('pembayaran')->where('status', 'paid')->update(['status' => 'lunas']);
                DB::table('pembayaran')->where('status', 'failed')->update(['status' => 'gagal']);
                DB::table('pembayaran')->where('status', 'expired')->update(['status' => 'kedaluwarsa']);
                DB::table('pembayaran')->where('status', 'cancelled')->update(['status' => 'dibatalkan']);
            }

            // Buat index komposit terlebih dahulu sebelum menghapus unique index konsultasi_id
            // agar constraint foreign key pada MySQL/MariaDB tetap memiliki index pendukung.
            if (
                Schema::hasColumns('pembayaran', ['konsultasi_id', 'status'])
                && ! Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_status_index')
                && ! Schema::hasIndex('pembayaran', ['konsultasi_id', 'status'])
            ) {
                Schema::table('pembayaran', function (Blueprint $table) {
                    $table->index(['konsultasi_id', 'status'], 'pembayaran_konsultasi_status_index');
                });
            }

            if (Schema::hasIndex('pembayaran', 'pembayaran_konsultasi_id_unique', 'unique')) {
                Schema::table('pembayaran', function (Blueprint $table) {
                    $table->dropUnique('pembayaran_konsultasi_id_unique');
                });
            }
        }

        if (Schema::hasTable('konsultasi')) {
            if (Schema::hasColumn('konsultasi', 'status')) {
                DB::table('konsultasi')->where('status', 'diproses')->update(['status' => 'berlangsung']);
                DB::table('konsultasi')->where('status', 'kedaluwarsa')->update(['status' => 'dibatalkan']);

                if (Schema::hasColumn('konsultasi', 'jenis_layanan')) {
                    DB::table('konsultasi')->where('status', 'menunggu_tanggapan')->where('jenis_layanan', 'pro_bono')->update(['status' => 'diajukan']);
                    DB::table('konsultasi')->where('status', 'menunggu_tanggapan')->where('jenis_layanan', 'reguler')->update(['status' => 'menunggu_pembayaran']);
                }

                if (Schema::hasColumns('konsultasi', ['dibatalkan_at', 'updated_at'])) {
                    DB::table('konsultasi')->where('status', 'dibatalkan')->whereNull('dibatalkan_at')->update(['dibatalkan_at' => DB::raw('updated_at')]);
                }
            }
        }

        if (Schema::hasTable('verifikasi_ekonomi')) {
            if (Schema::hasColumn('verifikasi_ekonomi', 'status')) {
                if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    DB::statement("ALTER TABLE `verifikasi_ekonomi` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'pending'");
                } else {
                    Schema::table('verifikasi_ekonomi', fn (Blueprint $table) => $table->string('status', 30)->default('pending')->change());
                }

                DB::table('verifikasi_ekonomi')->where('status', 'disetujui')->update(['status' => 'pro_bono']);
                DB::table('verifikasi_ekonomi')->where('status', 'ditolak')->update(['status' => 'reguler']);
            }

            if (
                Schema::hasTable('users')
                && Schema::hasColumn('users', 'status_ekonomi')
                && Schema::hasColumns('verifikasi_ekonomi', ['id', 'user_id', 'status'])
            ) {
                $hasCreatedAt = Schema::hasColumn('verifikasi_ekonomi', 'created_at');
                $query = DB::table('verifikasi_ekonomi')
                    ->select(['id', 'user_id', 'status']);

                if ($hasCreatedAt) {
                    $query->orderByRaw('CASE WHEN created_at IS NULL THEN 1 ELSE 0 END ASC')
                        ->orderByDesc('created_at');
                }

                $latestStatusPerUser = [];
                $query->orderByDesc('id')
                    ->chunk(500, function ($rows) use (&$latestStatusPerUser): void {
                        foreach ($rows as $row) {
                            if ($row->user_id !== null && ! array_key_exists($row->user_id, $latestStatusPerUser)) {
                                $latestStatusPerUser[$row->user_id] = $row->status;
                            }
                        }
                    });

                $userIdsByStatus = [];
                foreach ($latestStatusPerUser as $userId => $status) {
                    if (in_array($status, ['pending', 'pro_bono', 'reguler'], true)) {
                        $userIdsByStatus[$status][] = $userId;
                    }
                }

                foreach ($userIdsByStatus as $status => $userIds) {
                    foreach (array_chunk($userIds, 500) as $userIdChunk) {
                        DB::table('users')
                            ->whereIn('id', $userIdChunk)
                            ->update(['status_ekonomi' => $status]);
                    }
                }
            }
        }

        if (Schema::hasTable('kamus_hukum') && Schema::hasColumn('kamus_hukum', 'istilah')) {
            Schema::table('kamus_hukum', function (Blueprint $table) {
                $table->string('istilah', 100)->change();
            });

            if (
                ! Schema::hasIndex('kamus_hukum', 'kamus_hukum_istilah_unique', 'unique')
                && ! Schema::hasIndex('kamus_hukum', ['istilah'], 'unique')
            ) {
                Schema::table('kamus_hukum', fn (Blueprint $table) => $table->unique('istilah', 'kamus_hukum_istilah_unique'));
            }
        }

        if (Schema::hasTable('ulasan') && Schema::hasColumn('ulasan', 'konsultasi_id')) {
            if (
                ! Schema::hasIndex('ulasan', 'ulasan_konsultasi_unique', 'unique')
                && ! Schema::hasIndex('ulasan', ['konsultasi_id'], 'unique')
            ) {
                Schema::table('ulasan', fn (Blueprint $table) => $table->unique('konsultasi_id', 'ulasan_konsultasi_unique'));
            }
        }

        if (Schema::hasTable('laporan')) {
            if (Schema::hasColumn('laporan', 'status')) {
                if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                    DB::statement("ALTER TABLE `laporan` MODIFY COLUMN `status` VARCHAR(30) NOT NULL DEFAULT 'baru'");
                } else {
                    Schema::table('laporan', fn (Blueprint $table) => $table->string('status', 30)->default('baru')->change());
                }

                DB::table('laporan')->where('status', 'pending')->update(['status' => 'baru']);
                DB::table('laporan')->where('status', 'diselesaikan')->update(['status' => 'selesai']);
            }

            if (Schema::hasColumn('laporan', 'target_tipe')) {
                DB::table('laporan')->where('target_tipe', 'konsultasi')->update(['target_tipe' => 'layanan']);
            }
        }
    }

    public function down(): void
    {
        // Keep normalized statuses and added columns to avoid destructive rollback of active records.
    }
};
