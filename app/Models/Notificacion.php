<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    use HasFactory;

    protected $table = 'notificacion';
    protected $primaryKey = 'id_notificacion';

    protected $fillable = [
        'usuario_id',
        'vuelo_id',
        'tipo',
        'titulo',
        'mensaje',
        'leida',
        'fecha_leida',
    ];

    protected $casts = [
        'leida' => 'boolean',
        'fecha_leida' => 'datetime',
    ];

    // Relaciones
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id', 'id_usuario');
    }

    public function vuelo()
    {
        return $this->belongsTo(Vuelo::class, 'vuelo_id', 'id_vuelo');
    }

    // Marcar como leída
    public function marcarComoLeida()
    {
        $this->update([
            'leida' => true,
            'fecha_leida' => now()
        ]);
    }

    // Scopes
    public function scopeNoLeidas($query)
    {
        return $query->where('leida', false);
    }

    public function scopeLeidas($query)
    {
        return $query->where('leida', true);
    }

    public function scopePorUsuario($query, $usuarioId)
    {
        return $query->where('usuario_id', $usuarioId);
    }

    // Crear notificación de vuelo asignado
    public static function crearNotificacionVueloAsignado($vuelo)
    {
        self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Asignado',
            'titulo' => 'Nuevo Vuelo Asignado',
            'mensaje' => "Se te ha asignado un vuelo para el {$vuelo->fecha} a las {$vuelo->hora_inicio} con el tutor {$vuelo->tutor->nombre_completo}.",
        ]);
    }

    // Crear notificación de vuelo cancelado
    public static function crearNotificacionVueloCancelado($vuelo)
    {
        self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Cancelado',
            'titulo' => 'Vuelo Cancelado',
            'mensaje' => "Tu vuelo programado para el {$vuelo->fecha} a las {$vuelo->hora_inicio} ha sido cancelado.",
        ]);
    }

    // Crear notificación de vuelo modificado
    public static function crearNotificacionVueloModificado($vuelo)
    {
        self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Modificado',
            'titulo' => 'Vuelo Modificado',
            'mensaje' => "Tu vuelo ha sido modificado. Nueva fecha: {$vuelo->fecha} a las {$vuelo->hora_inicio}.",
        ]);
    }
}