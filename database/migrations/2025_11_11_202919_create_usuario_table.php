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
        Schema::create('usuario', function (Blueprint $table) {
            $table->id('id_usuario');
            $table->string('nombre', 100);
            $table->string('apellido', 100);
            $table->string('correo', 150)->unique();
            $table->string('password', 255);
            $table->string('telefono', 30)->nullable();
            $table->enum('rol', ['Administrador', 'Tutor', 'Alumno']);
            $table->boolean('activo')->default(true);
            $table->unsignedBigInteger('tutor_asignado_id')->nullable(); // Para asignar tutor a alumnos
            $table->text('notas')->nullable(); // Notas adicionales
            $table->timestamps();
            
            // Foreign key para tutor asignado
            $table->foreign('tutor_asignado_id')
                  ->references('id_usuario')
                  ->on('usuario')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('usuario');
    }
};
