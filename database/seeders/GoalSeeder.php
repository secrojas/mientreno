<?php

namespace Database\Seeders;

use App\Models\Goal;
use App\Models\User;
use Illuminate\Database\Seeder;

class GoalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'atleta@test.com')->first();

        if (! $user) {
            return;
        }

        // Objetivo 1: Correr 50km por semana
        Goal::create([
            'user_id' => $user->id,
            'type' => 'distance',
            'title' => 'Correr 50 km por semana',
            'description' => 'Aumentar volumen semanal progresivamente.',
            'target_value' => ['distance' => 50, 'period' => 'week'],
            'target_date' => now()->addMonths(2),
            'start_date' => now()->subWeek(),
            'status' => 'active',
            'progress' => ['current_value' => 42.5, 'percentage' => 85],
        ]);

        // Objetivo 2: Mejorar pace promedio a 5:00/km
        Goal::create([
            'user_id' => $user->id,
            'type' => 'pace',
            'title' => 'Pace promedio de 5:00/km',
            'description' => 'Mejorar pace en entrenamientos de fondo.',
            'target_value' => ['pace' => 300], // 5:00/km en segundos
            'target_date' => now()->addMonth(),
            'start_date' => now()->subDays(15),
            'status' => 'active',
            'progress' => ['current_value' => 315, 'percentage' => 65], // Actualmente en 5:15/km
        ]);

        // Objetivo 3: Entrenar 4 veces por semana
        Goal::create([
            'user_id' => $user->id,
            'type' => 'frequency',
            'title' => 'Entrenar 4 veces por semana',
            'description' => 'Mantener constancia y disciplina.',
            'target_value' => ['sessions' => 4, 'period' => 'week'],
            'target_date' => now()->addMonths(3),
            'start_date' => now()->subWeeks(2),
            'status' => 'active',
            'progress' => ['current_value' => 3, 'percentage' => 75],
        ]);
    }
}
