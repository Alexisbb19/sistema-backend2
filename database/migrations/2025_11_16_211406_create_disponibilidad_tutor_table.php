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
        Schema::create('disponibilidad_tutor', function (Blueprint $table) {
            $table->id('id_disponibilidad');
            $table->unsignedBigInteger('tutor_id');
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->boolean('disponible')->default(true);
            $table->text('notas')->nullable();
            $table->timestamps();

            $table->foreign('tutor_id')
                ->references('id_usuario')
                ->on('usuario')
                ->onDelete('cascade');

            // Un tutor solo puede tener un registro de disponibilidad por fecha
            $table->unique(['tutor_id', 'fecha']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('disponibilidad_tutor');
    }
};
