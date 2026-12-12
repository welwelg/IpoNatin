<?php

namespace App\Actions\Finance;

use App\Models\Budget;
use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

class DashboardOverview
{
    public function __construct(private AccountBalances $balances, private MonthlyActivity $activity) {}

    /** @return array<string, mixed> */
    public function handle(Workspace $workspace, ?string $month): array
    {
        return DB::transaction(function () use ($workspace, $month): array {
            $workspace->refresh();
            $accounts = $this->balances->handle($workspace);
            $activity = $this->activity->handle($workspace, $month);
            $budgets = $workspace->budgets()->where('month', $activity['month'])->orderBy('category_id')->get()
                ->map(function (Budget $budget) use ($activity): array {
                    $spent = $activity['category_spending'][$budget->category_id] ?? 0;

                    return [
                        'id' => $budget->id, 'category_id' => $budget->category_id, 'limit_minor' => $budget->limit_minor,
                        'spent_minor' => $spent, 'remaining_minor' => $budget->limit_minor - $spent,
                        'over_minor' => max(0, $spent - $budget->limit_minor),
                    ];
                });
            $goals = $workspace->savingsGoals()->with('allocations')->withSum('allocations', 'amount_minor')->withSum('entries', 'amount_minor')->orderBy('id')->get()
                ->map(fn (SavingsGoal $goal): array => [
                    'id' => $goal->id, 'name' => $goal->name, 'target_minor' => $goal->target_minor,
                    'saved_minor' => (int) ($workspace->savings_version === 2 ? $goal->entries_sum_amount_minor : $goal->allocations_sum_amount_minor),
                    'remaining_minor' => max(0, $goal->target_minor - (int) ($workspace->savings_version === 2 ? $goal->entries_sum_amount_minor : $goal->allocations_sum_amount_minor)),
                    'progress_percent' => min(100, intdiv((int) ($workspace->savings_version === 2 ? $goal->entries_sum_amount_minor : $goal->allocations_sum_amount_minor) * 100, $goal->target_minor)),
                    'achievement_id' => $goal->achievement_id, 'achieved_at' => $goal->achieved_at?->toIso8601String(),
                    'achievement_source' => $goal->achievement_source,
                    'allocations' => $goal->allocations->map->only(['id', 'account_id', 'amount_minor'])->values(),
                ]);

            return [
                'workspace' => ['id' => $workspace->id, 'name' => $workspace->name, 'savings_version' => $workspace->savings_version],
                'nowManila' => now('Asia/Manila')->format('Y-m-d\TH:i'),
                'accounts' => $accounts,
                'categories' => $workspace->categories()->where('kind', 'expense')->orderBy('name')->get(['id', 'name', 'kind']),
                'month' => $activity['month'],
                'summary' => [
                    'balance_minor' => $accounts->sum('balance_minor') + ($workspace->savings_version === 2 ? $goals->sum('saved_minor') : 0), 'available_minor' => $accounts->sum('available_minor'),
                    'reserved_minor' => $accounts->sum('reserved_minor'),
                    'income_minor' => $activity['income_minor'], 'expense_minor' => $activity['expense_minor'],
                    'budget_limit_minor' => $budgets->sum('limit_minor'), 'budget_spent_minor' => $budgets->sum('spent_minor'),
                    'savings_target_minor' => $goals->sum('target_minor'), 'savings_saved_minor' => $goals->sum('saved_minor'),
                ],
                'budgets' => $budgets, 'goals' => $goals,
                'recentTransactions' => $workspace->transactions()->with(['creator:id,name', 'reversals'])->orderByDesc('occurred_on')->orderByDesc('effective_at')->orderByDesc('id')->limit(5)->get()
                    ->map(fn (Transaction $transaction): array => $transaction->activityData()),
            ];
        });
    }
}
