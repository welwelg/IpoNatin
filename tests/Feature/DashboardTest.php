<?php

use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\User;
use App\Models\WorkspaceMembership;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('google authenticated workspace members can visit the financial dashboard', function () {
    $this->withoutVite();
    $membership = WorkspaceMembership::factory()->create();
    $this->actingAs($membership->user)->withSession([EnsureGoogleIdentity::SESSION_KEY => $membership->user_id]);

    $response = $this->get(route('dashboard'));
    $response->assertOk()->assertInertia(fn (Assert $page) => $page->component('dashboard')->where('workspace.id', $membership->workspace_id));
});

test('dashboard requires a google session and sends users without membership to onboarding', function () {
    $user = User::factory()->google()->create();
    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('google.redirect'));
    $this->withSession([EnsureGoogleIdentity::SESSION_KEY => $user->id])->get(route('dashboard'))->assertRedirect(route('workspaces.create'));
});
