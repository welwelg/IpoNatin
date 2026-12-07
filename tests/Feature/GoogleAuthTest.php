<?php

use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Foundation\Application;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;

beforeEach(function () {
    config(['services.google' => [
        'client_id' => 'f1-test-client',
        'client_secret' => 'f1-test-secret',
        'redirect' => 'http://localhost/auth/google/callback',
    ]]);
});

test('google redirect uses state and the configured callback', function () {
    $response = $this->get(route('google.redirect'));

    $response->assertRedirectContains('https://accounts.google.com/');
    $response->assertSessionHas('state');
    parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
    expect($query['redirect_uri'])->toBe('http://localhost/auth/google/callback');
    expect($query['scope'])->toContain('email');
    expect($query['prompt'])->toBe('select_account');
});

test('google login is rejected gracefully when credentials are missing', function () {
    config(['services.google.client_id' => null]);

    $this->get(route('google.redirect'))->assertRedirect(route('home'))
        ->assertSessionHasErrors(['google' => 'Google sign-in is not configured yet.']);
    $this->assertGuest();
});

test('a verified google callback creates the correct identity and resumes onboarding', function () {
    Socialite::fake('google', GoogleUser::fake([
        'id' => 'google-subject-one', 'email' => 'Partner@Example.com',
        'name' => 'Partner', 'email_verified' => true,
    ]));

    $response = $this->get(route('google.callback'))->assertRedirect(route('workspaces.index'));
    $user = User::query()->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->google_id)->toBe('google-subject-one');
    expect($user->google_email)->toBe('partner@example.com');
    expect($user->google_verified_at)->not->toBeNull();
    $response->assertSessionHas(EnsureGoogleIdentity::SESSION_KEY, $user->id);
    expect($user->toArray())->not->toHaveKeys(['google_id', 'google_email', 'google_verified_at', 'password']);
});

test('repeat sign in resolves the same google subject without replacing its profile email', function () {
    $user = User::factory()->google()->create(['email' => 'profile@example.com']);
    Socialite::fake('google', GoogleUser::fake([
        'id' => $user->google_id, 'email' => 'new-google@example.com', 'email_verified' => true,
    ]));

    $this->get(route('google.callback'))->assertRedirect(route('workspaces.index'));

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseCount('users', 1);
    expect($user->fresh()->google_email)->toBe('new-google@example.com');
    expect($user->fresh()->email)->toBe('profile@example.com');
});

test('oauth cancellation does not authenticate or create a user', function () {
    $this->get(route('google.callback', ['error' => 'access_denied']))
        ->assertRedirect(route('home'))->assertSessionHasErrors('google');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('invalid oauth state is rejected by the real stateful provider', function () {
    $http = new MockHandler([
        new Response(200, [], json_encode(['access_token' => 'fake-access-token', 'token_type' => 'Bearer'])),
        new Response(200, [], json_encode(['sub' => 'forged-subject', 'email' => 'intruder@example.com', 'email_verified' => true])),
    ]);
    Socialite::extend('google', fn (Application $app): GoogleProvider => (new GoogleProvider(
        $app['request'],
        config('services.google.client_id'),
        config('services.google.client_secret'),
        config('services.google.redirect'),
    ))->setHttpClient(new Client(['handler' => $http])));

    $this->withSession(['state' => 'expected-state'])
        ->get(route('google.callback', ['state' => 'wrong-state', 'code' => 'not-a-real-code']))
        ->assertRedirect(route('home'))->assertSessionHasErrors('google')->assertSessionMissing('state');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
    expect($http->count())->toBe(2);
});

test('provider failures do not authenticate or expose provider details', function () {
    Socialite::fake('google', fn () => throw new RuntimeException('private-provider-detail'));

    $this->get(route('google.callback'))->assertRedirect(route('home'))
        ->assertSessionHasErrors(['google' => 'Google sign-in could not be verified. Please try again.']);

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('an unexpected provider identity type fails closed', function () {
    Socialite::fake('google', (new Laravel\Socialite\One\User)->map(['id' => 'subject', 'email' => 'partner@example.com']));

    $this->get(route('google.callback'))->assertRedirect(route('home'))->assertSessionHasErrors('google');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('unverified or malformed google identities cannot sign in', function (array $attributes) {
    Socialite::fake('google', GoogleUser::fake(array_merge([
        'id' => 'subject', 'email' => 'partner@example.com', 'email_verified' => true,
    ], $attributes)));

    $this->get(route('google.callback'))->assertRedirect(route('home'))->assertSessionHasErrors('google');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
})->with([
    'unverified' => [['email_verified' => false]],
    'missing verification' => [['email_verified' => null]],
    'string verification is not trusted' => [['email_verified' => 'true']],
    'invalid email' => [['email' => 'not-an-email']],
    'missing subject' => [['id' => '']],
]);

test('google does not silently link an existing local account by email', function () {
    $existing = User::factory()->create(['email' => 'partner@example.com']);
    Socialite::fake('google', GoogleUser::fake(['email' => $existing->email, 'email_verified' => true]));

    $this->get(route('google.callback'))->assertRedirect(route('home'))->assertSessionHasErrors('google');

    $this->assertGuest();
    $this->assertDatabaseCount('users', 1);
    expect($existing->fresh()->google_id)->toBeNull();
});

test('a pending invite survives google login and is resumed without accepting on get', function () {
    $token = str_repeat('a', 64);
    $invite = WorkspaceInvitation::factory()->create(['email' => 'partner@example.com', 'token_hash' => hash('sha256', $token)]);
    $this->get(route('workspace-invitations.show', $token))->assertOk()
        ->assertSessionHas(WorkspaceInvitation::SESSION_KEY, $token);
    Socialite::fake('google', GoogleUser::fake(['email' => $invite->email, 'email_verified' => true]));

    $this->get(route('google.callback'))->assertRedirect(route('workspace-invitations.show', $token));

    $this->assertDatabaseCount('workspace_memberships', 0);
    expect($invite->fresh()->accepted_at)->toBeNull();
});

test('an invite expiring during google login does not trap future sign ins', function () {
    $this->freezeTime();
    $token = str_repeat('a', 64);
    $invite = WorkspaceInvitation::factory()->create(['email' => 'partner@example.com', 'token_hash' => hash('sha256', $token)]);
    $this->get(route('workspace-invitations.show', $token))->assertOk();
    $this->travel(24)->hours();
    Socialite::fake('google', GoogleUser::fake(['email' => $invite->email, 'email_verified' => true]));

    $this->get(route('google.callback'))->assertRedirect(route('workspaces.index'))
        ->assertSessionMissing(WorkspaceInvitation::SESSION_KEY);

    $this->assertAuthenticated();
    $this->assertDatabaseCount('workspace_memberships', 0);
});
