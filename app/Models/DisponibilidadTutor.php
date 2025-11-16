<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DisponibilidadTutor extends Model
{
    use HasFactory;

    protected $table = 'disponibilidad_tutor';
    protected $primaryKey = 'id_disponibilidad';

    protected $fillable = [
        'tutor_id',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'disponible',
        'notas',
    ];

    protected $casts = [
        'fecha' => 'date',
        'disponible' => 'boolean',
    ];

    public function tutor()
    {
        return $this->belongsTo(Usuario::class, 'tutor_id', 'id_usuario');
    }
}