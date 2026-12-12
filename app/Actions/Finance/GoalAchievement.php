<?php

namespace App\Actions\Finance;

use App\Models\SavingsGoal;
use Illuminate\Support\Str;

class GoalAchievement
{
    public function handle(SavingsGoal $goal, string $source): ?string
    {
        if ($goal->achievement_id !== null || (int) $goal->entries()->sum('amount_minor') < $goal->target_minor) {
            return null;
        }
        $identity = (string) Str::uuid();
        $goal->forceFill(['achievement_id' => $identity, 'achieved_at' => now(), 'achievement_source' => $source])->save();

        return $identity;
    }
}
