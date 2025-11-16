<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Avioneta extends Model
{
    use HasFactory;

    protected $table = 'avioneta';
    protected $primaryKey = 'id_avioneta';

    protected $fillable = [
        'codigo',
        'modelo',
        'horas_vuelo',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'horas_vuelo' => 'decimal:2',
    ];

    // Verificar si está activa
    public function estaActiva()
    {
        return $this->estado === 'Activo';
    }

    // Scope para obtener solo avionetas activas
    public function scopeActivas($query)
    {
        return $query->where('estado', 'Activo');
    }

    // Scope para obtener avionetas en mantenimiento
    public function scopeEnMantenimiento($query)
    {
        return $query->where('estado', 'Mantenimiento');
    }

     // Relación con vuelos
    public function vuelos()
    {
        return $this->hasMany(Vuelo::class, 'avioneta_id', 'id_avioneta');
    }
}