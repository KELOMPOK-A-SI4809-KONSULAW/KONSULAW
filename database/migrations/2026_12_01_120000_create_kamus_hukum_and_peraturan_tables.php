<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sesuai rancangan tabel edukasi pada docs/erd.md (LAW-16 & FR-14),
     * kompatibel untuk MySQL/MariaDB maupun SQLite (:memory:).
     */
    public function up(): void
    {
        if (! Schema::hasTable('kamus_hukum')) {
            Schema::create('kamus_hukum', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bidang_hukum_id')
                    ->nullable()
                    ->constrained('bidang_hukum')
                    ->nullOnDelete();
                $table->string('istilah', 150)->index();
                $table->text('arti_awam');
                $table->text('contoh')->nullable();
                $table->foreignId('dibuat_oleh')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('peraturan')) {
            Schema::create('peraturan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bidang_hukum_id')
                    ->nullable()
                    ->constrained('bidang_hukum')
                    ->nullOnDelete();
                $table->string('judul', 255);
                $table->string('nomor_tahun', 120)->index();
                $table->text('ringkasan_awam');
                $table->string('file_pdf_path', 255)->nullable();
                $table->foreignId('dibuat_oleh')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('peraturan');
        Schema::dropIfExists('kamus_hukum');
    }
};
