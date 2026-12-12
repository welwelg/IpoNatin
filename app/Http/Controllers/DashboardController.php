<?php

namespace App\Http\Controllers;

use App\Actions\Finance\DashboardOverview;
use App\Http\Requests\DashboardRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(DashboardRequest $request, DashboardOverview $overview): Response|RedirectResponse
    {
        $membership = $request->user()->workspaceMembership;
        if ($membership === null) {
            return to_route('workspaces.create');
        }
        $workspace = $membership->workspace;
        Gate::authorize('view', $workspace);

        return Inertia::render('dashboard', $overview->handle($workspace, $request->validated('month')));
    }
}
