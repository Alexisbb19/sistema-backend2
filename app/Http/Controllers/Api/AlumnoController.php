<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vuelo;
use App\Models\BitacoraVuelo;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Carbon\Carbon;

class AlumnoController extends Controller
{
    /**
     * Dashboard del alumno con estadísticas
     */
    public function dashboard()
    {
        $alumnoId = auth()->user()->id_usuario;
        
        // Obtener vuelos
        $vuelos = Vuelo::where('alumno_id', $alumnoId)->get();
        $vuelosCompletados = $vuelos->where('estado', 'Completado');
        
        // Calcular estadísticas
        $stats = [
            'total_vuelos' => $vuelos->count(),
            'vuelos_completados' => $vuelosCompletados->count(),
            'vuelos_programados' => $vuelos->where('estado', 'Programado')->count(),
            'horas_totales' => $vuelosCompletados->sum('horas_voladas') ?? 0,
        ];

        // Obtener bitácoras con calificaciones
        $bitacoras = BitacoraVuelo::whereIn('vuelo_id', $vuelosCompletados->pluck('id_vuelo'))
            ->whereNotNull('calificacion_general')
            ->get();
        
        $stats['promedio_calificacion'] = $bitacoras->avg('calificacion_general') ?? 0;
        $stats['mejor_calificacion'] = $bitacoras->max('calificacion_general') ?? 0;
        
        // Próximo vuelo
        $proximoVuelo = Vuelo::where('alumno_id', $alumnoId)
            ->where('estado', 'Programado')
            ->where('fecha', '>=', now())
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->with(['tutor', 'avioneta'])
            ->first();

        // Último vuelo completado
        $ultimoVuelo = Vuelo::where('alumno_id', $alumnoId)
            ->where('estado', 'Completado')
            ->orderBy('fecha', 'desc')
            ->with(['tutor', 'avioneta', 'bitacora'])
            ->first();

        // Vuelos por mes (últimos 6 meses)
        $vuelosPorMes = $this->getVuelosPorMes($alumnoId);

        // Progresión de calificaciones
        $progresion = BitacoraVuelo::whereIn('vuelo_id', $vuelosCompletados->pluck('id_vuelo'))
            ->whereNotNull('calificacion_general')
            ->with('vuelo')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function($bitacora) {
                return [
                    'fecha' => $bitacora->vuelo->fecha,
                    'calificacion' => $bitacora->calificacion_general
                ];
            });

