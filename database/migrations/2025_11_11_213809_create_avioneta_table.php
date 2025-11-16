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
        Schema::create('avioneta', function (Blueprint $table) {
            $table->id('id_avioneta');
            $table->string('codigo', 50)->unique();
            $table->string('modelo', 100);
            $table->decimal('horas_vuelo', 8, 2)->default(0);
            $table->enum('estado', ['Activo', 'Mantenimiento'])->default('Activo');
            $table->text('observaciones')->nullable(); // Campo adicional útil
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('avioneta');
    }
};
