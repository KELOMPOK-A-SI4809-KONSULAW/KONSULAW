<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // No-op: schema alignment is handled by the later migration (2026_12_03_090000_align_workflows_with_final_docs).
    }

    public function down(): void
    {
        // No-op: this migration does not modify the database.
    }
};
