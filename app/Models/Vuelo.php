<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Vuelo extends Model
{
    use HasFactory;

    protected $table = 'vuelo';
    protected $primaryKey = 'id_vuelo';

    protected $fillable = [
        'alumno_id',
        'tutor_id',
        'avioneta_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'estado',
        'observaciones',
        'horas_voladas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'horas_voladas' => 'decimal:2',
    ];

    // Relaciones
    public function alumno()
    {
        return $this->belongsTo(Usuario::class, 'alumno_id', 'id_usuario');
    }

    public function tutor()
    {
        return $this->belongsTo(Usuario::class, 'tutor_id', 'id_usuario');
    }

    public function avioneta()
    {
        return $this->belongsTo(Avioneta::class, 'avioneta_id', 'id_avioneta');
    }

    // Relación con bitácora
    public function bitacora()
    {
        return $this->hasOne(BitacoraVuelo::class, 'vuelo_id', 'id_vuelo');
    }

    // Calcular horas voladas
    public function calcularHorasVoladas()
    {
        if ($this->hora_inicio && $this->hora_fin) {
            $inicio = Carbon::parse($this->hora_inicio);
            $fin = Carbon::parse($this->hora_fin);
            $diferencia = $inicio->diffInMinutes($fin);
            $this->horas_voladas = round($diferencia / 60, 2);
            $this->save();
        }
    }

    // Verificar si el vuelo está programado
    public function estaProgramado()
    {
        return $this->estado === 'Programado';
    }

    // Verificar si el vuelo está completado
    public function estaCompletado()
    {
        return $this->estado === 'Completado';
    }

    // Scopes
    public function scopeProgramados($query)
    {
        return $query->where('estado', 'Programado');
    }

    public function scopeCompletados($query)
    {
        return $query->where('estado', 'Completado');
    }

    public function scopeCancelados($query)
    {
        return $query->where('estado', 'Cancelado');
    }

    public function scopeEnCurso($query)
    {
        return $query->where('estado', 'En Curso');
    }

    public function scopePorFecha($query, $fecha)
    {
        return $query->whereDate('fecha', $fecha);
    }

    public function scopePorRangoFechas($query, $fechaInicio, $fechaFin)
    {
        return $query->whereBetween('fecha', [$fechaInicio, $fechaFin]);
    }
}