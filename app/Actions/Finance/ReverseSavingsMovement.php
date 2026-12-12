<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReverseSavingsMovement
{
    public function __construct(private AccountBalances $balances) {}

    public function handle(Workspace $workspace, User $user, Transaction $original, string $key, string $reason): Transaction
    {
        Gate::forUser($user)->authorize('view', $workspace);
        Validator::make(['operation_key' => $key, 'reason' => $reason], [
            'operation_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($workspace, $user, $original, $key, $reason): Transaction {
            $locked = Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('view', $locked);
            abort_unless($locked->savings_version === 2, 409);
            $original = $workspace->transactions()->with('entries')->findOrFail($original->id);
            abort_unless(in_array($original->kind, Transaction::SAVINGS_KINDS, true), 422, 'Only original savings movements can be reversed.');
            $hash = hash('sha256', json_encode([$user->id, $original->id, $reason], JSON_THROW_ON_ERROR));
            $existing = $workspace->transactions()->where('operation_key', $key)->first();
            if ($existing !== null) {
                if ($existing->payload_hash !== $hash) {
                    throw ValidationException::withMessages(['operation_key' => 'This operation key was already used with different details.']);
                }

                return $existing;
            }
            if ($original->reversals()->exists()) {
                throw ValidationException::withMessages(['reason' => 'This movement has already been reversed.']);
            }
            foreach ($original->entries as $entry) {
                if ($entry->amount_minor <= 0) {
                    continue;
                }
                $funds = $entry->account_id !== null
                    ? $this->balances->handle($workspace)->keyBy('id')->get($entry->account_id)['available_minor']
                    : (int) $workspace->savingsGoals()->findOrFail($entry->savings_goal_id)->entries()->sum('amount_minor');
                if ($funds < $entry->amount_minor) {
                    throw ValidationException::withMessages(['reason' => 'Insufficient funds to reverse this movement. Restore the funds first.']);
                }
            }
            $now = CarbonImmutable::now('Asia/Manila');
            $record = new Transaction;
            $record->forceFill([
                'workspace_id' => $workspace->id, 'created_by' => $user->id, 'kind' => 'savings_reversal',
                'account_id' => $original->destination_account_id, 'destination_account_id' => $original->account_id,
                'savings_goal_id' => $original->savings_goal_id, 'category_id' => $original->category_id,
                'amount_minor' => $original->amount_minor, 'fee_minor' => 0, 'occurred_on' => $now->toDateString(),
                'effective_at' => $now->utc(), 'note' => $reason, 'reversal_of_id' => $original->id,
                'operation_key' => $key, 'payload_hash' => $hash,
                'audit' => ['member' => $user->name, 'goal' => $original->audit['goal'] ?? 'Savings goal',
                    'source' => $original->audit['destination'] ?? 'Original destination', 'destination' => $original->audit['source'] ?? 'Original source',
                    'category' => $original->audit['category'] ?? null],
            ])->save();
            foreach ($original->entries as $entry) {
                $record->entries()->create(['workspace_id' => $workspace->id, 'account_id' => $entry->account_id,
                    'savings_goal_id' => $entry->savings_goal_id, 'kind' => $entry->kind, 'amount_minor' => -$entry->amount_minor]);
            }

            return $record;
        }, 3);
    }
}
