<?php

namespace App\Actions\Finance;

use App\Models\TransactionEntry;
use App\Models\Workspace;
use Carbon\CarbonImmutable;

class MonthlyActivity
{
    /** @return array{month: string, income_minor: int, expense_minor: int, category_spending: array<int, int>} */
    public function handle(Workspace $workspace, ?string $month = null): array
    {
        $period = CarbonImmutable::createFromFormat('!Y-m', $month ?? now('Asia/Manila')->format('Y-m'), 'Asia/Manila');
        $categoryExpression = "CASE WHEN transactions.kind = 'transfer' THEN transactions.fee_category_id ELSE transactions.category_id END";
        $rows = TransactionEntry::query()->join('transactions', 'transactions.id', '=', 'transaction_entries.transaction_id')
            ->where('transaction_entries.workspace_id', $workspace->id)
            ->where('transactions.workspace_id', $workspace->id)
            ->whereBetween('transactions.occurred_on', [$period->startOfMonth()->toDateString(), $period->endOfMonth()->toDateString()])
            ->whereIn('transaction_entries.kind', ['income', 'expense'])
            ->selectRaw('transaction_entries.kind, '.$categoryExpression.' AS reporting_category_id, SUM(transaction_entries.amount_minor) AS total_minor')
            ->groupBy('transaction_entries.kind')->groupByRaw($categoryExpression)->toBase()->get();
        $income = 0;
        $expenses = 0;
        $categories = [];

        foreach ($rows as $row) {
            if ($row->kind === 'income') {
                $income += (int) $row->total_minor;
            } else {
                $spent = -(int) $row->total_minor;
                $expenses += $spent;
                $categoryId = (int) $row->reporting_category_id;
                $categories[$categoryId] = ($categories[$categoryId] ?? 0) + $spent;
            }
        }

        return ['month' => $period->format('Y-m'), 'income_minor' => $income, 'expense_minor' => $expenses, 'category_spending' => $categories];
    }
}
