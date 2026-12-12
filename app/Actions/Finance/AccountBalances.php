<?php

namespace App\Actions\Finance;

use App\Models\Account;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AccountBalances
{
    /** @return Collection<int, array{id: int, provider: string, nickname: string, opening_balance_minor: int, balance_minor: int, reserved_minor: int, available_minor: int}> */
    public function handle(Workspace $workspace): Collection
    {
        $converted = $workspace->fresh()->savings_version === 2;

        return $workspace->accounts()->withSum('entries', 'amount_minor')->withSum('allocations', 'amount_minor')
            ->orderBy('nickname')->orderBy('id')->get()->map(function (Account $account) use ($converted): array {
                $balance = $account->opening_balance_minor + (int) $account->entries_sum_amount_minor;
                $reserved = $converted ? 0 : (int) $account->allocations_sum_amount_minor;

                return [
                    'id' => $account->id, 'provider' => $account->provider, 'nickname' => $account->nickname,
                    'opening_balance_minor' => $account->opening_balance_minor,
                    'balance_minor' => $balance, 'reserved_minor' => $reserved, 'available_minor' => $balance - $reserved,
                ];
            });
    }

    public function assertSavingsSupported(Workspace $workspace, string $field): void
    {
        $fundedGoals = $workspace->savingsGoals()->withSum('entries', 'amount_minor')->get()
            ->filter(fn (SavingsGoal $goal): bool => (int) $goal->entries_sum_amount_minor > 0)->modelKeys();
        $protected = $workspace->transactions()->whereIn('kind', ['savings_in', 'savings_opening'])
            ->whereIn('savings_goal_id', $fundedGoals)->whereDoesntHave('reversals')->pluck('account_id')->all();
        foreach ($this->handle($workspace) as $account) {
            if (in_array($account['id'], $protected, true) && $account['balance_minor'] < 0) {
                throw ValidationException::withMessages([$field => 'This change would leave an account that funded savings overdrawn. Return savings or restore account funds first.']);
            }
            if ($account['reserved_minor'] > 0 && $account['available_minor'] < 0) {
                throw ValidationException::withMessages([$field => 'This change would spend reserved savings. Release an allocation first.']);
            }
        }
    }
}
