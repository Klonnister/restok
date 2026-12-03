<?php

namespace Database\Seeders;

use App\Models\Schedule;
use Illuminate\Database\Seeder;

class ScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $schedules = [
            ['day_of_week' => 0, 'opens_at' => null,    'closes_at' => null,    'is_closed' => true],  // Sunday
            ['day_of_week' => 1, 'opens_at' => '08:00', 'closes_at' => '21:00', 'is_closed' => false], // Monday
            ['day_of_week' => 2, 'opens_at' => '08:00', 'closes_at' => '21:00', 'is_closed' => false], // Tuesday
            ['day_of_week' => 3, 'opens_at' => '08:00', 'closes_at' => '21:00', 'is_closed' => false], // Wednesday
            ['day_of_week' => 4, 'opens_at' => '08:00', 'closes_at' => '21:00', 'is_closed' => false], // Thursday
            ['day_of_week' => 5, 'opens_at' => '08:00', 'closes_at' => '21:00', 'is_closed' => false], // Friday
            ['day_of_week' => 6, 'opens_at' => '08:00', 'closes_at' => '15:00', 'is_closed' => false], // Saturday
        ];

        foreach ($schedules as $schedule) {
            Schedule::create($schedule);
        }
    }
}
