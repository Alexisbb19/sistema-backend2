<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vuelo', function (Blueprint $table) {
            $table->id('id_vuelo');
            $table->unsignedBigInteger('alumno_id');
            $table->unsignedBigInteger('tutor_id');
            $table->unsignedBigInteger('avioneta_id');
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin')->nullable();
            $table->enum('estado', ['Programado', 'En Curso', 'Completado', 'Cancelado'])->default('Programado');
            $table->text('observaciones')->nullable();
            $table->decimal('horas_voladas', 5, 2)->nullable(); // Calculado automáticamente
            $table->timestamps();

            // Foreign keys
            $table->foreign('alumno_id')
                  ->references('id_usuario')
                  ->on('usuario')
                  ->onDelete('cascade');
            
            $table->foreign('tutor_id')
                  ->references('id_usuario')
                  ->on('usuario')
                  ->onDelete('cascade');
            
            $table->foreign('avioneta_id')
                  ->references('id_avioneta')
                  ->on('avioneta')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vuelo');
    }
};