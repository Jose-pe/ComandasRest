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
        Schema::create('restaurant_settings', function (Blueprint $table) {
            $table->id();
            $table->string('restaurant_name')->default('ComandasRest');
            $table->integer('timer_yellow_minutes')->default(10); // Alerta Amarillo
            $table->integer('timer_red_minutes')->default(15);    // Urgente Rojo
            $table->timestamps();
        });

        // Insert initial default setting
        DB::table('restaurant_settings')->insert([
            'restaurant_name' => 'ComandasRest',
            'timer_yellow_minutes' => 10,
            'timer_red_minutes' => 15,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('restaurant_settings');
    }
};
