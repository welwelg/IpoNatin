<?php

namespace App\Actions\Finance;

use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SavingsTransition
{
    public function __construct(private AccountBalances $balances, private GoalAchievement $achievement) {}

    /**
     * @return array{workspace_id: int, version: int, accounts: list<array{id: int, provider: string, nickname: string, opening_balance_minor: int, balance_minor: int, reserved_minor: int, available_minor: int}>, allocations: list<array<string, mixed>>, goals: list<array<string, mixed>>, account_total_minor: int, goal_total_minor: int, total_funds_minor: int, fingerprint: string}
     */
    public function inspect(Workspace $workspace): array
    {
        $accounts = $this->balances->handle($workspace);
        $allocations = DB::table('savings_allocations')->where('workspace_id', $workspace->id)->orderBy('id')->get();
        $goals = $workspace->savingsGoals()->get()->keyBy('id');
        foreach ($allocations as $allocation) {
            if ($allocation->amount_minor < 0 || ! $goals->has($allocation->savings_goal_id)
                || ! $accounts->contains('id', $allocation->account_id)) {
                throw new RuntimeException('Unsafe allocation '.$allocation->id.': negative, orphaned or cross-workspace reference.');
            }
        }
        if ($workspace->savings_version === 1) {
            foreach ($accounts as $account) {
                if ($account['reserved_minor'] > 0 && $account['available_minor'] < 0) {
                    throw new RuntimeException('Unsupported reservations on account '.$account['id'].'. Conversion stopped.');
                }
            }
            if (DB::table('transaction_entries')->where('workspace_id', $workspace->id)->whereNotNull('savings_goal_id')->exists()) {
                throw new RuntimeException('Unconverted workspace already has goal ledger entries.');
            }
        }
        foreach ($goals as $goal) {
            if ($goal->target_minor <= 0) {
                throw new RuntimeException('Invalid goal target '.$goal->id.'.');
            }
        }
        $goalBalance = (int) DB::table('transaction_entries')->where('workspace_id', $workspace->id)->whereNotNull('savings_goal_id')->sum('amount_minor');
        $accountTotal = 0;
        foreach ($accounts as $account) {
            $accountTotal += $account['balance_minor'];
        }

        return [
            'workspace_id' => $workspace->id, 'version' => $workspace->savings_version,
            'accounts' => array_values($accounts->all()), 'allocations' => array_values($allocations->map(fn (object $row): array => get_object_vars($row))->all()),
            'goals' => array_values($goals->map->getAttributes()->all()),
            'account_total_minor' => $accountTotal, 'goal_total_minor' => $goalBalance,
            'total_funds_minor' => $accountTotal + ($workspace->savings_version === 2 ? $goalBalance : 0),
            'fingerprint' => $this->fingerprint($workspace),
        ];
    }

    public function convert(Workspace $workspace): void
    {
        DB::transaction(function () use ($workspace): void {
            $workspace = Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            if ($workspace->savings_version === 2) {
                return;
            }
            $snapshot = $this->inspect($workspace);
            foreach ($snapshot['allocations'] as $allocation) {
                if ($allocation['amount_minor'] === 0) {
                    continue;
                }
                $goal = $workspace->savingsGoals()->whereKey($allocation['savings_goal_id'])->firstOrFail();
                $account = $workspace->accounts()->whereKey($allocation['account_id'])->firstOrFail();
                $record = new Transaction;
                $record->forceFill([
                    'workspace_id' => $workspace->id, 'kind' => 'savings_opening', 'account_id' => $account->id,
                    'savings_goal_id' => $goal->id, 'amount_minor' => $allocation['amount_minor'], 'fee_minor' => 0,
                    'occurred_on' => now('Asia/Manila')->toDateString(), 'allocation_id' => $allocation['id'],
                    'note' => 'Migrated opening savings. Original movements, member and effective time cannot be reconstructed.',
                    'audit' => ['source' => $account->nickname.' ('.$account->provider.')', 'destination' => $goal->name,
                        'goal' => $goal->name, 'provenance' => 'F4 current reservation', 'allocation' => $allocation],
                ])->save();
                $record->entries()->create(['workspace_id' => $workspace->id, 'account_id' => $account->id,
                    'kind' => 'transfer', 'amount_minor' => -$allocation['amount_minor']]);
                $record->entries()->create(['workspace_id' => $workspace->id, 'savings_goal_id' => $goal->id,
                    'kind' => 'transfer', 'amount_minor' => $allocation['amount_minor']]);
            }
            foreach ($workspace->savingsGoals()->get() as $goal) {
                $this->achievement->handle($goal, 'migration');
            }
            $workspace->forceFill(['savings_version' => 2])->save();
            $after = $this->inspect($workspace);
            foreach ($snapshot['accounts'] as $before) {
                $current = collect($after['accounts'])->firstWhere('id', $before['id']);
                if ($current['balance_minor'] !== $before['available_minor']) {
                    throw new RuntimeException('Account reconciliation failed: '.$before['id']);
                }
            }
            foreach ($workspace->savingsGoals()->get() as $goal) {
                $expected = collect($snapshot['allocations'])->where('savings_goal_id', $goal->id)->sum('amount_minor');
                if ((int) $goal->entries()->sum('amount_minor') !== $expected) {
                    throw new RuntimeException('Goal reconciliation failed: '.$goal->id);
                }
            }
            if ($after['total_funds_minor'] !== $snapshot['total_funds_minor']) {
                throw new RuntimeException('Total funds did not reconcile.');
            }
            $snapshot['converted_fingerprint'] = $after['fingerprint'];
            DB::table('savings_conversions')->insert([
                'workspace_id' => $workspace->id, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR), 'converted_at' => now(),
            ]);
        }, 3);
    }

    public function rollback(Workspace $workspace): void
    {
        DB::transaction(function () use ($workspace): void {
            $workspace = Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $checkpoint = DB::table('savings_conversions')->where('workspace_id', $workspace->id)->first();
            if ($workspace->savings_version === 1 && $checkpoint === null) {
                return;
            }
            if ($checkpoint === null) {
                throw new RuntimeException('No conversion checkpoint. Reconcile a forward fix.');
            }
            $snapshot = json_decode($checkpoint->snapshot, true, flags: JSON_THROW_ON_ERROR);
            if ($this->fingerprint($workspace) !== $snapshot['converted_fingerprint']) {
                throw new RuntimeException('Post-cutover activity detected. Stop writes and reconcile a forward fix; rollback would discard history.');
            }
            $workspace->transactions()->where('kind', 'savings_opening')->whereNotNull('allocation_id')->delete();
            foreach ($snapshot['goals'] as $goal) {
                DB::table('savings_goals')->where('id', $goal['id'])->update($goal);
            }
            $workspace->forceFill(['savings_version' => 1])->save();
            if ($this->fingerprint($workspace) !== $snapshot['fingerprint']) {
                throw new RuntimeException('Rollback reconciliation failed.');
            }
            DB::table('savings_conversions')->where('workspace_id', $workspace->id)->delete();
        }, 3);
    }

    public function fingerprint(Workspace $workspace): string
    {
        $rows = [];
        foreach (['accounts', 'savings_goals', 'savings_allocations', 'transactions', 'transaction_entries', 'transaction_revisions', 'budgets'] as $table) {
            $rows[$table] = DB::table($table)->where('workspace_id', $workspace->id)->orderBy('id')->get()->all();
        }

        return hash('sha256', json_encode($rows, JSON_THROW_ON_ERROR));
    }
}
