<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DisponibilidadTutor;
use App\Models\ReporteFalla;
use App\Models\Avioneta;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class TutorDisponibilidadController extends Controller
{
    /**
     * Obtener disponibilidad del tutor
     */
    public function getDisponibilidad()
    {
        $tutorId = auth()->user()->id_usuario;
        
        $disponibilidad = DisponibilidadTutor::where('tutor_id', $tutorId)
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json($disponibilidad);
    }

    /**
     * Actualizar disponibilidad del tutor
     */
    public function updateDisponibilidad(Request $request)
    {
        $request->validate([
            'fecha' => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'required|date_format:H:i|after:hora_inicio',
            'disponible' => 'required|boolean',
            'notas' => 'nullable|string',
        ]);

        $tutorId = auth()->user()->id_usuario;

        $disponibilidad = DisponibilidadTutor::updateOrCreate(
            [
                'tutor_id' => $tutorId,
                'fecha' => $request->fecha,
            ],
            [
                'hora_inicio' => $request->hora_inicio,
                'hora_fin' => $request->hora_fin,
                'disponible' => $request->disponible,
                'notas' => $request->notas,
            ]
        );

        return response()->json([
            'message' => 'Disponibilidad actualizada exitosamente',
            'disponibilidad' => $disponibilidad
        ]);
    }

    /**
     * Reportar falla
     */
    public function reportarFalla(Request $request)
    {
        $request->validate([
            'avioneta_id' => 'required|exists:avioneta,id_avioneta',
            'tipo_falla' => 'required|in:Mecánica,Eléctrica,Estructural,Instrumentos,Otra',
            'severidad' => 'required|in:Baja,Media,Alta,Crítica',
            'descripcion' => 'required|string|min:10',
            'requiere_atencion_inmediata' => 'boolean',
        ]);

        $tutorId = auth()->user()->id_usuario;

        $reporte = ReporteFalla::create([
            'avioneta_id' => $request->avioneta_id,
            'reportado_por' => $tutorId,
            'tipo_falla' => $request->tipo_falla,
            'severidad' => $request->severidad,
            'descripcion' => $request->descripcion,
            'requiere_atencion_inmediata' => $request->requiere_atencion_inmediata ?? false,
            'estado' => 'Reportado',
        ]);

        // Si es crítico o requiere atención inmediata, cambiar estado de avioneta
        if ($request->severidad === 'Crítica' || $request->requiere_atencion_inmediata) {
            $avioneta = Avioneta::find($request->avioneta_id);
            $avioneta->update(['estado' => 'Mantenimiento']);
        }

        // Notificar a administradores
        $this->notificarAdministradores($reporte);

        $reporte->load(['avioneta', 'reportadoPor']);

        return response()->json([
            'message' => 'Falla reportada exitosamente',
            'reporte' => $reporte
        ], 201);
    }

    /**
     * Listar reportes de fallas del tutor
     */
    public function misReportes()
    {
        $tutorId = auth()->user()->id_usuario;

        $reportes = ReporteFalla::where('reportado_por', $tutorId)
            ->with(['avioneta', 'reportadoPor'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($reportes);
    }

    /**
     * Ver detalle de un reporte
     */
    public function verReporte($id)
    {
        $tutorId = auth()->user()->id_usuario;

        $reporte = ReporteFalla::where('id_reporte', $id)
            ->where('reportado_por', $tutorId)
            ->with(['avioneta', 'reportadoPor'])
            ->firstOrFail();

        return response()->json($reporte);
    }

    /**
     * Notificar a administradores sobre nueva falla
     */
    private function notificarAdministradores($reporte)
    {
        $administradores = \App\Models\Usuario::where('rol', 'Administrador')
            ->where('activo', true)
            ->get();

        $avioneta = $reporte->avioneta;
        $severidad = $reporte->severidad;

        foreach ($administradores as $admin) {
            Notificacion::create([
                'usuario_id' => $admin->id_usuario,
                'tipo' => 'Alerta',
                'titulo' => "Falla Reportada - Severidad: {$severidad}",
                'mensaje' => "Se ha reportado una falla de severidad {$severidad} en la avioneta {$avioneta->codigo}. Tipo: {$reporte->tipo_falla}",
                'leida' => false,
            ]);
        }
    }
}