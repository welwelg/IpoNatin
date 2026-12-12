<?php

namespace App\Actions\Finance;

use App\Models\SavingsGoal;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Workspace;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SaveSavingsMovement
{
    public function __construct(private AccountBalances $balances, private GoalAchievement $achievement) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{transaction: Transaction, created: bool, achievement: ?string}
     */
    public function handle(Workspace $workspace, User $user, SavingsGoal $goal, array $data): array
    {
        Gate::forUser($user)->authorize('view', $workspace);

        return DB::transaction(function () use ($workspace, $user, $goal, $data): array {
            $locked = Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('view', $locked);
            abort_unless($locked->savings_version === 2, 409, 'Savings conversion must finish before recording movements.');
            $goal = $workspace->savingsGoals()->findOrFail($goal->id);
            Validator::make($data, [
                'kind' => ['required', 'in:'.implode(',', Transaction::SAVINGS_KINDS)],
                'amount' => ['required', 'regex:'.Money::PATTERN, 'numeric', 'gt:0'],
                'operation_key' => ['required', 'uuid'],
                'effective_at' => ['required', 'date_format:Y-m-d\\TH:i', 'after_or_equal:1900-01-01', 'before:2100-01-01'],
            ])->validate();
            $purchase = $data['kind'] === 'savings_purchase';
            $account = $purchase ? null : $workspace->accounts()->whereKey($data['account_id'] ?? null)->firstOrFail();
            $category = $purchase ? $workspace->categories()->where('kind', 'expense')->whereKey($data['category_id'] ?? null)->firstOrFail() : null;
            $amount = Money::toMinor((string) $data['amount']);
            $effective = CarbonImmutable::createFromFormat('!Y-m-d\\TH:i', $data['effective_at'], 'Asia/Manila');
            $payload = [$user->id, $goal->id, $data['kind'], $account?->id, $category?->id, $amount, $effective->toIso8601String(), $data['note'] ?? null];
            $hash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
            $existing = $workspace->transactions()->where('operation_key', $data['operation_key'])->first();
            if ($existing !== null) {
                if ($existing->payload_hash !== $hash) {
                    throw ValidationException::withMessages(['operation_key' => 'This operation key was already used with different details. Reload for a new operation.']);
                }

                return ['transaction' => $existing, 'created' => false, 'achievement' => null];
            }
            $funding = $data['kind'] === 'savings_in';
            $funds = $funding
                ? $this->balances->handle($workspace)->keyBy('id')->get($account->id)['available_minor']
                : (int) $goal->entries()->sum('amount_minor');
            if ($amount > $funds) {
                throw ValidationException::withMessages(['amount' => $funding ? 'The source account has insufficient funds.' : 'The goal has insufficient funds.']);
            }
            $accountLabel = $account === null ? null : $account->nickname.' ('.$account->provider.')';
            $record = new Transaction;
            $record->forceFill([
                'workspace_id' => $workspace->id, 'created_by' => $user->id, 'kind' => $data['kind'],
                'account_id' => $funding ? $account->id : null,
                'destination_account_id' => ! $purchase && ! $funding ? $account->id : null,
                'savings_goal_id' => $goal->id, 'category_id' => $category?->id,
                'amount_minor' => $amount, 'fee_minor' => 0, 'occurred_on' => $effective->toDateString(),
                'effective_at' => $effective->utc(), 'note' => $data['note'] ?? null,
                'operation_key' => $data['operation_key'], 'payload_hash' => $hash,
                'audit' => ['member' => $user->name, 'goal' => $goal->name,
                    'source' => $funding ? $accountLabel : $goal->name,
                    'destination' => $purchase ? ($data['note'] ?? $category->name) : ($funding ? $goal->name : $accountLabel),
                    'category' => $category?->name],
            ])->save();
            if ($account !== null) {
                $record->entries()->create(['workspace_id' => $workspace->id, 'account_id' => $account->id,
                    'kind' => 'transfer', 'amount_minor' => $funding ? -$amount : $amount]);
            }
            $record->entries()->create(['workspace_id' => $workspace->id, 'savings_goal_id' => $goal->id,
                'kind' => $purchase ? 'expense' : 'transfer', 'amount_minor' => $funding ? $amount : -$amount]);
            $achievement = $funding ? $this->achievement->handle($goal, 'funding') : null;

            return ['transaction' => $record, 'created' => true, 'achievement' => $achievement];
        }, 3);
    }
}
