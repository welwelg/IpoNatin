<?php

namespace App\Http\Controllers;

use App\Actions\Finance\SaveTransaction;
use App\Http\Requests\SaveTransactionRequest;
use App\Models\Transaction;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

/** @phpstan-import-type TransactionData from SaveTransaction */
class TransactionController extends Controller
{
    public function store(SaveTransactionRequest $request, Workspace $workspace, SaveTransaction $save): RedirectResponse
    {
        /** @var TransactionData $data */
        $data = $request->validated();
        $save->handle($workspace, $request->user(), $data);

        return back();
    }

    public function update(SaveTransactionRequest $request, Workspace $workspace, Transaction $transaction, SaveTransaction $save): RedirectResponse
    {
        /** @var TransactionData $data */
        $data = $request->validated();
        $save->handle($workspace, $request->user(), $data, $transaction);

        return back();
    }
}
