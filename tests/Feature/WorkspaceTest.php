<?php

use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceMembership;
use Illuminate\Support\Facades\Gate;
use Inertia\Testing\AssertableInertia as Assert;

test('workspace endpoints require authentication', function () {
    $this->get(route('workspaces.create'))->assertRedirect(route('login'));
    $this->post(route('workspaces.store'), ['name' => 'Shared'])->assertRedirect(route('login'));
    $this->assertDatabaseCount('workspaces', 0);
});

test('password authentication cannot stand in for a google sign in', function () {
    $user = User::factory()->google()->create();

    $this->actingAs($user)->get(route('workspaces.create'))->assertRedirect(route('google.redirect'));
    $this->actingAs($user)->post(route('workspaces.store'), ['name' => 'Shared'])->assertRedirect(route('google.redirect'));

    $this->assertDatabaseCount('workspaces', 0);
});

test('google onboarding renders the verified email and pending invitation', function () {
    $user = User::factory()->google()->create();
    $token = str_repeat('a', 64);

    $this->actingAs($user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id, 'workspace_invitation_token' => $token])
        ->get(route('workspaces.create'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/workspace-onboarding')->where('googleEmail', $user->google_email)
        ->where('pendingInvitationUrl', route('workspace-invitations.show', $token)));
});

test('a google user creates one workspace and their equal membership atomically', function () {
    $user = User::factory()->google()->create();
    $this->actingAs($user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id])
        ->post(route('workspaces.store'), ['name' => '  Our budget  ', 'user_id' => 999, 'owner_id' => 999])
        ->assertRedirect(route('workspaces.show', Workspace::query()->sole()));

    $this->assertDatabaseHas('workspaces', ['name' => 'Our budget']);
    $this->assertDatabaseHas('workspace_memberships', ['user_id' => $user->id]);
    $this->assertDatabaseCount('workspace_memberships', 1);
});

test('invalid workspace names cannot create records', function (mixed $name, string $message) {
    $user = User::factory()->google()->create();

    $this->actingAs($user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id])
        ->post(route('workspaces.store'), ['name' => $name])->assertSessionHasErrors(['name' => $message]);

    $this->assertDatabaseCount('workspaces', 0);
    $this->assertDatabaseCount('workspace_memberships', 0);
})->with([
    'empty' => ['', 'The name field is required.'],
    'too long' => [str_repeat('x', 101), 'The name field must not be greater than 100 characters.'],
    'not text' => [123, 'The name field must be a string.'],
]);

test('a member cannot create a second workspace and is routed to the existing one', function () {
    $membership = WorkspaceMembership::factory()->create();
    $user = $membership->user;
    $this->actingAs($user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id]);

    $this->post(route('workspaces.store'), ['name' => 'Another'])->assertSessionHasErrors('name');
    $this->get(route('workspaces.create'))->assertRedirect(route('workspaces.index'));
    $this->get(route('workspaces.index'))->assertRedirect(route('workspaces.show', $membership->workspace_id));
    $this->assertDatabaseCount('workspaces', 1);
});

test('both members have the same policy and workspace view access while outsiders do not', function () {
    $workspace = Workspace::factory()->create();
    $memberships = WorkspaceMembership::factory()->count(2)->for($workspace)->create();
    $outsider = User::factory()->google()->create();

    foreach ($memberships as $membership) {
        expect(Gate::forUser($membership->user)->allows('view', $workspace))->toBeTrue();
        $this->actingAs($membership->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $membership->user_id])
            ->get(route('workspaces.show', $workspace))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('workspaces/show')->where('workspace.id', $workspace->id)->has('members', 2));
    }

    expect(Gate::forUser($outsider)->allows('view', $workspace))->toBeFalse();
    $this->actingAs($outsider)->withSession([EnsureGoogleIdentity::SESSION_KEY => $outsider->id])
        ->get(route('workspaces.show', $workspace))->assertNotFound();
    $this->post(route('workspaces.invitations.store', $workspace), ['email' => 'partner@example.com'])->assertNotFound();
    $this->assertDatabaseCount('workspace_invitations', 0);
});
