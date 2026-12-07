<?php

use App\Actions\Workspaces\AcceptWorkspaceInvitation;
use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Models\WorkspaceMembership;
use Inertia\Testing\AssertableInertia as Assert;

test('a member creates an email bound invite that stores a hash and expires in 24 hours', function () {
    $this->freezeTime();
    $member = WorkspaceMembership::factory()->create();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id])
        ->post(route('workspaces.invitations.store', $member->workspace_id), ['email' => ' Partner@Example.com '])
        ->assertRedirect(route('workspaces.show', $member->workspace_id))->assertSessionHas('invitation_url');

    $invite = WorkspaceInvitation::query()->sole();
    $token = basename(session('invitation_url'));
    expect($token)->toHaveLength(64);
    expect($invite->token_hash)->toBe(hash('sha256', $token));
    expect($invite->email)->toBe('partner@example.com');
    expect($invite->expires_at->getTimestamp())->toBe(now()->addDay()->getTimestamp());
    expect($invite->toArray())->not->toHaveKey('token_hash');
});

test('a replacement invitation revokes the previous unused link', function () {
    $member = WorkspaceMembership::factory()->create();
    $old = WorkspaceInvitation::factory()->for($member->workspace)->create(['invited_by' => $member->user_id]);

    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id])
        ->post(route('workspaces.invitations.store', $member->workspace_id), ['email' => 'partner@example.com'])
        ->assertSessionHasNoErrors();

    expect($old->fresh()->revoked_at)->not->toBeNull();
    $this->assertDatabaseCount('workspace_invitations', 2);
});

test('invitation payloads cannot select another workspace or inviter', function () {
    $member = WorkspaceMembership::factory()->create();
    $otherWorkspace = Workspace::factory()->create();
    $outsider = User::factory()->google()->create();

    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id])
        ->post(route('workspaces.invitations.store', $member->workspace_id), [
            'email' => 'partner@example.com', 'workspace_id' => $otherWorkspace->id, 'invited_by' => $outsider->id,
        ])->assertSessionHasNoErrors();

    $this->assertDatabaseHas('workspace_invitations', ['workspace_id' => $member->workspace_id, 'invited_by' => $member->user_id]);
    $this->assertDatabaseMissing('workspace_invitations', ['workspace_id' => $otherWorkspace->id]);
});

test('invalid partner emails cannot issue links', function (mixed $email, string $message) {
    $member = WorkspaceMembership::factory()->create();

    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id])
        ->post(route('workspaces.invitations.store', $member->workspace_id), ['email' => $email])
        ->assertSessionHasErrors(['email' => $message]);

    $this->assertDatabaseCount('workspace_invitations', 0);
})->with([
    'empty' => ['', 'The email field is required.'],
    'invalid' => ['not-an-email', 'The email field must be a valid email address.'],
]);

test('a member cannot invite themselves or create another invitation when the workspace is full', function () {
    $member = WorkspaceMembership::factory()->create();
    $this->actingAs($member->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $member->user_id]);
    $this->post(route('workspaces.invitations.store', $member->workspace_id), ['email' => $member->user->google_email])
        ->assertSessionHasErrors('email');
    WorkspaceMembership::factory()->for($member->workspace)->create();

    $this->post(route('workspaces.invitations.store', $member->workspace_id), ['email' => 'another@example.com'])
        ->assertSessionHasErrors('email');
    $this->assertDatabaseCount('workspace_invitations', 0);
});

test('the invited google identity accepts once and receives the same workspace access', function () {
    $this->freezeTime();
    $member = WorkspaceMembership::factory()->create();
    $partner = User::factory()->google()->create();
    $token = str_repeat('a', 64);
    $invite = WorkspaceInvitation::factory()->for($member->workspace)->create([
        'invited_by' => $member->user_id, 'email' => $partner->google_email, 'token_hash' => hash('sha256', $token),
    ]);

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->post(route('workspace-invitations.accept', $token))->assertRedirect(route('workspaces.show', $member->workspace_id));

    $this->assertDatabaseHas('workspace_memberships', ['workspace_id' => $member->workspace_id, 'user_id' => $partner->id]);
    expect($invite->fresh()->accepted_at)->not->toBeNull();
    $this->get(route('workspaces.show', $member->workspace_id))->assertOk();
    $this->post(route('workspace-invitations.accept', $token))->assertGone();
    $this->assertDatabaseCount('workspace_memberships', 2);
});

