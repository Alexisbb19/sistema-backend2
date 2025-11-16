<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora_vuelo', function (Blueprint $table) {
            $table->id('id_bitacora');
            $table->unsignedBigInteger('vuelo_id')->unique();
            
            // Evaluación de desempeño (1-5 estrellas)
            $table->integer('calificacion_general')->nullable()->comment('1-5');
            $table->integer('calificacion_despegue')->nullable()->comment('1-5');
            $table->integer('calificacion_vuelo')->nullable()->comment('1-5');
            $table->integer('calificacion_aterrizaje')->nullable()->comment('1-5');
            $table->integer('calificacion_comunicacion')->nullable()->comment('1-5');
            
            // Maniobras realizadas (JSON)
            $table->json('maniobras_realizadas')->nullable();
            
            // Observaciones detalladas
            $table->text('observaciones_tecnicas')->nullable();
            $table->text('observaciones_generales')->nullable();
            $table->text('areas_mejorar')->nullable();
            $table->text('logros')->nullable();
            
            // Condiciones del vuelo
            $table->string('condiciones_climaticas', 100)->nullable();
            $table->string('visibilidad', 50)->nullable();
            $table->string('viento', 50)->nullable();
            
            // Registro de horas
            $table->decimal('horas_vuelo_real', 5, 2)->nullable();
            $table->decimal('horas_vuelo_simulador', 5, 2)->nullable();
            $table->integer('numero_aterrizajes')->default(0);
            $table->integer('numero_despegues')->default(0);
            
            // Incidentes
            $table->boolean('hubo_incidente')->default(false);
            $table->text('descripcion_incidente')->nullable();
            
            $table->timestamps();

            // Foreign key
            $table->foreign('vuelo_id')
                  ->references('id_vuelo')
                  ->on('vuelo')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora_vuelo');
    }
};