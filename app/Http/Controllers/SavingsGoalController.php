<?php

namespace App\Http\Controllers;

use App\Actions\Finance\GoalAchievement;
use App\Actions\Finance\Money;
use App\Http\Requests\SaveSavingsGoalRequest;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SavingsGoalController extends Controller
{
    public function store(SaveSavingsGoalRequest $request, Workspace $workspace): RedirectResponse
    {
        DB::transaction(function () use ($request, $workspace): void {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $workspace->savingsGoals()->create(['name' => $request->validated('name'), 'target_minor' => Money::toMinor((string) $request->validated('target'))]);
        }, 3);

        return back();
    }

    public function update(SaveSavingsGoalRequest $request, Workspace $workspace, SavingsGoal $savingsGoal, GoalAchievement $achievement): RedirectResponse
    {
        DB::transaction(function () use ($request, $workspace, $savingsGoal, $achievement): void {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $goal = $workspace->savingsGoals()->findOrFail($savingsGoal->id);
            $goal->update(['name' => $request->validated('name'), 'target_minor' => Money::toMinor((string) $request->validated('target'))]);
            $achievement->handle($goal, 'target_edit');
        }, 3);

        return back();
    }
}
