<?php

namespace App\Actions\Finance;

use App\Models\Budget;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveBudget
{
    public function handle(Workspace $workspace, User $user, int $categoryId, string $month, string $limit): Budget
    {
        Gate::forUser($user)->authorize('view', $workspace);

        return DB::transaction(function () use ($workspace, $categoryId, $month, $limit): Budget {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $workspace->categories()->where('kind', 'expense')->findOrFail($categoryId);

            return $workspace->budgets()->updateOrCreate(
                ['category_id' => $categoryId, 'month' => $month],
                ['limit_minor' => Money::toMinor($limit)],
            );
        }, 3);
    }
}
