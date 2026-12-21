<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_terminals', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // POS 1, POS 2, POS 3, POS 4
            $table->string('code')->unique(); // POS-01 .. POS-04
            $table->foreignId('assigned_waiter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('limit_amount', 10, 2)->default(7000.00);
            $table->decimal('warning_threshold', 10, 2)->default(6900.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('cash_collections', function (Blueprint $table) {
            $table->decimal('tip_amount', 10, 2)->default(0)->after('amount');
            $table->foreignId('pos_terminal_id')
                ->nullable()
                ->after('payment_method')
                ->constrained('pos_terminals')
                ->nullOnDelete();
            $table->index(['pos_terminal_id', 'collected_at'], 'idx_cash_col_pos_collected');
        });

        // Seed the 4 default POS terminals immediately so existing environments have them ready
        $now = now();
        $waiterIds = DB::table('users')
            ->where('role', 'waiter')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        for ($i = 1; $i <= 4; $i++) {
            DB::table('pos_terminals')->insert([
                'name' => "POS {$i}",
                'code' => 'POS-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'assigned_waiter_id' => $waiterIds[$i - 1] ?? null,
                'limit_amount' => 7000.00,
                'warning_threshold' => 6900.00,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('cash_collections', function (Blueprint $table) {
            $table->dropIndex('idx_cash_col_pos_collected');
            $table->dropConstrainedForeignId('pos_terminal_id');
            $table->dropColumn('tip_amount');
        });

        Schema::dropIfExists('pos_terminals');
    }
};
