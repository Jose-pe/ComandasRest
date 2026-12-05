<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['dining_table_id', 'status'], 'idx_orders_table_status');
            $table->index(['user_id', 'status'], 'idx_orders_user_status');
            $table->index(['status', 'paid_at'], 'idx_orders_status_paid_at');
            $table->index(['dining_table_id', 'status', 'paid_at'], 'idx_orders_table_status_paid');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->index(['order_id', 'status'], 'idx_order_items_order_status');
            $table->index(['order_id', 'destination'], 'idx_order_items_order_dest');
        });

        Schema::table('table_reservations', function (Blueprint $table) {
            $table->index(['dining_table_id', 'status', 'reservation_date'], 'idx_res_table_status_date');
            $table->index(['status', 'reservation_date', 'reservation_time'], 'idx_res_status_date_time');
        });

        Schema::table('cancellation_logs', function (Blueprint $table) {
            $table->index(['user_id', 'status', 'waiter_ack'], 'idx_cancel_user_status_ack');
            $table->index(['order_id', 'type', 'status'], 'idx_cancel_order_type_status');
            $table->index(['order_item_id', 'type', 'status'], 'idx_cancel_item_type_status');
        });

        Schema::table('dishes', function (Blueprint $table) {
            $table->index(['category_id', 'is_available'], 'idx_dishes_cat_available');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_table_status');
            $table->dropIndex('idx_orders_user_status');
            $table->dropIndex('idx_orders_status_paid_at');
            $table->dropIndex('idx_orders_table_status_paid');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('idx_order_items_order_status');
            $table->dropIndex('idx_order_items_order_dest');
        });

        Schema::table('table_reservations', function (Blueprint $table) {
            $table->dropIndex('idx_res_table_status_date');
            $table->dropIndex('idx_res_status_date_time');
        });

        Schema::table('cancellation_logs', function (Blueprint $table) {
            $table->dropIndex('idx_cancel_user_status_ack');
            $table->dropIndex('idx_cancel_order_type_status');
            $table->dropIndex('idx_cancel_item_type_status');
        });

        Schema::table('dishes', function (Blueprint $table) {
            $table->dropIndex('idx_dishes_cat_available');
        });
    }
};
