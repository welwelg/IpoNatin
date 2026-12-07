<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\CreateWorkspace;
use App\Http\Requests\StoreWorkspaceRequest;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        $membership = $request->user()->workspaceMembership;

        return $membership === null
            ? to_route('workspaces.create')
            : to_route('workspaces.show', $membership->workspace_id);
    }

    public function create(Request $request): Response|RedirectResponse
    {
        if ($request->user()->workspaceMembership !== null) {
            return to_route('workspaces.index');
        }

        $token = $request->session()->get(WorkspaceInvitation::SESSION_KEY);

        return Inertia::render('auth/workspace-onboarding', [
            'googleEmail' => $request->user()->google_email,
            'pendingInvitationUrl' => is_string($token) ? route('workspace-invitations.show', $token) : null,
        ]);
    }

    public function store(StoreWorkspaceRequest $request, CreateWorkspace $create): RedirectResponse
    {
        $workspace = $create->handle($request->user(), $request->validated('name'));
        $request->session()->forget(WorkspaceInvitation::SESSION_KEY);

        return to_route('workspaces.show', $workspace);
    }

    public function show(Request $request, Workspace $workspace): Response
    {
        $workspace->load(['memberships.user']);
        $pending = $workspace->invitations()->whereNull('accepted_at')->whereNull('revoked_at')
            ->where('expires_at', '>', now())->latest('id')->first();

        return Inertia::render('workspaces/show', [
            'workspace' => ['id' => $workspace->id, 'name' => $workspace->name],
            'members' => $workspace->memberships->map(fn ($membership): array => [
                'id' => $membership->user_id,
                'name' => $membership->user->name,
                'email' => $membership->user->google_email,
            ])->values(),
            'pendingInvitation' => $pending === null ? null : [
                'email' => $pending->email,
                'expiresAt' => $pending->expires_at->toIso8601String(),
            ],
            'invitationUrl' => $request->session()->get('invitation_url'),
        ]);
    }
}
