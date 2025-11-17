<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Avioneta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AvionetaController extends Controller
{
    /**
     * Listar todas las avionetas con filtros
     */
    public function index(Request $request)
    {
        $query = Avioneta::query();

        // Filtrar por estado
        if ($request->has('estado') && $request->estado != '') {
            $query->where('estado', $request->estado);
        }

        // Búsqueda por código o modelo
        if ($request->has('search') && $request->search != '') {
            $search = strtolower($request->search);
            $query->where(function($q) use ($search) {
                $q->whereRaw('LOWER(codigo) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(modelo) LIKE ?', ["%{$search}%"]);
            });
        }

        $avionetas = $query->orderBy('created_at', 'desc')->get();

        return response()->json($avionetas);
    }

    /**
     * Crear una nueva avioneta
     */
    public function store(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|max:50|unique:avioneta,codigo',
            'modelo' => 'required|string|max:100',
            'horas_vuelo' => 'nullable|numeric|min:0',
            'estado' => ['required', Rule::in(['Activo', 'Mantenimiento'])],
            'observaciones' => 'nullable|string',
        ]);

        $avioneta = Avioneta::create($request->all());

        return response()->json([
            'message' => 'Avioneta registrada exitosamente',
            'avioneta' => $avioneta
        ], 201);
    }

    /**
     * Obtener una avioneta específica
     */
    public function show($id)
    {
        $avioneta = Avioneta::findOrFail($id);
        return response()->json($avioneta);
    }

    /**
     * Actualizar una avioneta
     */
    public function update(Request $request, $id)
    {
        $avioneta = Avioneta::findOrFail($id);

        $request->validate([
            'codigo' => ['required', 'string', 'max:50', Rule::unique('avioneta', 'codigo')->ignore($id, 'id_avioneta')],
            'modelo' => 'required|string|max:100',
            'horas_vuelo' => 'nullable|numeric|min:0',
            'estado' => ['required', Rule::in(['Activo', 'Mantenimiento'])],
            'observaciones' => 'nullable|string',
        ]);

        $avioneta->update($request->all());

        return response()->json([
            'message' => 'Avioneta actualizada exitosamente',
            'avioneta' => $avioneta
        ]);
    }

    /**
     * Eliminar una avioneta
     */
    public function destroy($id)
    {
        $avioneta = Avioneta::findOrFail($id);
        
        // Aquí podrías verificar si tiene vuelos programados
        // if ($avioneta->vuelos()->exists()) {
        //     return response()->json([
        //         'message' => 'No se puede eliminar una avioneta con vuelos registrados'
        //     ], 403);
        // }

        $avioneta->delete();

        return response()->json([
            'message' => 'Avioneta eliminada exitosamente'
        ]);
    }

    /**
     * Cambiar estado de la avioneta
     */
    public function cambiarEstado(Request $request, $id)
    {
        $request->validate([
            'estado' => ['required', Rule::in(['Activo', 'Mantenimiento'])],
        ]);

        $avioneta = Avioneta::findOrFail($id);
        $avioneta->update(['estado' => $request->estado]);

        return response()->json([
            'message' => 'Estado actualizado exitosamente',
            'avioneta' => $avioneta
        ]);
    }

    /**
     * Obtener estadísticas de avionetas
     */
    public function estadisticas()
    {
        $stats = [
            'total' => Avioneta::count(),
            'activas' => Avioneta::where('estado', 'Activo')->count(),
            'mantenimiento' => Avioneta::where('estado', 'Mantenimiento')->count(),
            'horas_totales' => Avioneta::sum('horas_vuelo'),
            'promedio_horas' => Avioneta::avg('horas_vuelo'),
        ];

        return response()->json($stats);
    }
}