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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_name');
            $table->string('user_email')->nullable();
            $table->string('user_role')->index(); // 'admin', 'waiter', 'cook', 'bartender'
            $table->string('action')->index();    // e.g. 'crear_comanda', 'despachar_cocina', 'aprobar_eliminacion'
            $table->string('module')->index();    // e.g. 'Comandas', 'Cocina (KDS)', 'Bar (KDS)', 'Eliminaciones'
            $table->text('description');
            $table->string('target_type')->nullable();
            $table->string('target_ref')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
