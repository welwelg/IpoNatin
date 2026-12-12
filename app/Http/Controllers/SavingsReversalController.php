<?php

namespace App\Http\Controllers;

use App\Actions\Finance\ReverseSavingsMovement;
use App\Http\Requests\ReverseSavingsMovementRequest;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

class SavingsReversalController extends Controller
{
    public function store(ReverseSavingsMovementRequest $request, Workspace $workspace, Transaction $transaction, ReverseSavingsMovement $reverse): RedirectResponse
    {
        $reverse->handle($workspace, $request->user(), $transaction, $request->validated('operation_key'), $request->validated('reason'));

        return back();
    }
}
