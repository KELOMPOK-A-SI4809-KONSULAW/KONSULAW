<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = ['pending', 'lunas', 'gagal', 'kedaluwarsa', 'dibatalkan'];

    public function up(): void
    {
        if (! Schema::hasTable('pembayaran')) return;

        foreach ([
            'gross_amount' => fn (Blueprint $table) => $table->unsignedInteger('gross_amount')->default(0),
            'payment_type' => fn (Blueprint $table) => $table->string('payment_type')->nullable(),
            'fraud_status' => fn (Blueprint $table) => $table->string('fraud_status')->nullable(),
            'raw_notification' => fn (Blueprint $table) => $table->json('raw_notification')->nullable(),
            'paid_at' => fn (Blueprint $table) => $table->timestamp('paid_at')->nullable(),
            'expired_at' => fn (Blueprint $table) => $table->timestamp('expired_at')->nullable(),
        ] as $column => $definition) {
            if (! Schema::hasColumn('pembayaran', $column)) {
                Schema::table('pembayaran', fn (Blueprint $table) => $definition($table));
            }
        }

        if (Schema::hasColumn('pembayaran', 'jumlah')) {
            DB::table('pembayaran')->where('gross_amount', 0)->update(['gross_amount' => DB::raw('CAST(jumlah AS INTEGER)')]);
        }
        foreach ([
            'paid' => 'lunas', 'success' => 'lunas', 'settlement' => 'lunas',
            'failed' => 'gagal', 'deny' => 'gagal',
            'expired' => 'kedaluwarsa', 'expire' => 'kedaluwarsa',
            'cancelled' => 'dibatalkan', 'canceled' => 'dibatalkan', 'cancel' => 'dibatalkan',
        ] as $legacy => $canonical) {
            DB::table('pembayaran')->where('status', $legacy)->update(['status' => $canonical]);
        }

        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqlitePayments();
            return;
        }

        try {
            Schema::table('pembayaran', fn (Blueprint $table) => $table->dropUnique('pembayaran_konsultasi_id_unique'));
        } catch (\Throwable) {
            // Database may already permit multiple attempts.
        }
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE pembayaran MODIFY status ENUM('pending','lunas','gagal','kedaluwarsa','dibatalkan') NOT NULL DEFAULT 'pending'");
        }
        if (! Schema::hasIndex('pembayaran', ['konsultasi_id', 'status'])) {
            Schema::table('pembayaran', fn (Blueprint $table) => $table->index(['konsultasi_id', 'status'], 'pembayaran_konsultasi_status_index'));
        }
    }

    private function rebuildSqlitePayments(): void
    {
        $columns = Schema::getColumnListing('pembayaran');
        $rows = DB::table('pembayaran')->get();
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('pembayaran_schema_temp');
        Schema::create('pembayaran_schema_temp', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('konsultasi_id')->constrained('konsultasi')->cascadeOnDelete();
            $table->string('order_id', 100)->unique();
            $table->unsignedInteger('gross_amount')->default(0);
            $table->enum('status', self::STATUSES)->default('pending');
            $table->string('snap_token')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('transaction_id')->nullable();
            $table->string('fraud_status')->nullable();
            $table->json('raw_notification')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            // Kolom lama dipertahankan sementara agar data aplikasi lama tetap dapat dibaca.
            $table->decimal('jumlah', 14, 2)->default(0);
            $table->string('metode', 100)->nullable();
            $table->timestamp('dibayar_pada')->nullable();
            $table->text('payload_notifikasi')->nullable();
            $table->timestamps();
        });
        $target = Schema::getColumnListing('pembayaran_schema_temp');
        foreach ($rows as $row) {
            $payload = [];
            foreach (array_intersect($columns, $target) as $column) $payload[$column] = $row->{$column};
            if (empty($payload['gross_amount']) && isset($payload['jumlah'])) $payload['gross_amount'] = (int) $payload['jumlah'];
            DB::table('pembayaran_schema_temp')->insert($payload);
        }
        Schema::drop('pembayaran');
        Schema::rename('pembayaran_schema_temp', 'pembayaran');
        Schema::table('pembayaran', fn (Blueprint $table) => $table->index(['konsultasi_id', 'status'], 'pembayaran_konsultasi_status_index'));
        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Data pembayaran dan percobaan transaksi dipertahankan saat rollback.
    }
};