        return response()->json([
            'estadisticas' => $stats,
            'proximo_vuelo' => $proximoVuelo,
            'ultimo_vuelo' => $ultimoVuelo,
            'vuelos_por_mes' => $vuelosPorMes,
            'progresion_calificaciones' => $progresion
        ]);
    }

    /**
     * Obtener horario semanal del alumno
     */
    public function horarioSemanal(Request $request)
    {
        $alumnoId = auth()->user()->id_usuario;
        
        // Obtener fecha de inicio de semana (si se proporciona, sino usar la actual)
        $startDate = $request->fecha_inicio 
            ? Carbon::parse($request->fecha_inicio)->startOfWeek()
            : Carbon::now()->startOfWeek();
        
        $endDate = $startDate->copy()->endOfWeek();

        $vuelos = Vuelo::where('alumno_id', $alumnoId)
            ->whereBetween('fecha', [$startDate, $endDate])
            ->whereIn('estado', ['Programado', 'En Curso'])
            ->with(['tutor', 'avioneta'])
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->get();

        // Agrupar por día
        $horarioPorDia = [];
        for ($i = 0; $i < 7; $i++) {
            $dia = $startDate->copy()->addDays($i);
            $horarioPorDia[$dia->format('Y-m-d')] = [
                'fecha' => $dia->format('Y-m-d'),
                'dia_nombre' => $dia->locale('es')->dayName,
                'vuelos' => $vuelos->where('fecha', $dia->format('Y-m-d'))->values()
            ];
        }

        return response()->json([
            'semana_inicio' => $startDate->format('Y-m-d'),
            'semana_fin' => $endDate->format('Y-m-d'),
            'horario' => array_values($horarioPorDia)
        ]);
    }

    /**
     * Obtener historial de vuelos completados
     */
    public function historialVuelos(Request $request)
    {
        $alumnoId = auth()->user()->id_usuario;
        
        $query = Vuelo::where('alumno_id', $alumnoId)
            ->where('estado', 'Completado')
            ->with(['tutor', 'avioneta', 'bitacora']);

        // Filtros opcionales
        if ($request->has('fecha_inicio') && $request->has('fecha_fin')) {
            $query->whereBetween('fecha', [$request->fecha_inicio, $request->fecha_fin]);
        }

        if ($request->has('tutor_id')) {
            $query->where('tutor_id', $request->tutor_id);
        }

        $vuelos = $query->orderBy('fecha', 'desc')->get();

        return response()->json($vuelos);
    }

    /**
     * Ver detalle de un vuelo específico
     */
    public function verVuelo($id)
    {
        $alumnoId = auth()->user()->id_usuario;
        
        $vuelo = Vuelo::where('id_vuelo', $id)
            ->where('alumno_id', $alumnoId)
            ->with(['tutor', 'avioneta', 'bitacora'])
            ->firstOrFail();

        return response()->json($vuelo);
    }

    /**
     * Ver bitácora de un vuelo
     */
    public function verBitacora($vueloId)
    {
        $alumnoId = auth()->user()->id_usuario;
        
        // Verificar que el vuelo pertenece al alumno
        $vuelo = Vuelo::where('id_vuelo', $vueloId)
            ->where('alumno_id', $alumnoId)
            ->firstOrFail();

        $bitacora = BitacoraVuelo::where('vuelo_id', $vueloId)
            ->with(['vuelo.tutor', 'vuelo.avioneta'])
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
     * Obtener progreso personal del alumno
     */
    public function miProgreso()
    {
        $alumnoId = auth()->user()->id_usuario;
        $alumno = Usuario::findOrFail($alumnoId);

        $vuelos = Vuelo::where('alumno_id', $alumnoId)->get();
        $vuelosCompletados = $vuelos->where('estado', 'Completado');

        // Obtener todas las bitácoras
        $bitacoras = BitacoraVuelo::whereIn('vuelo_id', $vuelosCompletados->pluck('id_vuelo'))
            ->with('vuelo.avioneta')
            ->get();

        // Estadísticas detalladas
        $estadisticas = [
            'total_vuelos' => $vuelos->count(),
            'vuelos_completados' => $vuelosCompletados->count(),
            'horas_totales' => round($vuelosCompletados->sum('horas_voladas') ?? 0, 2),
            'promedio_calificacion_general' => round($bitacoras->avg('calificacion_general') ?? 0, 2),
            'promedio_despegue' => round($bitacoras->avg('calificacion_despegue') ?? 0, 2),
            'promedio_vuelo' => round($bitacoras->avg('calificacion_vuelo') ?? 0, 2),
            'promedio_aterrizaje' => round($bitacoras->avg('calificacion_aterrizaje') ?? 0, 2),
            'promedio_comunicacion' => round($bitacoras->avg('calificacion_comunicacion') ?? 0, 2),
            'total_despegues' => $bitacoras->sum('numero_despegues'),
            'total_aterrizajes' => $bitacoras->sum('numero_aterrizajes'),
        ];

        // Maniobras dominadas
        $maniobras = $bitacoras->flatMap(function ($bitacora) {
            return $bitacora->maniobras_realizadas ?? [];
        })->unique()->values();

        // Tutores con los que ha volado
        $tutores = $vuelosCompletados->map(function($vuelo) {
            return [
                'id' => $vuelo->tutor_id,
                'nombre' => $vuelo->tutor->nombre_completo,
                'vuelos' => 1
            ];
        })->groupBy('id')->map(function($group) {
            return [
                'id' => $group->first()['id'],
                'nombre' => $group->first()['nombre'],
                'vuelos' => $group->count()
            ];
        })->values();

        return response()->json([
            'alumno' => [
                'id_usuario' => $alumno->id_usuario,
                'nombre_completo' => $alumno->nombre_completo,
                'correo' => $alumno->correo,
            ],
            'estadisticas' => $estadisticas,
            'maniobras_dominadas' => $maniobras,
            'tutores' => $tutores,
            'ultimas_bitacoras' => $bitacoras->take(5)
        ]);
    }

    /**
     * Calcular vuelos por mes
     */
    private function getVuelosPorMes($alumnoId)
    {
        $vuelos = Vuelo::where('alumno_id', $alumnoId)
            ->where('estado', 'Completado')
            ->where('fecha', '>=', Carbon::now()->subMonths(6))
            ->get();

        $vuelosPorMes = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = Carbon::now()->subMonths($i);
            $count = $vuelos->filter(function($vuelo) use ($mes) {
                return Carbon::parse($vuelo->fecha)->format('Y-m') === $mes->format('Y-m');
            })->count();

            $vuelosPorMes[] = [
                'mes' => $mes->locale('es')->monthName,
                'anio' => $mes->year,
                'cantidad' => $count
            ];
        }

        return $vuelosPorMes;
    }
}