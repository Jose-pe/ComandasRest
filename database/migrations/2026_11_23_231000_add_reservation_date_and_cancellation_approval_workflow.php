<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('table_reservations', function (Blueprint $table) {
            $table->date('reservation_date')->nullable()->after('customer_phone');
        });

        Schema::table('cancellation_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('order_id')->nullable()->after('type');
            $table->unsignedBigInteger('order_item_id')->nullable()->after('order_id');
            $table->string('status')->default('pending')->after('reason'); // 'pending', 'approved', 'rejected'
            $table->text('admin_notes')->nullable()->after('status');
            $table->timestamp('resolved_at')->nullable()->after('admin_notes');
            $table->boolean('waiter_ack')->default(false)->after('resolved_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cancellation_logs', function (Blueprint $table) {
            $table->dropColumn(['order_id', 'order_item_id', 'status', 'admin_notes', 'resolved_at', 'waiter_ack']);
        });

        Schema::table('table_reservations', function (Blueprint $table) {
            $table->dropColumn('reservation_date');
        });
    }
};
