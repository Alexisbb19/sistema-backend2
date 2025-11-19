<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    /**
     * Listar todos los usuarios con filtros opcionales
     */
    public function index(Request $request)
    {
        $query = Usuario::with('tutorAsignado:id_usuario,nombre,apellido');

        // Filtrar por rol
        if ($request->has('rol') && $request->rol != '') {
            $query->where('rol', $request->rol);
        }

        // Filtrar por estado activo
        if ($request->has('activo')) {
            $query->where('activo', $request->activo);
        }

        // Búsqueda por nombre, apellido o correo
        if ($request->has('search') && $request->search != '') {
            $search = strtolower($request->search);
            $query->where(function($q) use ($search) {
                $q->whereRaw('LOWER(nombre) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(apellido) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(correo) LIKE ?', ["%{$search}%"]);
            });
        }

        $usuarios = $query->orderBy('created_at', 'desc')->get();

        return response()->json($usuarios);
    }

    /**
     * Obtener lista de tutores para asignación
     */
    public function getTutores()
    {
        $tutores = Usuario::tutores()
            ->activos()
            ->select('id_usuario', 'nombre', 'apellido', 'correo')
            ->get();

        return response()->json($tutores);
    }

    public function getAlumnos()
    {
        $alumnos = Usuario::alumnos()
            ->activos()
            ->select('id_usuario', 'nombre', 'apellido', 'correo')
            ->get();

        return response()->json($alumnos);
    }

    /**
     * Crear un nuevo usuario
     */
    public function store(Request $request)
{
    $request->validate([
        'nombre' => 'required|string|max:100|regex:/^[a-zA-ZÁÉÍÓÚáéíóúñÑ\s]+$/',
        'apellido' => 'required|string|max:100|regex:/^[a-zA-ZÁÉÍÓÚáéíóúñÑ\s]+$/',
        'correo' => 'required|email|unique:usuario,correo|max:150',

        // En crear → password obligatorio
        'password' => [
            'required',
            'string',
            'min:6',
            'regex:/^(?=.*[a-zA-Z])(?=.*[0-9]).+$/'
        ],

        'telefono' => [
            'nullable',
            'regex:/^[0-9]{4}-[0-9]{4}$/'
        ],

        'rol' => ['required', Rule::in(['Administrador', 'Tutor', 'Alumno'])],
        'tutor_asignado_id' => 'nullable|exists:usuario,id_usuario',
        'notas' => 'nullable|string',
    ]);

    if ($request->rol !== 'Alumno' && $request->tutor_asignado_id) {
        return response()->json([
            'message' => 'Solo los alumnos pueden tener tutor asignado'
        ], 422);
    }

    $usuario = Usuario::create([
        'nombre' => $request->nombre,
        'apellido' => $request->apellido,
        'correo' => $request->correo,
        'password' => Hash::make($request->password),
        'telefono' => $request->telefono,
        'rol' => $request->rol,
        'tutor_asignado_id' => $request->tutor_asignado_id,
        'notas' => $request->notas,
        'activo' => true,
    ]);

    $usuario->load('tutorAsignado');

    return response()->json([
        'message' => 'Usuario creado exitosamente',
        'usuario' => $usuario
    ], 201);
}


    /**
     * Obtener un usuario específico
     */
    public function show($id)
    {
        $usuario = Usuario::with('tutorAsignado')->findOrFail($id);
        return response()->json($usuario);
    }

    /**
     * Actualizar un usuario
     */
    public function update(Request $request, $id)
    {
        $usuario = Usuario::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:100|regex:/^[a-zA-ZÁÉÍÓÚáéíóúñÑ\s]+$/',
            'apellido' => 'required|string|max:100|regex:/^[a-zA-ZÁÉÍÓÚáéíóúñÑ\s]+$/',
            'correo' => 'required|email|max:150|unique:usuario,correo,' . $usuario->id_usuario . ',id_usuario',

            // En actualizar → password opcional
            'password' => [
                'nullable',
                'string',
                'min:6',
                'regex:/^(?=.*[a-zA-Z])(?=.*[0-9]).+$/'
            ],

            'telefono' => [
                'nullable',
                'regex:/^[0-9]{4}-[0-9]{4}$/'
            ],

            'rol' => ['required', Rule::in(['Administrador', 'Tutor', 'Alumno'])],
            'tutor_asignado_id' => 'nullable|exists:usuario,id_usuario',
            'notas' => 'nullable|string',
        ]);

        if ($request->rol !== 'Alumno' && $request->tutor_asignado_id) {
            return response()->json([
                'message' => 'Solo los alumnos pueden tener tutor asignado'
            ], 422);
        }

        $data = $request->except('password');

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $usuario->update($data);
        $usuario->load('tutorAsignado');

        return response()->json([
            'message' => 'Usuario actualizado exitosamente',
            'usuario' => $usuario
        ]);
    }


    /**
     * Eliminar un usuario (soft delete, solo desactivar)
     */
    public function destroy($id)
    {
        $usuario = Usuario::findOrFail($id);
        
        // Verificar que no sea el usuario actual
        if ($usuario->id_usuario === auth()->user()->id_usuario) {
            return response()->json([
                'message' => 'No puedes eliminarte a ti mismo'
            ], 403);
        }

        $usuario->update(['activo' => false]);

        return response()->json([
            'message' => 'Usuario desactivado exitosamente'
        ]);
    }

    /**
     * Activar un usuario
     */
    public function activate($id)
    {
        $usuario = Usuario::findOrFail($id);
        $usuario->update(['activo' => true]);

        return response()->json([
            'message' => 'Usuario activado exitosamente',
            'usuario' => $usuario
        ]);
    }

    /**
     * Obtener estadísticas de usuarios
     */
    public function estadisticas()
    {
        $stats = [
            'total' => Usuario::count(),
            'administradores' => Usuario::where('rol', 'Administrador')->count(),
            'tutores' => Usuario::where('rol', 'Tutor')->count(),
            'alumnos' => Usuario::where('rol', 'Alumno')->count(),
            'activos' => Usuario::where('activo', true)->count(),
            'inactivos' => Usuario::where('activo', false)->count(),
        ];

        return response()->json($stats);
    }
}