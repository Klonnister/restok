<?php

namespace Database\Seeders;

use App\Models\ClosedPeriod;
use Illuminate\Database\Seeder;

class ClosedPeriodSeeder extends Seeder
{
    public function run(): void
    {
        $fixed = [
            ['date' => '2026-01-01', 'reason' => 'Año Nuevo'],
            ['date' => '2026-05-01', 'reason' => 'Día del Trabajo'],
            ['date' => '2026-06-30', 'reason' => 'Día del Ejército'],
            ['date' => '2026-09-15', 'reason' => 'Día de la Independencia'],
            ['date' => '2026-10-20', 'reason' => 'Día de la Revolución'],
            ['date' => '2026-11-01', 'reason' => 'Día de Todos los Santos'],
            ['date' => '2026-12-24', 'reason' => 'Nochebuena'],
            ['date' => '2026-12-25', 'reason' => 'Navidad'],
            ['date' => '2026-12-31', 'reason' => 'Fin de Año'],
        ];

        // Semana Santa 2026 (variable cada año — sin repeats_yearly)
        $semana_santa = [
            ['date' => '2026-04-02', 'reason' => 'Jueves Santo'],
            ['date' => '2026-04-03', 'reason' => 'Viernes Santo'],
            ['date' => '2026-04-04', 'reason' => 'Sábado Santo'],
        ];

        foreach ($fixed as $holiday) {
            ClosedPeriod::firstOrCreate(
                ['date' => $holiday['date']],
                [
                    'reason' => $holiday['reason'],
                    'repeats_yearly' => true,
                ]
            );
        }

        foreach ($semana_santa as $holiday) {
            ClosedPeriod::firstOrCreate(
                ['date' => $holiday['date']],
                [
                    'reason' => $holiday['reason'],
                    'repeats_yearly' => false,
                ]
            );
        }
    }
}
