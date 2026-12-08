<?php

namespace App\Http\Controllers;

use App\Actions\Finance\FinanceOverview;
use App\Http\Requests\FinanceHistoryRequest;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FinanceController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $membership = $request->user()->workspaceMembership;

        return $membership === null
            ? to_route('workspaces.create')
            : to_route('finance.show', $membership->workspace_id);
    }

    public function show(FinanceHistoryRequest $request, Workspace $workspace, FinanceOverview $overview): Response
    {
        return Inertia::render('finance/show', $overview->handle($workspace, $request->validated()));
    }
}
