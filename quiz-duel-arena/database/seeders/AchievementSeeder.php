<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Achievement;

class AchievementSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            [
                'name' => 'First Win',
                'description' => 'Win your first duel!',
                'icon' => '🏆',
            ],
            [
                'name' => 'Quiz Master',
                'description' => 'Answer 10 questions correctly.',
                'icon' => '🎓',
            ],
            [
                'name' => 'Streak Starter',
                'description' => 'Win 3 duels in a row.',
                'icon' => '🔥',
            ],
            [
                'name' => 'Perfectionist',
                'description' => 'Get all answers correct in a duel.',
                'icon' => '💯',
            ],
        ];

        foreach ($achievements as $data) {
            Achievement::firstOrCreate(['name' => $data['name']], $data);
        }
    }
}
