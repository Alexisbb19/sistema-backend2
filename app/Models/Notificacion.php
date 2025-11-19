<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Mail\VueloNotificationMail;
use Illuminate\Support\Facades\Mail;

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

    // Crear notificación de vuelo asignado CON EMAIL
    public static function crearNotificacionVueloAsignado($vuelo)
    {
        $notificacion = self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Asignado',
            'titulo' => 'Nuevo Vuelo Asignado',
            'mensaje' => "Se te ha asignado un vuelo para el {$vuelo->fecha} a las {$vuelo->hora_inicio} con el tutor {$vuelo->tutor->nombre_completo}.",
        ]);

        // Enviar email
        try {
            Mail::to($vuelo->alumno->correo)
                ->send(new VueloNotificationMail('asignado', $vuelo, $vuelo->alumno));
        } catch (\Exception $e) {
            \Log::error('Error enviando email: ' . $e->getMessage());
        }

        return $notificacion;
    }

    // Crear notificación de vuelo cancelado CON EMAIL
    public static function crearNotificacionVueloCancelado($vuelo)
    {
        $notificacion = self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Cancelado',
            'titulo' => 'Vuelo Cancelado',
            'mensaje' => "Tu vuelo programado para el {$vuelo->fecha} a las {$vuelo->hora_inicio} ha sido cancelado.",
        ]);

        // Enviar email
        try {
            Mail::to($vuelo->alumno->correo)
                ->send(new VueloNotificationMail('cancelado', $vuelo, $vuelo->alumno));
        } catch (\Exception $e) {
            \Log::error('Error enviando email: ' . $e->getMessage());
        }

        return $notificacion;
    }

    // Crear notificación de vuelo modificado CON EMAIL
    public static function crearNotificacionVueloModificado($vuelo)
    {
        $notificacion = self::create([
            'usuario_id' => $vuelo->alumno_id,
            'vuelo_id' => $vuelo->id_vuelo,
            'tipo' => 'Vuelo Modificado',
            'titulo' => 'Vuelo Modificado',
            'mensaje' => "Tu vuelo ha sido modificado. Nueva fecha: {$vuelo->fecha} a las {$vuelo->hora_inicio}.",
        ]);

        // Enviar email
        try {
            Mail::to($vuelo->alumno->correo)
                ->send(new VueloNotificationMail('modificado', $vuelo, $vuelo->alumno));
        } catch (\Exception $e) {
            \Log::error('Error enviando email: ' . $e->getMessage());
        }

        return $notificacion;
    }
}