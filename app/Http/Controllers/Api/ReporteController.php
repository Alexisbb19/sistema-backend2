<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vuelo;
use App\Models\Usuario;
use App\Models\Avioneta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class ReporteController extends Controller
{
    /**
     * Dashboard general con estadísticas principales
     */
    public function dashboard()
    {
        $data = [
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
                'esta_semana' => Vuelo::whereBetween('fecha', [
                    Carbon::now()->startOfWeek(), 
                    Carbon::now()->endOfWeek()
                ])->count(),
            ],
        ];

        return response()->json($data);
    }

    /**
     * Vuelos por tutor con filtros y paginación
     */
    public function vuelosPorTutor(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 10);
        $orderBy = $request->get('order_by', 'total_vuelos');
        $orderDir = $request->get('order_dir', 'desc');

        $query = Vuelo::select(
                'tutor_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(SUM(CAST(horas_voladas AS DECIMAL(10,2))), 0) as total_horas'),
                DB::raw('COALESCE(avg(horas_voladas), 0) as promedio_horas')
            )
            ->with('tutor:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->groupBy('tutor_id');

        // Búsqueda por nombre
        if ($search) {
            $query->whereHas('tutor', function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellido', 'like', "%{$search}%");
            });
        }

        // Ordenamiento
        $query->orderBy($orderBy, $orderDir);

        // Si se solicita paginación
        if ($request->get('paginate', true)) {
            return response()->json($query->paginate($perPage));
        }

        // Sin paginación para exportar
        return response()->json($query->get());
    }

    /**
     * Vuelos por alumno con filtros y paginación
     */
    public function vuelosPorAlumno(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 10);
        $orderBy = $request->get('order_by', 'total_horas');
        $orderDir = $request->get('order_dir', 'desc');

        $query = Vuelo::select(
                'alumno_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(sum(horas_voladas), 0) as total_horas'),
                DB::raw('COALESCE(avg(horas_voladas), 0) as promedio_horas')
            )
            ->with('alumno:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('alumno_id');

        if ($search) {
            $query->whereHas('alumno', function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellido', 'like', "%{$search}%");
            });
        }

        $query->orderBy($orderBy, $orderDir);

        if ($request->get('paginate', true)) {
            return response()->json($query->paginate($perPage));
        }

        return response()->json($query->get());
    }

    /**
     * Uso de avionetas con filtros
     */
    public function usoAvionetas(Request $request)
    {
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());
        $search = $request->get('search', '');
        $perPage = $request->get('per_page', 10);
        $orderBy = $request->get('order_by', 'total_horas');
        $orderDir = $request->get('order_dir', 'desc');

        $query = Vuelo::select(
                'avioneta_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(sum(horas_voladas), 0) as total_horas'),
                DB::raw('COALESCE(avg(horas_voladas), 0) as promedio_horas')
            )
            ->with('avioneta:id_avioneta,codigo,modelo')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('avioneta_id');

        if ($search) {
            $query->whereHas('avioneta', function($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('modelo', 'like', "%{$search}%");
            });
        }

        $query->orderBy($orderBy, $orderDir);

        if ($request->get('paginate', true)) {
            return response()->json($query->paginate($perPage));
        }

        return response()->json($query->get());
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
        $fechaInicio = $request->get('fecha_inicio');
        $fechaFin = $request->get('fecha_fin');

        $query = Usuario::select('usuario.id_usuario', 'usuario.nombre', 'usuario.apellido')
            ->join('vuelo', 'usuario.id_usuario', '=', 'vuelo.alumno_id')
            ->where('usuario.rol', 'Alumno')
            ->where('vuelo.estado', 'Completado');

        if ($fechaInicio && $fechaFin) {
            $query->whereBetween('vuelo.fecha', [$fechaInicio, $fechaFin]);
        }

        $topAlumnos = $query
            ->selectRaw('COALESCE(sum(vuelo.horas_voladas), 0) as total_horas')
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
    public function tendenciaVuelos(Request $request)
    {
        $dias = $request->get('dias', 30);
        
        $tendencia = Vuelo::select(
                DB::raw('DATE(fecha) as fecha'),
                DB::raw('count(*) as total')
            )
            ->where('fecha', '>=', Carbon::now()->subDays($dias))
            ->groupBy('fecha')
            ->orderBy('fecha', 'asc')
            ->get();

        return response()->json($tendencia);
    }

    /**
     * Exportar reporte a PDF
     */
    public function exportarPDF(Request $request)
    {
        $tipo = $request->get('tipo', 'general');
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $data = [
            'fecha_generacion' => Carbon::now()->format('d/m/Y H:i'),
            'periodo' => Carbon::parse($fechaInicio)->format('d/m/Y') . ' - ' . Carbon::parse($fechaFin)->format('d/m/Y'),
        ];

        switch ($tipo) {
            case 'tutores':
                $data['titulo'] = 'Reporte de Vuelos por Tutor';
                $data['datos'] = $this->getDatosTutores($fechaInicio, $fechaFin);
                break;
            case 'alumnos':
                $data['titulo'] = 'Reporte de Vuelos por Alumno';
                $data['datos'] = $this->getDatosAlumnos($fechaInicio, $fechaFin);
                break;
            case 'avionetas':
                $data['titulo'] = 'Reporte de Uso de Avionetas';
                $data['datos'] = $this->getDatosAvionetas($fechaInicio, $fechaFin);
                break;
            default:
                $data['titulo'] = 'Reporte General';
                $data['dashboard'] = $this->dashboard()->getData();
                break;
        }

        $pdf = Pdf::loadView('reportes.pdf', $data);
        return $pdf->download('reporte_' . $tipo . '_' . time() . '.pdf');
    }

    /**
     * Exportar a Excel (CSV)
     */
    public function exportarExcel(Request $request)
    {
        $tipo = $request->get('tipo', 'general');
        $fechaInicio = $request->get('fecha_inicio', Carbon::now()->subMonths(3));
        $fechaFin = $request->get('fecha_fin', Carbon::now());

        $datos = [];
        $filename = 'reporte_' . $tipo . '_' . time() . '.csv';

        switch ($tipo) {
            case 'tutores':
                $datos = $this->getDatosTutores($fechaInicio, $fechaFin);
                break;
            case 'alumnos':
                $datos = $this->getDatosAlumnos($fechaInicio, $fechaFin);
                break;
            case 'avionetas':
                $datos = $this->getDatosAvionetas($fechaInicio, $fechaFin);
                break;
        }

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];

        $callback = function() use ($datos, $tipo) {
            $file = fopen('php://output', 'w');
            
            // Headers según tipo
            if ($tipo === 'tutores') {
                fputcsv($file, ['Tutor', 'Total Vuelos', 'Horas Totales', 'Promedio hrs/Vuelo']);
                foreach ($datos as $item) {
                    fputcsv($file, [
                        $item['tutor']['nombre'] . ' ' . $item['tutor']['apellido'],
                        $item['total_vuelos'],
                        $item['total_horas'],
                        $item['promedio_horas']
                    ]);
                }
            } elseif ($tipo === 'alumnos') {
                fputcsv($file, ['Alumno', 'Total Vuelos', 'Horas Totales', 'Promedio hrs/Vuelo']);
                foreach ($datos as $item) {
                    fputcsv($file, [
                        $item['alumno']['nombre'] . ' ' . $item['alumno']['apellido'],
                        $item['total_vuelos'],
                        $item['total_horas'],
                        $item['promedio_horas']
                    ]);
                }
            } elseif ($tipo === 'avionetas') {
                fputcsv($file, ['Código', 'Modelo', 'Total Vuelos', 'Horas Totales']);
                foreach ($datos as $item) {
                    fputcsv($file, [
                        $item['avioneta']['codigo'],
                        $item['avioneta']['modelo'],
                        $item['total_vuelos'],
                        $item['total_horas']
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // Métodos auxiliares privados
    private function getDatosTutores($fechaInicio, $fechaFin)
    {
        return Vuelo::select(
                'tutor_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(sum(horas_voladas), 0) as total_horas'),
                DB::raw('COALESCE(avg(horas_voladas), 0) as promedio_horas')
            )
            ->with('tutor:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->groupBy('tutor_id')
            ->orderBy('total_vuelos', 'desc')
            ->get()
            ->toArray();
    }

    private function getDatosAlumnos($fechaInicio, $fechaFin)
    {
        return Vuelo::select(
                'alumno_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(sum(horas_voladas), 0) as total_horas'),
                DB::raw('COALESCE(avg(horas_voladas), 0) as promedio_horas')
            )
            ->with('alumno:id_usuario,nombre,apellido')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('alumno_id')
            ->orderBy('total_horas', 'desc')
            ->get()
            ->toArray();
    }

    private function getDatosAvionetas($fechaInicio, $fechaFin)
    {
        return Vuelo::select(
                'avioneta_id', 
                DB::raw('count(*) as total_vuelos'), 
                DB::raw('COALESCE(sum(horas_voladas), 0) as total_horas')
            )
            ->with('avioneta:id_avioneta,codigo,modelo')
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->where('estado', 'Completado')
            ->groupBy('avioneta_id')
            ->orderBy('total_horas', 'desc')
            ->get()
            ->toArray();
    }
}