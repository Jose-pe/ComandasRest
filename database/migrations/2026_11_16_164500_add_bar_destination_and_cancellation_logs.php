<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('destination')->default('kitchen')->after('icon'); // 'kitchen' or 'bar'
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('destination')->default('kitchen')->after('dish_name'); // 'kitchen' or 'bar'
            $table->timestamp('dispatched_at')->nullable()->after('status');
        });

        Schema::create('cancellation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // 'item' (plato individual) or 'order' (comanda entera)
            $table->string('order_number');
            $table->string('table_name');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('waiter_name');
            $table->text('description');
            $table->integer('quantity')->default(1);
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('reason')->nullable();
            $table->timestamps();
        });

        // Automatically classify existing beverage categories as 'bar'
        DB::table('categories')
            ->where(function ($q) {
                $q->where('name', 'like', '%Bebida%')
                  ->orWhere('name', 'like', '%Cóctel%')
                  ->orWhere('name', 'like', '%Coctel%')
                  ->orWhere('name', 'like', '%Limonada%')
                  ->orWhere('name', 'like', '%Bar%')
                  ->orWhere('name', 'like', '%Licor%')
                  ->orWhere('name', 'like', '%Vino%')
                  ->orWhere('name', 'like', '%Cerveza%')
                  ->orWhere('name', 'like', '%Jugo%')
                  ->orWhere('name', 'like', '%Refresco%');
            })
            ->update(['destination' => 'bar']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cancellation_logs');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['destination', 'dispatched_at']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('destination');
        });
    }
};
