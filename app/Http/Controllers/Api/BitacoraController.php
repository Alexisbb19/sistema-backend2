<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BitacoraVuelo;
use App\Models\Vuelo;
use Illuminate\Http\Request;

class BitacoraController extends Controller
{
    /**
     * Obtener bitácora de un vuelo
     */
    public function show($vueloId)
    {
        $bitacora = BitacoraVuelo::where('vuelo_id', $vueloId)
                                 ->with('vuelo.alumno', 'vuelo.tutor', 'vuelo.avioneta')
                                 ->first();

        if (!$bitacora) {
            return response()->json([
                'message' => 'No se encontró bitácora para este vuelo',
                'bitacora' => null
            ], 404);
        }

        return response()->json($bitacora);
    }

    /**
     * Crear o actualizar bitácora de vuelo (solo tutores)
     */
    public function store(Request $request, $vueloId)
    {
        $vuelo = Vuelo::findOrFail($vueloId);
        $tutorId = auth()->user()->id_usuario;

        // Verificar que el vuelo pertenece al tutor autenticado
        if ($vuelo->tutor_id !== $tutorId) {
            return response()->json([
                'message' => 'No tienes permiso para modificar este vuelo'
            ], 403);
        }

        // Verificar que el vuelo esté completado
        if ($vuelo->estado !== 'Completado') {
            return response()->json([
                'message' => 'Solo puedes registrar la bitácora de vuelos completados'
            ], 422);
        }

        $request->validate([
            'calificacion_general' => 'nullable|integer|min:1|max:5',
            'calificacion_despegue' => 'nullable|integer|min:1|max:5',
            'calificacion_vuelo' => 'nullable|integer|min:1|max:5',
            'calificacion_aterrizaje' => 'nullable|integer|min:1|max:5',
            'calificacion_comunicacion' => 'nullable|integer|min:1|max:5',
            'maniobras_realizadas' => 'nullable|array',
            'observaciones_tecnicas' => 'nullable|string',
            'observaciones_generales' => 'nullable|string',
            'areas_mejorar' => 'nullable|string',
            'logros' => 'nullable|string',
            'condiciones_climaticas' => 'nullable|string|max:100',
            'visibilidad' => 'nullable|string|max:50',
            'viento' => 'nullable|string|max:50',
            'horas_vuelo_real' => 'nullable|numeric|min:0',
            'horas_vuelo_simulador' => 'nullable|numeric|min:0',
            'numero_aterrizajes' => 'nullable|integer|min:0',
            'numero_despegues' => 'nullable|integer|min:0',
            'hubo_incidente' => 'nullable|boolean',
            'descripcion_incidente' => 'nullable|string',
        ]);

        $bitacora = BitacoraVuelo::updateOrCreate(
            ['vuelo_id' => $vueloId],
            $request->all()
        );

        $bitacora->load('vuelo.alumno', 'vuelo.tutor', 'vuelo.avioneta');

        return response()->json([
            'message' => 'Bitácora guardada exitosamente',
            'bitacora' => $bitacora
        ]);
    }

    /**
     * Obtener historial de bitácoras de un alumno
     */
    public function historialAlumno($alumnoId)
    {
        $tutorId = auth()->user()->id_usuario;

        $bitacoras = BitacoraVuelo::whereHas('vuelo', function ($query) use ($alumnoId, $tutorId) {
            $query->where('alumno_id', $alumnoId)
                  ->where('tutor_id', $tutorId)
                  ->where('estado', 'Completado');
        })
        ->with('vuelo.avioneta')
        ->orderBy('created_at', 'desc')
        ->get();

        // Calcular estadísticas del alumno
        $stats = [
            'total_vuelos' => $bitacoras->count(),
            'promedio_calificacion' => $bitacoras->avg('calificacion_general'),
            'total_horas' => $bitacoras->sum('horas_vuelo_real'),
            'total_aterrizajes' => $bitacoras->sum('numero_aterrizajes'),
            'total_despegues' => $bitacoras->sum('numero_despegues'),
            'maniobras_totales' => $bitacoras->flatMap(function ($bitacora) {
                return $bitacora->maniobras_realizadas ?? [];
            })->unique()->values(),
        ];

        return response()->json([
            'bitacoras' => $bitacoras,
            'estadisticas' => $stats
        ]);
    }

    /**
     * Obtener lista de maniobras disponibles
     */
    public function listarManiobras()
    {
        $maniobras = [
            ['id' => 'despegue_normal', 'nombre' => 'Despegue Normal', 'categoria' => 'Básico'],
            ['id' => 'despegue_corto', 'nombre' => 'Despegue Corto', 'categoria' => 'Avanzado'],
            ['id' => 'aterrizaje_normal', 'nombre' => 'Aterrizaje Normal', 'categoria' => 'Básico'],
            ['id' => 'aterrizaje_corto', 'nombre' => 'Aterrizaje Corto', 'categoria' => 'Avanzado'],
            ['id' => 'aterrizaje_precision', 'nombre' => 'Aterrizaje de Precisión', 'categoria' => 'Avanzado'],
            ['id' => 'viraje_coordinado', 'nombre' => 'Viraje Coordinado', 'categoria' => 'Básico'],
            ['id' => 'viraje_inclinado', 'nombre' => 'Viraje Inclinado (45°)', 'categoria' => 'Intermedio'],
            ['id' => 'perdida_potencia', 'nombre' => 'Pérdida de Potencia', 'categoria' => 'Intermedio'],
            ['id' => 'recuperacion_perdida', 'nombre' => 'Recuperación de Pérdida', 'categoria' => 'Intermedio'],
            ['id' => 'vuelo_lento', 'nombre' => 'Vuelo Lento', 'categoria' => 'Básico'],
            ['id' => 'navegacion_visual', 'nombre' => 'Navegación Visual', 'categoria' => 'Básico'],
            ['id' => 'navegacion_instrumental', 'nombre' => 'Navegación Instrumental', 'categoria' => 'Avanzado'],
            ['id' => 'emergencia_motor', 'nombre' => 'Simulación de Emergencia de Motor', 'categoria' => 'Avanzado'],
            ['id' => 'toque_y_despegue', 'nombre' => 'Toque y Despegue (Touch and Go)', 'categoria' => 'Básico'],
            ['id' => 'circuito_trafico', 'nombre' => 'Circuito de Tráfico', 'categoria' => 'Básico'],
            ['id' => 'comunicacion_torre', 'nombre' => 'Comunicación con Torre', 'categoria' => 'Básico'],
            ['id' => 'vuelo_cross_country', 'nombre' => 'Vuelo Cross-Country', 'categoria' => 'Intermedio'],
            ['id' => 'aproximacion_instrumental', 'nombre' => 'Aproximación Instrumental', 'categoria' => 'Avanzado'],
        ];

        return response()->json($maniobras);
    }
}