<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_advokat', function (Blueprint $table) {
            if (! Schema::hasColumn('profil_advokat', 'no_lisensi')) {
                $table->string('no_lisensi', 100)->nullable()->after('no_bas');
            }
            if (! Schema::hasColumn('profil_advokat', 'tahun_mulai_praktik')) {
                $table->unsignedSmallInteger('tahun_mulai_praktik')->nullable()->after('no_lisensi');
            }
            if (! Schema::hasColumn('profil_advokat', 'biografi')) {
                $table->text('biografi')->nullable()->after('pengalaman');
            }
        });
    }

    public function down(): void
    {
        Schema::table('profil_advokat', function (Blueprint $table) {
            foreach (['no_lisensi', 'tahun_mulai_praktik', 'biografi'] as $kolom) {
                if (Schema::hasColumn('profil_advokat', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};