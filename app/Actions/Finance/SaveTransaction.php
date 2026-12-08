<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * @phpstan-type TransactionData array{kind: string, account_id: int|string, destination_account_id?: int|string|null, category_id?: int|string|null, fee_category_id?: int|string|null, amount: string, fee?: string|null, occurred_on: string, note?: string|null}
 */
class SaveTransaction
{
    /** @param TransactionData $data */
    public function handle(Workspace $workspace, User $user, array $data, ?Transaction $transaction = null): Transaction
    {
        Gate::forUser($user)->authorize('view', $workspace);

        return DB::transaction(function () use ($workspace, $user, $data, $transaction): Transaction {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $isTransfer = $data['kind'] === 'transfer';
            $amount = Money::toMinor($data['amount']);
            $fee = $isTransfer ? Money::toMinor($data['fee'] ?? '0') : 0;
            $account = $workspace->accounts()->findOrFail($data['account_id']);
            $destination = $isTransfer ? $workspace->accounts()->findOrFail($data['destination_account_id'] ?? null) : null;
            $category = ! $isTransfer ? $workspace->categories()->where('kind', $data['kind'])->findOrFail($data['category_id'] ?? null) : null;
            $feeCategory = $fee > 0 ? $workspace->categories()->where('kind', 'expense')->findOrFail($data['fee_category_id'] ?? null) : null;

            if ($transaction === null) {
                $record = new Transaction;
                $record->workspace_id = $workspace->id;
                $record->created_by = $user->id;
            } else {
                $record = $workspace->transactions()->lockForUpdate()->findOrFail($transaction->id);
            }

            $record->fill([
                'kind' => $data['kind'],
                'account_id' => $account->id,
                'destination_account_id' => $destination?->id,
                'category_id' => $category?->id,
                'fee_category_id' => $feeCategory?->id,
                'amount_minor' => $amount,
                'fee_minor' => $fee,
                'occurred_on' => $data['occurred_on'],
                'note' => $data['note'] ?? null,
            ])->save();
            $record->entries()->delete();
            $record->entries()->create([
                'workspace_id' => $workspace->id,
                'account_id' => $account->id,
                'kind' => $isTransfer ? 'transfer' : $data['kind'],
                'amount_minor' => $data['kind'] === 'income' ? $amount : -$amount,
            ]);

            if ($destination !== null) {
                $record->entries()->create([
                    'workspace_id' => $workspace->id,
                    'account_id' => $destination->id,
                    'kind' => 'transfer',
                    'amount_minor' => $amount,
                ]);
            }

            if ($fee > 0) {
                $record->entries()->create([
                    'workspace_id' => $workspace->id,
                    'account_id' => $account->id,
                    'kind' => 'expense',
                    'amount_minor' => -$fee,
                ]);
            }

            return $record;
        }, 3);
    }
}
