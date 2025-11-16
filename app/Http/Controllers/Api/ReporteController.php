<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vuelo;
use App\Models\Usuario;
use App\Models\Avioneta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReporteController extends Controller
{
    /**
     * Dashboard general con estadísticas principales
     */
    public function dashboard()
    {
        $data = [
            // Estadísticas generales
            'usuarios' => [
                'total' => Usuario::count(),
                'alumnos' => Usuario::where('rol', 'Alumno')->count(),
                'tutores' => Usuario::where('rol', 'Tutor')->count(),
                'activos' => Usuario::where('activo', true)->count(),
            ],
            'avionetas' => [
                'total' => Avioneta::count(),
                'activas' => Avioneta::where('estado', 'Activo')->count(),
                'mantenimiento' => Avioneta::where('estado', 'Mantenimiento')->count(),
                'horas_totales' => Avioneta::sum('horas_vuelo'),
            ],
            'vuelos' => [
                'total' => Vuelo::count(),
                'programados' => Vuelo::where('estado', 'Programado')->count(),
                'completados' => Vuelo::where('estado', 'Completado')->count(),
                'cancelados' => Vuelo::where('estado', 'Cancelado')->count(),
                'horas_voladas' => Vuelo::where('estado', 'Completado')->sum('horas_voladas'),
                'hoy' => Vuelo::whereDate('fecha', Carbon::today())->count(),
                'esta_semana' => Vuelo::whereBetween('fecha', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()])->count(),
            ],
        ];

        return response()->json($data);
    }

    /**
     * Vuelos por tutor
     */
    public function vuelosPorTutor(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $vuelosPorTutor = Vuelo::select('tutor_id', DB::raw('count(*) as total_vuelos'), DB::raw('sum(horas_voladas) as total_horas'))
            ->with('tutor:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->groupBy('tutor_id')
            ->orderBy('total_vuelos', 'desc')
            ->get();

        return response()->json($vuelosPorTutor);
    }

    /**
     * Vuelos por alumno
     */
    public function vuelosPorAlumno(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $vuelosPorAlumno = Vuelo::select('alumno_id', DB::raw('count(*) as total_vuelos'), DB::raw('sum(horas_voladas) as total_horas'))
            ->with('alumno:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('alumno_id')
            ->orderBy('total_horas', 'desc')
            ->get();

        return response()->json($vuelosPorAlumno);
    }

    /**
     * Uso de avionetas
     */
    public function usoAvionetas(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $usoAvionetas = Vuelo::select('avioneta_id', DB::raw('count(*) as total_vuelos'), DB::raw('sum(horas_voladas) as total_horas'))
            ->with('avioneta:id_avioneta,codigo,modelo')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('avioneta_id')
            ->orderBy('total_horas', 'desc')
            ->get();

        return response()->json($usoAvionetas);
    }

    /**
     * Mapa de calor de horarios (heatmap)
     */
    public function mapaCalorHorarios(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(1));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $vuelos = Vuelo::whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->whereIn('estado', ['Programado', 'En Curso', 'Completado'])
            ->select('fecha', 'hora_inicio')
            ->get();

        // Organizar datos por día de la semana y hora
        $heatmap = [];
        $diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        foreach ($vuelos as $vuelo) {
            $fecha = Carbon::parse($vuelo->fecha);
            $diaSemana = $diasSemana[$fecha->dayOfWeek];
            $hora = Carbon::parse($vuelo->hora_inicio)->format('H:00');

            if (!isset($heatmap[$diaSemana])) {
                $heatmap[$diaSemana] = [];
            }

            if (!isset($heatmap[$diaSemana][$hora])) {
                $heatmap[$diaSemana][$hora] = 0;
            }

            $heatmap[$diaSemana][$hora]++;
        }

        return response()->json($heatmap);
    }

    /**
     * Vuelos por mes (últimos 12 meses)
     */
    public function vuelosPorMes()
    {
        $vuelosPorMes = Vuelo::select(
                DB::raw('EXTRACT(YEAR FROM fecha) as año'),
                DB::raw('EXTRACT(MONTH FROM fecha) as mes'),
                DB::raw('count(*) as total_vuelos'),
                DB::raw('sum(CASE WHEN estado = \'Completado\' THEN horas_voladas ELSE 0 END) as total_horas')
            )
            ->where('fecha', '>=', Carbon::now()->subMonths(12))
            ->groupBy('año', 'mes')
            ->orderBy('año', 'desc')
            ->orderBy('mes', 'desc')
            ->get();

        return response()->json($vuelosPorMes);
    }

    /**
     * Estado de avionetas con horas de vuelo
     */
    public function estadoFlota()
    {
        $avionetas = Avioneta::withCount(['vuelos as vuelos_completados' => function ($query) {
            $query->where('estado', 'Completado');
        }])
        ->withSum(['vuelos as horas_totales' => function ($query) {
            $query->where('estado', 'Completado');
        }], 'horas_voladas')
        ->get();

        return response()->json($avionetas);
    }

    /**
     * Top alumnos por horas de vuelo
     */
    public function topAlumnos(Request $request)
    {
        $limit = $request->get('limit', 10);

        $topAlumnos = Usuario::select('usuario.id_usuario', 'usuario.nombre', 'usuario.apellido')
            ->join('vuelo', 'usuario.id_usuario', '=', 'vuelo.alumno_id')
            ->where('usuario.rol', 'Alumno')
            ->where('vuelo.estado', 'Completado')
            ->selectRaw('sum(vuelo.horas_voladas) as total_horas')
            ->selectRaw('count(vuelo.id_vuelo) as total_vuelos')
            ->groupBy('usuario.id_usuario', 'usuario.nombre', 'usuario.apellido')
            ->orderBy('total_horas', 'desc')
            ->limit($limit)
            ->get();

        return response()->json($topAlumnos);
    }

    /**
     * Tendencia de vuelos (últimos 30 días)
     */
    public function tendenciaVuelos()
    {
        $tendencia = Vuelo::select(
                DB::raw('DATE(fecha) as fecha'),
                DB::raw('count(*) as total')
            )
            ->where('fecha', '>=', Carbon::now()->subDays(30))
            ->groupBy('fecha')
            ->orderBy('fecha', 'asc')
            ->get();

        return response()->json($tendencia);
    }
}