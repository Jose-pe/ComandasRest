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
        Schema::create('table_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained('dining_tables')->onDelete('cascade');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('reservation_time'); // e.g. '14:30', '20:00'
            $table->integer('guests_count')->default(2);
            $table->string('status')->default('reserved'); // 'reserved', 'seated', 'cancelled', 'no_show'
            $table->text('notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('table_reservations');
    }
};
