<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcceptWorkspaceInvitation
{
    public function handle(User $user, string $token): Workspace
    {
        $invitation = WorkspaceInvitation::findForToken($token);

        return DB::transaction(function () use ($user, $invitation): Workspace {
            $workspace = Workspace::query()->lockForUpdate()->findOrFail($invitation->workspace_id);
            $member = User::query()->lockForUpdate()->findOrFail($user->id);
            $locked = WorkspaceInvitation::query()->lockForUpdate()->findOrFail($invitation->id);

            abort_unless($locked->isAvailable(), 410, 'This invitation is no longer available.');
            abort_unless($member->hasGoogleIdentity() && $member->google_email === $locked->email, 403);

            if (WorkspaceMembership::query()->where('user_id', $member->id)->lockForUpdate()->first() !== null) {
                throw ValidationException::withMessages(['invitation' => 'You already belong to a workspace.']);
            }

            if ($workspace->memberships()->lockForUpdate()->count() >= 2) {
                throw ValidationException::withMessages(['invitation' => 'This workspace already has two members.']);
            }

            $workspace->memberships()->create(['user_id' => $member->id]);
            $locked->accepted_at = now();
            $locked->save();

            return $workspace;
        }, 3);
    }
}