test('wrong or profile edited emails cannot accept or read private invitation details', function () {
    $partner = User::factory()->google()->create(['email' => 'actual@example.com']);
    $partner->update(['email' => 'invited@example.com']);
    $token = str_repeat('a', 64);
    $invite = WorkspaceInvitation::factory()->create(['email' => 'invited@example.com', 'token_hash' => hash('sha256', $token)]);

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->get(route('workspace-invitations.show', $token))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('canAccept', false)->where('workspaceName', null));
    $this->post(route('workspace-invitations.accept', $token))->assertForbidden();

    $this->assertDatabaseCount('workspace_memberships', 0);
    expect($invite->fresh()->accepted_at)->toBeNull();
});

test('expired used revoked and exactly expired invitations cannot add a member', function (string $state) {
    $this->freezeTime();
    $partner = User::factory()->google()->create();
    $token = str_repeat('a', 64);
    $factory = WorkspaceInvitation::factory();
    $factory = match ($state) {
        'expired' => $factory->expired(),
        'used' => $factory->accepted(),
        'revoked' => $factory->revoked(),
        default => $factory->state(['expires_at' => now()]),
    };
    $invite = $factory->create(['email' => $partner->google_email, 'token_hash' => hash('sha256', $token)]);

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->post(route('workspace-invitations.accept', $token))->assertGone();

    $this->assertDatabaseCount('workspace_memberships', 0);
    expect($invite->fresh()->accepted_at)->toEqual($invite->accepted_at);
})->with(['expired', 'used', 'revoked', 'expiry boundary']);

test('unknown invitations and unauthenticated requests cannot change membership', function () {
    $token = str_repeat('b', 64);
    $this->post(route('workspace-invitations.accept', $token))->assertRedirect(route('login'));
    $partner = User::factory()->google()->create();

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->post(route('workspace-invitations.accept', $token))->assertNotFound();
    $this->assertDatabaseCount('workspace_memberships', 0);
});

test('a user without a verified google identity cannot accept an invite', function () {
    $partner = User::factory()->create();
    $token = str_repeat('c', 64);
    $invite = WorkspaceInvitation::factory()->create(['email' => $partner->email, 'token_hash' => hash('sha256', $token)]);

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->post(route('workspace-invitations.accept', $token))->assertRedirect(route('google.redirect'));
    $this->assertDatabaseCount('workspace_memberships', 0);
    expect($invite->fresh()->accepted_at)->toBeNull();
});

test('a full workspace or already joined user leaves the invitation unconsumed', function (bool $full) {
    $workspace = Workspace::factory()->create();
    WorkspaceMembership::factory()->count($full ? 2 : 1)->for($workspace)->create();
    $partner = User::factory()->google()->create();
    if (! $full) {
        WorkspaceMembership::factory()->for($partner)->create();
    }
    $token = str_repeat('d', 64);
    $invite = WorkspaceInvitation::factory()->for($workspace)->create(['email' => $partner->google_email, 'token_hash' => hash('sha256', $token)]);

    $this->actingAs($partner)->withSession([EnsureGoogleIdentity::SESSION_KEY => $partner->id])
        ->post(route('workspace-invitations.accept', $token))->assertSessionHasErrors('invitation');

    expect($invite->fresh()->accepted_at)->toBeNull();
    expect($workspace->memberships()->count())->toBe($full ? 2 : 1);
})->with(['full workspace' => true, 'already joined elsewhere' => false]);

test('membership insertion failure rolls back invitation consumption', function () {
    $partner = User::factory()->google()->create();
    $token = str_repeat('e', 64);
    $invite = WorkspaceInvitation::factory()->create(['email' => $partner->google_email, 'token_hash' => hash('sha256', $token)]);
    WorkspaceMembership::created(fn () => throw new RuntimeException('simulated failure'));

    try {
        expect(fn () => app(AcceptWorkspaceInvitation::class)->handle($partner, $token))
            ->toThrow(RuntimeException::class, 'simulated failure');
    } finally {
        WorkspaceMembership::flushEventListeners();
    }

    $this->assertDatabaseCount('workspace_memberships', 0);
    expect($invite->fresh()->accepted_at)->toBeNull();
});
