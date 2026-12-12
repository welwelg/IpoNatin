<?php

namespace App\Actions\Workspaces;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateWorkspace
{
    public function handle(User $user, string $name): Workspace
    {
        return DB::transaction(function () use ($user, $name): Workspace {
            $member = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($member->hasGoogleIdentity(), 403);

            if (WorkspaceMembership::query()->where('user_id', $member->id)->lockForUpdate()->first() !== null) {
                throw ValidationException::withMessages(['name' => 'You already belong to a workspace.']);
            }

            $workspace = Workspace::query()->create(['name' => $name]);
            $workspace->forceFill(['savings_version' => 2])->save();
            $workspace->memberships()->create(['user_id' => $member->id]);

            return $workspace;
        }, 3);
    }
}
