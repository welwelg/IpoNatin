<?php

namespace App\Actions\Finance;

use App\Models\SavingsGoal;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveSavingsAllocation
{
    public function __construct(private AccountBalances $balances) {}

    public function handle(Workspace $workspace, User $user, SavingsGoal $goal, int $accountId, string $amount): void
    {
        Gate::forUser($user)->authorize('view', $workspace);
        DB::transaction(function () use ($workspace, $user, $goal, $accountId, $amount): void {
            $locked = Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('view', $workspace);
            abort_if($locked->savings_version === 2, 409, 'Reservations have been converted. Reload and use Ipon or Bawi.');
            $record = $workspace->savingsGoals()->findOrFail($goal->id);
            $workspace->accounts()->findOrFail($accountId);
            $minor = Money::toMinor($amount);
            $existing = $record->allocations()->where('account_id', $accountId)->first();

            if ($minor === 0) {
                $existing?->delete();

                return;
            }

            $previous = $existing->amount_minor ?? 0;
            $record->allocations()->updateOrCreate(
                ['account_id' => $accountId],
                ['workspace_id' => $workspace->id, 'amount_minor' => $minor],
            );

            if ($minor > $previous) {
                $this->balances->assertSavingsSupported($workspace, 'amount');
            }
        }, 3);
    }
}
