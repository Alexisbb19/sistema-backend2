<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Vuelo;
use App\Models\Usuario;
use App\Models\Avioneta;
use Carbon\Carbon;

class VueloSeeder extends Seeder
{
    public function run(): void
    {
        // Obtener IDs de tutores, alumnos y avionetas
        $tutores = Usuario::where('rol', 'Tutor')->pluck('id_usuario')->toArray();
        $alumnos = Usuario::where('rol', 'Alumno')->pluck('id_usuario')->toArray();
        $avionetas = Avioneta::where('estado', 'Activo')->pluck('id_avioneta')->toArray();

        if (empty($tutores) || empty($alumnos) || empty($avionetas)) {
            $this->command->warn('No hay suficientes datos para crear vuelos de prueba.');
            return;
        }

        // Vuelos programados para hoy
        Vuelo::create([
            'alumno_id' => $alumnos[0],
            'tutor_id' => $tutores[0],
            'avioneta_id' => $avionetas[0],
            'fecha' => Carbon::today(),
            'hora_inicio' => '08:00:00',
            'hora_fin' => '10:00:00',
            'estado' => 'Programado',
            'observaciones' => 'Vuelo de práctica - Maniobras básicas',
        ]);

        Vuelo::create([
            'alumno_id' => $alumnos[1] ?? $alumnos[0],
            'tutor_id' => $tutores[0],
            'avioneta_id' => $avionetas[1] ?? $avionetas[0],
            'fecha' => Carbon::today(),
            'hora_inicio' => '14:00:00',
            'hora_fin' => '16:00:00',
            'estado' => 'Programado',
            'observaciones' => 'Práctica de aterrizajes',
        ]);

        // Vuelos para mañana
        Vuelo::create([
            'alumno_id' => $alumnos[0],
            'tutor_id' => $tutores[1] ?? $tutores[0],
            'avioneta_id' => $avionetas[0],
            'fecha' => Carbon::tomorrow(),
            'hora_inicio' => '09:00:00',
            'hora_fin' => '11:00:00',
            'estado' => 'Programado',
            'observaciones' => 'Navegación básica',
        ]);

        // Vuelo completado (ayer)
        $vueloCompletado = Vuelo::create([
            'alumno_id' => $alumnos[0],
            'tutor_id' => $tutores[0],
            'avioneta_id' => $avionetas[0],
            'fecha' => Carbon::yesterday(),
            'hora_inicio' => '10:00:00',
            'hora_fin' => '12:00:00',
            'estado' => 'Completado',
            'observaciones' => 'Vuelo completado exitosamente',
        ]);
        $vueloCompletado->calcularHorasVoladas();

        // Vuelo cancelado
        Vuelo::create([
            'alumno_id' => $alumnos[1] ?? $alumnos[0],
            'tutor_id' => $tutores[0],
            'avioneta_id' => $avionetas[1] ?? $avionetas[0],
            'fecha' => Carbon::yesterday(),
            'hora_inicio' => '15:00:00',
            'hora_fin' => '17:00:00',
            'estado' => 'Cancelado',
            'observaciones' => 'Cancelado por condiciones climáticas',
        ]);

        // Vuelos de la próxima semana
        for ($i = 2; $i <= 7; $i++) {
            Vuelo::create([
                'alumno_id' => $alumnos[array_rand($alumnos)],
                'tutor_id' => $tutores[array_rand($tutores)],
                'avioneta_id' => $avionetas[array_rand($avionetas)],
                'fecha' => Carbon::today()->addDays($i),
                'hora_inicio' => sprintf('%02d:00:00', rand(8, 16)),
                'hora_fin' => sprintf('%02d:00:00', rand(10, 18)),
                'estado' => 'Programado',
                'observaciones' => 'Vuelo de entrenamiento programado',
            ]);
        }
    }
}