<?php

namespace App\Http\Controllers;

use App\Actions\Finance\SaveBudget;
use App\Http\Requests\SaveBudgetRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;

class BudgetController extends Controller
{
    public function store(SaveBudgetRequest $request, Workspace $workspace, SaveBudget $save): RedirectResponse
    {
        $save->handle($workspace, $request->user(), $request->integer('category_id'), $request->validated('month'), (string) $request->validated('limit'));

        return back();
    }
}
