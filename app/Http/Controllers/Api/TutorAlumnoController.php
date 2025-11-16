<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Models\Vuelo;
use App\Models\BitacoraVuelo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TutorAlumnoController extends Controller
{
    /**
     * Listar alumnos asignados al tutor
     */
    public function misAlumnos(Request $request)
    {
        $tutorId = auth()->user()->id_usuario;

        // Obtener alumnos que tienen al menos un vuelo con este tutor
        $alumnos = Usuario::where('rol', 'Alumno')
            ->where('activo', true)
            ->whereHas('vuelosComoAlumno', function($query) use ($tutorId) {
                $query->where('tutor_id', $tutorId);
            })
            ->with(['vuelosComoAlumno' => function($query) use ($tutorId) {
                $query->where('tutor_id', $tutorId);
            }])
            ->get()
            ->map(function($alumno) use ($tutorId) {
                $vuelos = Vuelo::where('alumno_id', $alumno->id_usuario)
                              ->where('tutor_id', $tutorId)
                              ->get();

                $vuelosCompletados = $vuelos->where('estado', 'Completado');
                
                $horasTotales = $vuelosCompletados->sum('horas_voladas') ?? 0;
                
                // Calcular promedio de calificaciones
                $bitacoras = BitacoraVuelo::whereIn('vuelo_id', $vuelosCompletados->pluck('id_vuelo'))
                    ->whereNotNull('calificacion_general')
                    ->get();
                
                $promedioCalificacion = $bitacoras->avg('calificacion_general') ?? 0;

                // Último vuelo
                $ultimoVuelo = $vuelos->sortByDesc('fecha')->first();

                // Próximo vuelo
                $proximoVuelo = Vuelo::where('alumno_id', $alumno->id_usuario)
                    ->where('tutor_id', $tutorId)
                    ->where('estado', 'Programado')
                    ->where('fecha', '>=', now())
                    ->orderBy('fecha')
                    ->orderBy('hora_inicio')
                    ->first();

                return [
                    'id_usuario' => $alumno->id_usuario,
                    'nombre' => $alumno->nombre,
                    'apellido' => $alumno->apellido,
                    'correo' => $alumno->correo,
                    'telefono' => $alumno->telefono,
                    'estadisticas' => [
                        'total_vuelos' => $vuelos->count(),
                        'vuelos_completados' => $vuelosCompletados->count(),
                        'vuelos_programados' => $vuelos->where('estado', 'Programado')->count(),
                        'horas_totales' => round($horasTotales, 2),
                        'promedio_calificacion' => round($promedioCalificacion, 2),
                        'ultimo_vuelo' => $ultimoVuelo ? [
                            'fecha' => $ultimoVuelo->fecha,
                            'estado' => $ultimoVuelo->estado
                        ] : null,
                        'proximo_vuelo' => $proximoVuelo ? [
                            'id_vuelo' => $proximoVuelo->id_vuelo,
                            'fecha' => $proximoVuelo->fecha,
                            'hora_inicio' => $proximoVuelo->hora_inicio,
                            'avioneta' => $proximoVuelo->avioneta->codigo ?? null
                        ] : null
                    ]
                ];
            });

        return response()->json($alumnos);
    }

    /**
     * Ver progreso detallado de un alumno
     */
    public function progresoAlumno($alumnoId)
    {
        $tutorId = auth()->user()->id_usuario;
        
        $alumno = Usuario::findOrFail($alumnoId);
        
        if ($alumno->rol !== 'Alumno') {
            return response()->json([
                'message' => 'El usuario no es un alumno'
            ], 422);
        }

        // Verificar que el tutor tenga vuelos con este alumno
        $tieneVuelos = Vuelo::where('alumno_id', $alumnoId)
            ->where('tutor_id', $tutorId)
            ->exists();

        if (!$tieneVuelos) {
            return response()->json([
                'message' => 'No tienes acceso a este alumno'
            ], 403);
        }

        // Obtener todos los vuelos
        $vuelos = Vuelo::where('alumno_id', $alumnoId)
            ->where('tutor_id', $tutorId)
            ->with('avioneta')
            ->orderBy('fecha', 'desc')
            ->get();

        $vuelosCompletados = $vuelos->where('estado', 'Completado');

        // Obtener bitácoras
        $bitacoras = BitacoraVuelo::whereIn('vuelo_id', $vuelosCompletados->pluck('id_vuelo'))
            ->with('vuelo.avioneta')
            ->orderBy('created_at', 'desc')
            ->get();

        // Calcular estadísticas generales
        $estadisticas = [
            'total_vuelos' => $vuelos->count(),
            'vuelos_completados' => $vuelosCompletados->count(),
            'vuelos_programados' => $vuelos->where('estado', 'Programado')->count(),
            'horas_totales' => round($vuelosCompletados->sum('horas_voladas') ?? 0, 2),
            'promedio_calificacion_general' => round($bitacoras->avg('calificacion_general') ?? 0, 2),
            'promedio_despegue' => round($bitacoras->avg('calificacion_despegue') ?? 0, 2),
            'promedio_vuelo' => round($bitacoras->avg('calificacion_vuelo') ?? 0, 2),
            'promedio_aterrizaje' => round($bitacoras->avg('calificacion_aterrizaje') ?? 0, 2),
            'promedio_comunicacion' => round($bitacoras->avg('calificacion_comunicacion') ?? 0, 2),
            'total_despegues' => $bitacoras->sum('numero_despegues'),
            'total_aterrizajes' => $bitacoras->sum('numero_aterrizajes'),
        ];

        // Maniobras realizadas (todas únicas)
        $maniobrasTotales = $bitacoras->flatMap(function ($bitacora) {
            return $bitacora->maniobras_realizadas ?? [];
        })->unique()->values();

        // Progresión de calificaciones en el tiempo
        $progresionCalificaciones = $bitacoras->map(function($bitacora) {
            return [
                'fecha' => $bitacora->vuelo->fecha,
                'calificacion_general' => $bitacora->calificacion_general,
                'calificacion_despegue' => $bitacora->calificacion_despegue,
                'calificacion_vuelo' => $bitacora->calificacion_vuelo,
                'calificacion_aterrizaje' => $bitacora->calificacion_aterrizaje,
                'calificacion_comunicacion' => $bitacora->calificacion_comunicacion,
            ];
        })->reverse()->values();

        // Últimas bitácoras
        $ultimasBitacoras = $bitacoras->take(5);

        return response()->json([
            'alumno' => [
                'id_usuario' => $alumno->id_usuario,
                'nombre' => $alumno->nombre,
                'apellido' => $alumno->apellido,
                'correo' => $alumno->correo,
            ],
            'estadisticas' => $estadisticas,
            'maniobras_dominadas' => $maniobrasTotales,
            'progresion_calificaciones' => $progresionCalificaciones,
            'ultimas_bitacoras' => $ultimasBitacoras,
            'proximos_vuelos' => $vuelos->where('estado', 'Programado')->take(3)->values()
        ]);
    }
}