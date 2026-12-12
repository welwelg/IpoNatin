<?php

namespace App\Http\Controllers;

use App\Actions\Finance\SaveSavingsAllocation;
use App\Http\Requests\SaveSavingsAllocationRequest;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

class SavingsAllocationController extends Controller
{
    public function store(SaveSavingsAllocationRequest $request, Workspace $workspace, SavingsGoal $savingsGoal, SaveSavingsAllocation $save): RedirectResponse
    {
        $save->handle($workspace, $request->user(), $savingsGoal, $request->integer('account_id'), (string) $request->validated('amount'));

        return back();
    }
}
