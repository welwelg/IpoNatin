<?php

namespace App\Http\Controllers;

use App\Actions\Finance\Money;
use App\Http\Requests\SaveAccountRequest;
use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

class AccountController extends Controller
{
    public function store(SaveAccountRequest $request, Workspace $workspace): RedirectResponse
    {
        $workspace->accounts()->create([
            'provider' => $request->validated('provider'),
            'nickname' => $request->validated('nickname'),
            'opening_balance_minor' => Money::toMinor((string) $request->validated('opening_balance')),
        ]);

        return to_route('finance.show', $workspace);
    }

    public function update(SaveAccountRequest $request, Workspace $workspace, Account $account): RedirectResponse
    {
        $account->update([
            'provider' => $request->validated('provider'),
            'nickname' => $request->validated('nickname'),
            'opening_balance_minor' => Money::toMinor((string) $request->validated('opening_balance')),
        ]);

        return to_route('finance.show', $workspace);
    }
}
