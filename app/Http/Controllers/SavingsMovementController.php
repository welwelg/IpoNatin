<?php

namespace App\Http\Controllers;

use App\Actions\Finance\SaveSavingsMovement;
use App\Http\Requests\SaveSavingsMovementRequest;
use App\Models\SavingsGoal;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class SavingsMovementController extends Controller
{
    public function store(SaveSavingsMovementRequest $request, Workspace $workspace, SavingsGoal $savingsGoal, SaveSavingsMovement $save): RedirectResponse
    {
        $result = $save->handle($workspace, $request->user(), $savingsGoal, $request->validated());
        Inertia::flash('savings', [
            'created' => $result['created'], 'kind' => $result['transaction']->kind,
            'transaction_id' => $result['transaction']->id, 'achievement' => $result['achievement'],
        ]);

        return back();
    }
}
