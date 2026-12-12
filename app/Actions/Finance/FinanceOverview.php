<?php

namespace App\Actions\Finance;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinanceOverview
{
    public function __construct(private AccountBalances $balances, private MonthlyActivity $activity) {}

    /**
     * @param  array{kind?: string|null, account_id?: int|string|null, savings_goal_id?: int|string|null, category_id?: int|string|null, from?: string|null, to?: string|null, month?: string|null, page?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function handle(Workspace $workspace, array $filters): array
    {
        return DB::transaction(function () use ($workspace, $filters): array {
            $workspace->refresh();
            $accounts = $this->balances->handle($workspace);
            $history = $workspace->transactions()->with(['creator:id,name', 'reversals']);
            if (! empty($filters['savings_goal_id'])) {
                $history->where('savings_goal_id', $filters['savings_goal_id']);
            }

            if (! empty($filters['kind'])) {
                $history->where('kind', $filters['kind']);
            }
            if (! empty($filters['account_id'])) {
                $history->where(fn (Builder $query) => $query->where('account_id', $filters['account_id'])->orWhere('destination_account_id', $filters['account_id']));
            }
            if (! empty($filters['category_id'])) {
                $history->where(fn (Builder $query) => $query->where('category_id', $filters['category_id'])->orWhere('fee_category_id', $filters['category_id']));
            }
            if (! empty($filters['from'])) {
                $history->where('occurred_on', '>=', $filters['from']);
            }
            if (! empty($filters['to'])) {
                $history->where('occurred_on', '<=', $filters['to']);
            }

            $activity = $this->activity->handle($workspace, $filters['month'] ?? null);

            return [
                'workspace' => ['id' => $workspace->id, 'name' => $workspace->name],
                'accounts' => $accounts,
                'providers' => Account::PROVIDERS,
                'goals' => $workspace->savingsGoals()->orderBy('name')->get(['id', 'name']),
                'categories' => $workspace->categories()->orderBy('name')->orderBy('id')->get(['id', 'name', 'kind']),
                'transactions' => $history->orderByDesc('occurred_on')->orderByDesc('effective_at')->orderByDesc('id')->paginate(15)->withQueryString()->through(fn (Transaction $transaction): array => $transaction->activityData()),
                'filters' => $filters,
                'summary' => [
                    'month' => $activity['month'],
                    'income_minor' => $activity['income_minor'],
                    'expense_minor' => $activity['expense_minor'],
                    'balance_minor' => $accounts->sum('balance_minor') + ($workspace->savings_version === 2 ? (int) $workspace->savingsGoals()->withSum('entries', 'amount_minor')->get()->sum('entries_sum_amount_minor') : 0),
                    'available_minor' => $accounts->sum('available_minor'),
                ],
                'today' => now('Asia/Manila')->toDateString(),
            ];
        });
    }
}
