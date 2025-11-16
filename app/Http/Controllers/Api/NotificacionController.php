<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    /**
     * Obtener notificaciones del usuario autenticado
     */
    public function index(Request $request)
    {
        $query = Notificacion::with(['vuelo.alumno', 'vuelo.tutor', 'vuelo.avioneta'])
                             ->porUsuario(auth()->user()->id_usuario);

        // Filtrar por estado de lectura
        if ($request->has('leida')) {
            if ($request->leida === 'true' || $request->leida === '1') {
                $query->leidas();
            } else {
                $query->noLeidas();
            }
        }

        $notificaciones = $query->orderBy('created_at', 'desc')->get();

        return response()->json($notificaciones);
    }

    /**
     * Contar notificaciones no leídas
     */
    public function contarNoLeidas()
    {
        $count = Notificacion::porUsuario(auth()->user()->id_usuario)
                            ->noLeidas()
                            ->count();

        return response()->json(['count' => $count]);
    }

    /**
     * Marcar notificación como leída
     */
    public function marcarComoLeida($id)
    {
        $notificacion = Notificacion::findOrFail($id);

        // Verificar que la notificación pertenece al usuario autenticado
        if ($notificacion->usuario_id !== auth()->user()->id_usuario) {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $notificacion->marcarComoLeida();

        return response()->json([
            'message' => 'Notificación marcada como leída',
            'notificacion' => $notificacion
        ]);
    }

    /**
     * Marcar todas las notificaciones como leídas
     */
    public function marcarTodasComoLeidas()
    {
        Notificacion::porUsuario(auth()->user()->id_usuario)
                   ->noLeidas()
                   ->update([
                       'leida' => true,
                       'fecha_leida' => now()
                   ]);

        return response()->json([
            'message' => 'Todas las notificaciones marcadas como leídas'
        ]);
    }

    /**
     * Eliminar notificación
     */
    public function destroy($id)
    {
        $notificacion = Notificacion::findOrFail($id);

        // Verificar que la notificación pertenece al usuario autenticado
        if ($notificacion->usuario_id !== auth()->user()->id_usuario) {
            return response()->json([
                'message' => 'No autorizado'
            ], 403);
        }

        $notificacion->delete();

        return response()->json([
            'message' => 'Notificación eliminada'
        ]);
    }
}