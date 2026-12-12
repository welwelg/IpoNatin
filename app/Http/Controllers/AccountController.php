<?php

namespace App\Http\Controllers;

use App\Actions\Finance\Money;
use App\Actions\Finance\SaveAccount;
use App\Http\Requests\SaveAccountRequest;
use App\Models\Account;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function store(SaveAccountRequest $request, Workspace $workspace): RedirectResponse
    {
        DB::transaction(function () use ($request, $workspace): void {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();
            $workspace->accounts()->create([
                'provider' => $request->validated('provider'),
                'nickname' => $request->validated('nickname'),
                'opening_balance_minor' => Money::toMinor((string) $request->validated('opening_balance')),
            ]);
        }, 3);

        return to_route('finance.show', $workspace);
    }

    public function update(SaveAccountRequest $request, Workspace $workspace, Account $account, SaveAccount $save): RedirectResponse
    {
        $save->handle($workspace, $request->user(), $account, $request->validated('provider'), $request->validated('nickname'), (string) $request->validated('opening_balance'));

        return to_route('finance.show', $workspace);
    }
}
