<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Notificacion;
use App\Models\Usuario;
use App\Models\Vuelo;

class NotificacionSeeder extends Seeder
{
    public function run(): void
    {
        $alumnos = Usuario::where('rol', 'Alumno')->get();
        $vuelos = Vuelo::with(['alumno', 'tutor'])->get();

        if ($alumnos->isEmpty() || $vuelos->isEmpty()) {
            $this->command->warn('No hay datos suficientes para crear notificaciones.');
            return;
        }

        // Crear notificaciones de ejemplo para cada vuelo
        foreach ($vuelos->take(5) as $vuelo) {
            Notificacion::create([
                'usuario_id' => $vuelo->alumno_id,
                'vuelo_id' => $vuelo->id_vuelo,
                'tipo' => 'Vuelo Asignado',
                'titulo' => 'Nuevo Vuelo Asignado',
                'mensaje' => "Se te ha asignado un vuelo para el {$vuelo->fecha} a las {$vuelo->hora_inicio} con el tutor {$vuelo->tutor->nombre_completo}.",
                'leida' => false,
            ]);
        }

        // Crear algunas notificaciones leídas
        foreach ($alumnos as $alumno) {
            Notificacion::create([
                'usuario_id' => $alumno->id_usuario,
                'vuelo_id' => null,
                'tipo' => 'Alerta',
                'titulo' => 'Bienvenido al Sistema',
                'mensaje' => 'Bienvenido al sistema de gestión de vuelos. Aquí podrás ver tus vuelos programados y recibir notificaciones importantes.',
                'leida' => true,
                'fecha_leida' => now()->subDays(1),
            ]);
        }
    }
}