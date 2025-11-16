<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BitacoraVuelo extends Model
{
    use HasFactory;

    protected $table = 'bitacora_vuelo';
    protected $primaryKey = 'id_bitacora';

    protected $fillable = [
        'vuelo_id',
        'calificacion_general',
        'calificacion_despegue',
        'calificacion_vuelo',
        'calificacion_aterrizaje',
        'calificacion_comunicacion',
        'maniobras_realizadas',
        'observaciones_tecnicas',
        'observaciones_generales',
        'areas_mejorar',
        'logros',
        'condiciones_climaticas',
        'visibilidad',
        'viento',
        'horas_vuelo_real',
        'horas_vuelo_simulador',
        'numero_aterrizajes',
        'numero_despegues',
        'hubo_incidente',
        'descripcion_incidente',
    ];

    protected $casts = [
        'maniobras_realizadas' => 'array',
        'hubo_incidente' => 'boolean',
        'calificacion_general' => 'integer',
        'calificacion_despegue' => 'integer',
        'calificacion_vuelo' => 'integer',
        'calificacion_aterrizaje' => 'integer',
        'calificacion_comunicacion' => 'integer',
        'horas_vuelo_real' => 'decimal:2',
        'horas_vuelo_simulador' => 'decimal:2',
    ];

    // Relaciones
    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id', 'id_vuelo');
    }

    // Calcular promedio de calificaciones
    public function getPromedioCalificacionesAttribute()
    {
        $calificaciones = array_filter([
            $this->calificacion_despegue,
            $this->calificacion_vuelo,
            $this->calificacion_aterrizaje,
            $this->calificacion_comunicacion,
        ]);

        if (empty($calificaciones)) {
            return 0;
        }

        return round(array_sum($calificaciones) / count($calificaciones), 2);
    }

    // Verificar si tiene evaluación completa
    public function tieneEvaluacionCompleta()
    {
        return $this->calificacion_general !== null &&
               $this->calificacion_despegue !== null &&
               $this->calificacion_vuelo !== null &&
               $this->calificacion_aterrizaje !== null &&
               $this->calificacion_comunicacion !== null;
    }
}