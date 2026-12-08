<?php

namespace App\Actions\Finance;

use App\Models\Account;
use App\Models\Transaction;
use App\Models\TransactionEntry;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class FinanceOverview
{
    /**
     * @param  array{kind?: string|null, account_id?: int|string|null, category_id?: int|string|null, from?: string|null, to?: string|null, month?: string|null, page?: int|string|null}  $filters
     * @return array<string, mixed>
     */
    public function handle(Workspace $workspace, array $filters): array
    {
        return DB::transaction(function () use ($workspace, $filters): array {
            $accounts = $workspace->accounts()->withSum('entries', 'amount_minor')->orderBy('nickname')->orderBy('id')->get()
                ->map(fn (Account $account): array => [
                    'id' => $account->id,
                    'provider' => $account->provider,
                    'nickname' => $account->nickname,
                    'opening_balance_minor' => $account->opening_balance_minor,
                    'balance_minor' => $account->opening_balance_minor + (int) $account->entries_sum_amount_minor,
                ]);
            $history = $workspace->transactions()->with('creator:id,name');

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

            $month = CarbonImmutable::createFromFormat('!Y-m', $filters['month'] ?? now('Asia/Manila')->format('Y-m'), 'Asia/Manila');
            $entries = TransactionEntry::query()->where('workspace_id', $workspace->id)
                ->whereHas('transaction', fn (Builder $query) => $query
                    ->whereBetween('occurred_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()]));

            return [
                'workspace' => ['id' => $workspace->id, 'name' => $workspace->name],
                'accounts' => $accounts,
                'providers' => Account::PROVIDERS,
                'categories' => $workspace->categories()->orderBy('name')->orderBy('id')->get(['id', 'name', 'kind']),
                'transactions' => $history->orderByDesc('occurred_on')->orderByDesc('id')->paginate(15)->withQueryString()->through(fn (Transaction $transaction): array => [
                    'id' => $transaction->id,
                    'kind' => $transaction->kind,
                    'account_id' => $transaction->account_id,
                    'destination_account_id' => $transaction->destination_account_id,
                    'category_id' => $transaction->category_id,
                    'fee_category_id' => $transaction->fee_category_id,
                    'amount_minor' => $transaction->amount_minor,
                    'fee_minor' => $transaction->fee_minor,
                    'occurred_on' => $transaction->occurred_on,
                    'note' => $transaction->note,
                    'creator' => $transaction->creator->name ?? 'Former member',
                ]),
                'filters' => $filters,
                'summary' => [
                    'month' => $month->format('Y-m'),
                    'income_minor' => (int) (clone $entries)->where('kind', 'income')->sum('amount_minor'),
                    'expense_minor' => -(int) (clone $entries)->where('kind', 'expense')->sum('amount_minor'),
                    'balance_minor' => $accounts->sum('balance_minor'),
                ],
                'today' => now('Asia/Manila')->toDateString(),
            ];
        });
    }
}
