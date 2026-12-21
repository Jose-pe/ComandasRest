<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_collections', function (Blueprint $table) {
            $table->id();
            $table->string('collection_code')->unique(); // e.g., COB-001
            $table->foreignId('dining_table_id')->nullable()->constrained('dining_tables')->nullOnDelete();
            $table->string('table_name');
            $table->foreignId('waiter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('waiter_name');
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cashier_name')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->integer('orders_count')->default(1);
            $table->text('order_numbers'); // e.g., CMD-001, CMD-002
            $table->json('consolidated_items')->nullable();
            $table->string('status')->default('pending'); // 'pending' (en poder del mozo) | 'received' (aceptado en caja)
            $table->string('payment_method')->default('efectivo'); // 'efectivo', 'yape_plin', 'tarjeta', 'mixto'
            $table->text('cashier_notes')->nullable();
            $table->timestamp('collected_at');
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'collected_at'], 'idx_cash_col_status_collected');
            $table->index(['waiter_id', 'collected_at'], 'idx_cash_col_waiter_collected');
            $table->index(['cashier_id', 'received_at'], 'idx_cash_col_cashier_received');
            $table->index('collected_at', 'idx_cash_col_collected_at');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('cash_collection_id')
                ->nullable()
                ->after('user_id')
                ->constrained('cash_collections')
                ->nullOnDelete();
            $table->index('cash_collection_id', 'idx_orders_cash_collection');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_cash_collection');
            $table->dropConstrainedForeignId('cash_collection_id');
        });

        Schema::dropIfExists('cash_collections');
    }
};
