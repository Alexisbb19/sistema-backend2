<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vuelo;
use App\Models\Usuario;
use App\Models\Avioneta;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class VueloController extends Controller
{
    /**
     * Listar todos los vuelos con filtros y paginación
     */
    public function index(Request $request)
    {
        $query = Vuelo::with(['alumno', 'tutor', 'avioneta']);

        // Filtrar por estado
        if ($request->has('estado') && $request->estado != '') {
            $query->where('estado', $request->estado);
        }

        // Filtrar por fecha
        if ($request->has('fecha') && $request->fecha != '') {
            $query->porFecha($request->fecha);
        }

        // Filtrar por rango de fechas
        if ($request->has('fecha_inicio') && $request->has('fecha_fin')) {
            $query->porRangoFechas($request->fecha_inicio, $request->fecha_fin);
        }

        // Filtrar por alumno
        if ($request->has('alumno_id') && $request->alumno_id != '') {
            $query->where('alumno_id', $request->alumno_id);
        }

        // Filtrar por tutor
        if ($request->has('tutor_id') && $request->tutor_id != '') {
            $query->where('tutor_id', $request->tutor_id);
        }

        // Filtrar por avioneta
        if ($request->has('avioneta_id') && $request->avioneta_id != '') {
            $query->where('avioneta_id', $request->avioneta_id);
        }

        // Búsqueda general (por nombre de alumno, tutor o código de avioneta)
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('alumno', function($q2) use ($search) {
                    $q2->where('nombre', 'like', "%{$search}%")
                       ->orWhere('apellido', 'like', "%{$search}%");
                })
                ->orWhereHas('tutor', function($q2) use ($search) {
                    $q2->where('nombre', 'like', "%{$search}%")
                       ->orWhere('apellido', 'like', "%{$search}%");
                })
                ->orWhereHas('avioneta', function($q2) use ($search) {
                    $q2->where('codigo', 'like', "%{$search}%")
                       ->orWhere('modelo', 'like', "%{$search}%");
                });
            });
        }

        // Ordenar de más antiguo a más reciente
        $query->orderBy('fecha', 'asc')
              ->orderBy('hora_inicio', 'asc');

        // Paginación
        $perPage = $request->get('per_page', 10);
        $vuelos = $query->paginate($perPage);

        return response()->json($vuelos);
    }

    /**
     * Buscar usuarios (alumnos o tutores) para autocompletado
     */
    public function buscarUsuarios(Request $request)
    {
        $query = Usuario::where('activo', true);

        // Filtrar por rol si se especifica
        if ($request->has('rol') && $request->rol != '') {
            $query->where('rol', $request->rol);
        }

        // Búsqueda por nombre o apellido
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellido', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%");
            });
        }

        $usuarios = $query->select('id_usuario', 'nombre', 'apellido', 'correo', 'rol')
                         ->limit(10)
                         ->get();

        return response()->json($usuarios);
    }

    /**
     * Buscar avionetas para autocompletado
     */
    public function buscarAvionetas(Request $request)
    {
        $query = Avioneta::query();

        // Solo avionetas activas por defecto
        if (!$request->has('incluir_todas') || !$request->incluir_todas) {
            $query->where('estado', 'Activo');
        }

        // Búsqueda por código o modelo
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('codigo', 'like', "%{$search}%")
                  ->orWhere('modelo', 'like', "%{$search}%");
            });
        }

        $avionetas = $query->select('id_avioneta', 'codigo', 'modelo', 'estado')
                          ->limit(10)
                          ->get();

        return response()->json($avionetas);
    }

    /**
     * Crear un nuevo vuelo
     */
    public function store(Request $request)
    {
        $request->validate([
            'alumno_id' => 'required|exists:usuario,id_usuario',
            'tutor_id' => 'required|exists:usuario,id_usuario',
            'avioneta_id' => 'required|exists:avioneta,id_avioneta',
            'fecha' => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'nullable|date_format:H:i|after:hora_inicio',
            'observaciones' => 'nullable|string',
        ]);

        // Validar que el alumno sea alumno
        $alumno = Usuario::find($request->alumno_id);
        if ($alumno->rol !== 'Alumno') {
            return response()->json([
                'message' => 'El usuario seleccionado no es un alumno'
            ], 422);
        }

        // Validar que el tutor sea tutor
        $tutor = Usuario::find($request->tutor_id);
        if ($tutor->rol !== 'Tutor') {
            return response()->json([
                'message' => 'El usuario seleccionado no es un tutor'
            ], 422);
        }

        // Validar que la avioneta esté activa
        $avioneta = Avioneta::find($request->avioneta_id);
        if ($avioneta->estado !== 'Activo') {
            return response()->json([
                'message' => 'La avioneta seleccionada no está disponible'
            ], 422);
        }

        // Verificar disponibilidad de horario
        $conflicto = $this->verificarConflictoHorario(
            $request->fecha,
            $request->hora_inicio,
            $request->hora_fin,
            $request->avioneta_id,
            $request->tutor_id
        );

        if ($conflicto) {
            return response()->json([
                'message' => $conflicto
            ], 422);
        }

        $vuelo = Vuelo::create($request->all());

        // Calcular horas si se proporciona hora_fin
        if ($request->hora_fin) {
            $vuelo->calcularHorasVoladas();
        }

        $vuelo->load(['alumno', 'tutor', 'avioneta']);

        // Crear notificación para el alumno
        Notificacion::crearNotificacionVueloAsignado($vuelo);

        return response()->json([
            'message' => 'Vuelo programado exitosamente',
            'vuelo' => $vuelo
        ], 201);
    }

    /**
     * Obtener un vuelo específico
     */
    public function show($id)
    {
        $vuelo = Vuelo::with(['alumno', 'tutor', 'avioneta'])->findOrFail($id);
        return response()->json($vuelo);
    }

    /**
     * Actualizar un vuelo
     */
    public function update(Request $request, $id)
    {
        $vuelo = Vuelo::findOrFail($id);

        $request->validate([
            'alumno_id' => 'required|exists:usuario,id_usuario',
            'tutor_id' => 'required|exists:usuario,id_usuario',
            'avioneta_id' => 'required|exists:avioneta,id_avioneta',
            'fecha' => 'required|date',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin' => 'nullable|date_format:H:i|after:hora_inicio',
            'estado' => ['required', Rule::in(['Programado', 'En Curso', 'Completado', 'Cancelado'])],
            'observaciones' => 'nullable|string',
        ]);

        // Verificar disponibilidad si cambia fecha, hora o recursos
        if ($request->fecha != $vuelo->fecha || 
            $request->hora_inicio != $vuelo->hora_inicio ||
            $request->avioneta_id != $vuelo->avioneta_id ||
            $request->tutor_id != $vuelo->tutor_id) {
            
            $conflicto = $this->verificarConflictoHorario(
                $request->fecha,
                $request->hora_inicio,
                $request->hora_fin,
                $request->avioneta_id,
                $request->tutor_id,
                $id
            );

            if ($conflicto) {
                return response()->json([
                    'message' => $conflicto
                ], 422);
            }
        }

        $vuelo->update($request->all());

        // Recalcular horas si se actualiza hora_fin
        if ($request->hora_fin) {
            $vuelo->calcularHorasVoladas();
        }

        $vuelo->load(['alumno', 'tutor', 'avioneta']);

        // Crear notificación si hubo cambios significativos
        if ($request->fecha != $vuelo->getOriginal('fecha') || 
            $request->hora_inicio != $vuelo->getOriginal('hora_inicio')) {
            Notificacion::crearNotificacionVueloModificado($vuelo);
        }

        return response()->json([
            'message' => 'Vuelo actualizado exitosamente',
            'vuelo' => $vuelo
        ]);
    }

    /**
     * Eliminar un vuelo
     */
    public function destroy($id)
    {
        $vuelo = Vuelo::findOrFail($id);
        
        if ($vuelo->estado === 'Completado') {
            return response()->json([
                'message' => 'No se puede eliminar un vuelo completado'
            ], 403);
        }

        $vuelo->delete();

        return response()->json([
            'message' => 'Vuelo eliminado exitosamente'
        ]);
    }

    /**
     * Cambiar estado del vuelo
     */
    public function cambiarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => ['required', Rule::in(['Programado', 'En Curso', 'Completado', 'Cancelado'])],
        ]);

        $vuelo = Vuelo::findOrFail($id);
        $estadoAnterior = $vuelo->estado;
        $vuelo->update(['estado' => $request->estado]);

        // Si se completa, calcular horas si no están calculadas
        if ($request->estado === 'Completado' && !$vuelo->horas_voladas) {
            $vuelo->calcularHorasVoladas();
        }

        // Si se cancela, enviar notificación
        if ($request->estado === 'Cancelado' && $estadoAnterior !== 'Cancelado') {
            Notificacion::crearNotificacionVueloCancelado($vuelo);
        }

        $vuelo->load(['alumno', 'tutor', 'avioneta']);

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'vuelo' => $vuelo
        ]);
    }

    /**
     * Obtener estadísticas de vuelos
     */
    public function estadisticas()
    {
        $stats = [
            'total' => Vuelo::count(),
            'programados' => Vuelo::where('estado', 'Programado')->count(),
            'en_curso' => Vuelo::where('estado', 'En Curso')->count(),
            'completados' => Vuelo::where('estado', 'Completado')->count(),
            'cancelados' => Vuelo::where('estado', 'Cancelado')->count(),
            'horas_totales' => Vuelo::where('estado', 'Completado')->sum('horas_voladas'),
        ];

        return response()->json($stats);
    }

    /**
     * Obtener vuelos del tutor autenticado con paginación
     */
    public function misVuelos(Request $request)
    {
        $tutorId = auth()->user()->id_usuario;
        
        $query = Vuelo::with(['alumno', 'tutor', 'avioneta'])
                    ->where('tutor_id', $tutorId);

        // Filtrar por estado
        if ($request->has('estado') && $request->estado != '') {
            $query->where('estado', $request->estado);
        }

        // Filtrar por fecha
        if ($request->has('fecha') && $request->fecha != '') {
            $query->porFecha($request->fecha);
        }

        // Filtrar por rango de fechas
        if ($request->has('fecha_inicio') && $request->has('fecha_fin')) {
            $query->porRangoFechas($request->fecha_inicio, $request->fecha_fin);
        }

        // Ordenar cronológicamente (más antiguos primero)
        $query->orderBy('fecha', 'asc')
            ->orderBy('hora_inicio', 'asc');

        // Paginación (si se solicita)
        if ($request->get('paginate', false)) {
            $perPage = $request->get('per_page', 10);
            return response()->json($query->paginate($perPage));
        }

        // Sin paginación (comportamiento anterior)
        $vuelos = $query->get();
        return response()->json($vuelos);
    }

    /**
     * Actualizar estado del vuelo (solo tutores)
     */
    public function actualizarEstadoTutor(Request $request, $id)
    {
        $vuelo = Vuelo::findOrFail($id);
        $tutorId = auth()->user()->id_usuario;

        // Verificar que el vuelo pertenece al tutor autenticado
        if ($vuelo->tutor_id !== $tutorId) {
            return response()->json([
                'message' => 'No tienes permiso para modificar este vuelo'
            ], 403);
        }

        $request->validate([
            'estado' => ['required', Rule::in(['En Curso', 'Completado', 'Cancelado'])],
            'hora_fin' => 'nullable|date_format:H:i',
            'observaciones' => 'nullable|string',
        ]);

        $data = [
            'estado' => $request->estado,
            'observaciones' => $request->observaciones,
        ];

        // Si se proporciona hora_fin, actualizarla
        if ($request->hora_fin) {
            $data['hora_fin'] = $request->hora_fin;
        }

        $vuelo->update($data);

        // Si se completa o cancela, calcular horas y enviar notificación
        if ($request->estado === 'Completado' && $vuelo->hora_fin) {
            $vuelo->calcularHorasVoladas();
        }

        if ($request->estado === 'Cancelado') {
            Notificacion::crearNotificacionVueloCancelado($vuelo);
        }

        $vuelo->load(['alumno', 'tutor', 'avioneta']);

        return response()->json([
            'message' => 'Estado del vuelo actualizado exitosamente',
            'vuelo' => $vuelo
        ]);
    }

    /**
     * Verificar conflictos de horario
     */
    private function verificarConflictoHorario($fecha, $horaInicio, $horaFin, $avionetaId, $tutorId, $vueloIdExcluir = null)
    {
        $query = Vuelo::where('fecha', $fecha)
                      ->where('estado', '!=', 'Cancelado');

        if ($vueloIdExcluir) {
            $query->where('id_vuelo', '!=', $vueloIdExcluir);
        }

        // Verificar conflicto de avioneta
        $conflictoAvioneta = $query->where('avioneta_id', $avionetaId)
            ->where(function($q) use ($horaInicio, $horaFin) {
                $q->where(function($q2) use ($horaInicio) {
                    $q2->where('hora_inicio', '<=', $horaInicio)
                       ->where('hora_fin', '>', $horaInicio);
                })
                ->orWhere(function($q2) use ($horaFin) {
                    if ($horaFin) {
                        $q2->where('hora_inicio', '<', $horaFin)
                           ->where('hora_fin', '>=', $horaFin);
                    }
                });
            })
            ->exists();

        if ($conflictoAvioneta) {
            return 'La avioneta ya está programada para ese horario';
        }

        // Verificar conflicto de tutor
        $conflictoTutor = $query->where('tutor_id', $tutorId)
            ->where(function($q) use ($horaInicio, $horaFin) {
                $q->where(function($q2) use ($horaInicio) {
                    $q2->where('hora_inicio', '<=', $horaInicio)
                       ->where('hora_fin', '>', $horaInicio);
                })
                ->orWhere(function($q2) use ($horaFin) {
                    if ($horaFin) {
                        $q2->where('hora_inicio', '<', $horaFin)
                           ->where('hora_fin', '>=', $horaFin);
                    }
                });
            })
            ->exists();

        if ($conflictoTutor) {
            return 'El tutor ya tiene un vuelo programado para ese horario';
        }

        return null;
    }
}