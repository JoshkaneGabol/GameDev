<?php

namespace App\Services;

use App\Models\User;
use App\Models\Achievement;
use Illuminate\Support\Carbon;

class AchievementService
{
    public function award(User $user, string $achievementName): void
    {
        $achievement = Achievement::where('name', $achievementName)->first();
        if ($achievement && !$user->achievements->contains($achievement->id)) {
            $user->achievements()->attach($achievement->id, ['earned_at' => Carbon::now()]);
        }
    }

    public function has(User $user, string $achievementName): bool
    {
        return $user->achievements()->where('name', $achievementName)->exists();
    }
}
