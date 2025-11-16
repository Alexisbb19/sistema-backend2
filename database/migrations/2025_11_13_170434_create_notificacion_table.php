<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificacion', function (Blueprint $table) {
            $table->id('id_notificacion');
            $table->unsignedBigInteger('usuario_id');
            $table->unsignedBigInteger('vuelo_id')->nullable();
            $table->enum('tipo', ['Vuelo Asignado', 'Vuelo Cancelado', 'Vuelo Modificado', 'Recordatorio', 'Alerta'])->default('Alerta');
            $table->string('titulo', 255);
            $table->text('mensaje');
            $table->boolean('leida')->default(false);
            $table->timestamp('fecha_leida')->nullable();
            $table->timestamps();

            // Foreign keys
            $table->foreign('usuario_id')
                  ->references('id_usuario')
                  ->on('usuario')
                  ->onDelete('cascade');
            
            $table->foreign('vuelo_id')
                  ->references('id_vuelo')
                  ->on('vuelo')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificacion');
    }
};