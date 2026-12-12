<?php

namespace App\Actions\Finance;

use App\Models\Account;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveAccount
{
    public function __construct(private AccountBalances $balances) {}

    public function handle(Workspace $workspace, User $user, Account $account, string $provider, string $nickname, string $openingBalance): void
    {
        Gate::forUser($user)->authorize('view', $workspace);
        DB::transaction(function () use ($workspace, $user, $account, $provider, $nickname, $openingBalance): void {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('view', $workspace);
            $record = $workspace->accounts()->findOrFail($account->id);
            $record->update(['provider' => $provider, 'nickname' => $nickname, 'opening_balance_minor' => Money::toMinor($openingBalance)]);
            $this->balances->assertSavingsSupported($workspace, 'opening_balance');
        }, 3);
    }
}
