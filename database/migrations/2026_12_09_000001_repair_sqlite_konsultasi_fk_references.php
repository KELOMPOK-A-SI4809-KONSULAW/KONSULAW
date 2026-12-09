<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $tables = ['ulasan', 'pembayaran', 'pesan_konsultasi'];
        $needsRepair = [];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
            $sql = $row->sql ?? '';
            if (str_contains($sql, 'konsultasi_temp_sync')) {
                $needsRepair[$table] = str_replace('"konsultasi_temp_sync"', '"konsultasi"', str_replace('konsultasi_temp_sync', 'konsultasi', $sql));
            }
        }

        if (empty($needsRepair)) {
            return;
        }

        Schema::disableForeignKeyConstraints();
        DB::statement('PRAGMA legacy_alter_table = ON');

        foreach ($needsRepair as $table => $fixedSql) {
            $indexes = DB::select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = ? AND sql IS NOT NULL", [$table]);
            $rows = DB::table($table)->get();
            $columns = Schema::getColumnListing($table);

            $backup = "{$table}_fk_repair_backup";
            Schema::dropIfExists($backup);
            Schema::rename($table, $backup);

            DB::statement($fixedSql);

            foreach ($rows as $row) {
                $payload = [];
                foreach ($columns as $col) {
                    $payload[$col] = $row->{$col};
                }
                DB::table($table)->insert($payload);
            }

            Schema::dropIfExists($backup);

            foreach ($indexes as $idx) {
                if (! empty($idx->sql)) {
                    DB::statement($idx->sql);
                }
            }
        }

        DB::statement('PRAGMA legacy_alter_table = OFF');
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Non-destructive FK repair.
    }
};
