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
        Schema::create('reporte_falla', function (Blueprint $table) {
            $table->id('id_reporte');
            $table->unsignedBigInteger('avioneta_id');
            $table->unsignedBigInteger('reportado_por');
            $table->enum('tipo_falla', ['Mecánica', 'Eléctrica', 'Estructural', 'Instrumentos', 'Otra']);
            $table->enum('severidad', ['Baja', 'Media', 'Alta', 'Crítica']);
            $table->text('descripcion');
            $table->boolean('requiere_atencion_inmediata')->default(false);
            $table->enum('estado', ['Reportado', 'En Revisión', 'En Reparación', 'Resuelto', 'Descartado'])->default('Reportado');
            $table->text('notas_resolucion')->nullable();
            $table->timestamp('fecha_resolucion')->nullable();
            $table->timestamps();

            $table->foreign('avioneta_id')
                ->references('id_avioneta')
                ->on('avioneta')
                ->onDelete('cascade');
                
            $table->foreign('reportado_por')
                ->references('id_usuario')
                ->on('usuario')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reporte_falla');
    }
};
