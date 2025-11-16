<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Usuario;

class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        // Crear usuario administrador por defecto
        Usuario::create([
            'nombre' => 'Admin',
            'apellido' => 'Sistema',
            'correo' => 'admin@aviacion.com',
            'password' => Hash::make('admin123'),
            'telefono' => '7777-7777',
            'rol' => 'Administrador',
            'activo' => true,
        ]);

        // Crear tutores de prueba
        $tutor1 = Usuario::create([
            'nombre' => 'Carlos',
            'apellido' => 'Pérez',
            'correo' => 'tutor@aviacion.com',
            'password' => Hash::make('tutor123'),
            'telefono' => '7777-8888',
            'rol' => 'Tutor',
            'activo' => true,
        ]);

        $tutor2 = Usuario::create([
            'nombre' => 'Ana',
            'apellido' => 'Martínez',
            'correo' => 'ana.tutor@aviacion.com',
            'password' => Hash::make('tutor123'),
            'telefono' => '7777-8889',
            'rol' => 'Tutor',
            'activo' => true,
        ]);

        // Crear alumnos de prueba
        Usuario::create([
            'nombre' => 'María',
            'apellido' => 'González',
            'correo' => 'alumno@aviacion.com',
            'password' => Hash::make('alumno123'),
            'telefono' => '7777-9999',
            'rol' => 'Alumno',
            'tutor_asignado_id' => $tutor1->id_usuario,
            'activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Luis',
            'apellido' => 'Ramírez',
            'correo' => 'luis.alumno@aviacion.com',
            'password' => Hash::make('alumno123'),
            'telefono' => '7777-9998',
            'rol' => 'Alumno',
            'tutor_asignado_id' => $tutor1->id_usuario,
            'activo' => true,
        ]);

        Usuario::create([
            'nombre' => 'Sofia',
            'apellido' => 'López',
            'correo' => 'sofia.alumno@aviacion.com',
            'password' => Hash::make('alumno123'),
            'telefono' => '7777-9997',
            'rol' => 'Alumno',
            'tutor_asignado_id' => $tutor2->id_usuario,
            'activo' => true,
        ]);
    }
}