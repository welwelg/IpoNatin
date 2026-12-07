<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateWorkspaceInvitation
{
    /** @return array{token: string, invitation: WorkspaceInvitation} */
    public function handle(Workspace $workspace, User $user, string $email): array
    {
        return DB::transaction(function () use ($workspace, $user, $email): array {
            $locked = Workspace::query()->lockForUpdate()->findOrFail($workspace->id);
            Gate::forUser($user)->authorize('view', $locked);
            $members = $locked->memberships()->with('user')->lockForUpdate()->get();
            $normalizedEmail = Str::lower(trim($email));

            if ($members->count() >= 2) {
                throw ValidationException::withMessages(['email' => 'This workspace already has two members.']);
            }

            if ($members->contains(fn ($membership): bool => $membership->user->google_email === $normalizedEmail)) {
                throw ValidationException::withMessages(['email' => 'Invite your partner using their own Google email.']);
            }

            $locked->invitations()->whereNull('accepted_at')->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            $token = bin2hex(random_bytes(32));
            $invitation = $locked->invitations()->create([
                'invited_by' => $user->id,
                'email' => $normalizedEmail,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addHours(WorkspaceInvitation::LIFETIME_HOURS),
            ]);

            return ['token' => $token, 'invitation' => $invitation];
        }, 3);
    }
}
