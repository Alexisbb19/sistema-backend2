<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Avioneta;

class AvionetaSeeder extends Seeder
{
    public function run(): void
    {
        Avioneta::create([
            'codigo' => 'N-172SP',
            'modelo' => 'Cessna 172 Skyhawk',
            'horas_vuelo' => 1250.50,
            'estado' => 'Activo',
            'observaciones' => 'Avioneta principal para entrenamiento básico',
        ]);

        Avioneta::create([
            'codigo' => 'N-152A',
            'modelo' => 'Cessna 152',
            'horas_vuelo' => 2100.75,
            'estado' => 'Activo',
            'observaciones' => 'Ideal para estudiantes principiantes',
        ]);

        Avioneta::create([
            'codigo' => 'N-182RG',
            'modelo' => 'Cessna 182 Skylane',
            'horas_vuelo' => 850.25,
            'estado' => 'Mantenimiento',
            'observaciones' => 'En mantenimiento preventivo hasta fin de mes',
        ]);

        Avioneta::create([
            'codigo' => 'N-PA28',
            'modelo' => 'Piper PA-28 Cherokee',
            'horas_vuelo' => 1500.00,
            'estado' => 'Activo',
            'observaciones' => 'Excelente para vuelos de navegación',
        ]);

        Avioneta::create([
            'codigo' => 'N-DA40',
            'modelo' => 'Diamond DA40',
            'horas_vuelo' => 450.50,
            'estado' => 'Activo',
            'observaciones' => 'Avioneta moderna con tecnología avanzada',
        ]);
    }
}