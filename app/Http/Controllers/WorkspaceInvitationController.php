<?php

namespace App\Http\Controllers;

use App\Actions\Workspaces\AcceptWorkspaceInvitation;
use App\Actions\Workspaces\CreateWorkspaceInvitation;
use App\Http\Middleware\EnsureGoogleIdentity;
use App\Http\Requests\StoreWorkspaceInvitationRequest;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class WorkspaceInvitationController extends Controller
{
    public function store(StoreWorkspaceInvitationRequest $request, Workspace $workspace, CreateWorkspaceInvitation $create): RedirectResponse
    {
        $created = $create->handle($workspace, $request->user(), $request->validated('email'));

        return to_route('workspaces.show', $workspace)->with('invitation_url',
            route('workspace-invitations.show', $created['token']));
    }

    public function show(Request $request, string $token): Response
    {
        $invitation = WorkspaceInvitation::findForToken($token);
        if (! $invitation->isAvailable()) {
            if ($request->session()->get(WorkspaceInvitation::SESSION_KEY) === $token) {
                $request->session()->forget(WorkspaceInvitation::SESSION_KEY);
            }
            abort(410, 'This invitation is no longer available.');
        }
        $request->session()->put(WorkspaceInvitation::SESSION_KEY, $token);
        $user = $request->user();
        $canAccept = $user !== null && $user->hasGoogleIdentity()
            && $request->session()->get(EnsureGoogleIdentity::SESSION_KEY) === $user->id
            && $user->google_email === $invitation->email;

        $response = Inertia::render('auth/workspace-invitation', [
            'token' => $token,
            'canAccept' => $canAccept,
            'workspaceName' => $canAccept ? $invitation->workspace->name : null,
        ])->toResponse($request);
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    public function accept(Request $request, string $token, AcceptWorkspaceInvitation $accept): RedirectResponse
    {
        $workspace = $accept->handle($request->user(), $token);
        $request->session()->forget(WorkspaceInvitation::SESSION_KEY);

        return to_route('workspaces.show', $workspace);
    }
}
