<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\ResolveGoogleUser;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureGoogleIdentity;
use App\Models\WorkspaceInvitation;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use Laravel\Socialite\Two\User as GoogleUser;
use Symfony\Component\HttpFoundation\RedirectResponse as OAuthRedirectResponse;

class GoogleAuthController extends Controller
{
    public function redirect(): OAuthRedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret') || ! config('services.google.redirect')) {
            return to_route('home')->withErrors(['google' => 'Google sign-in is not configured yet.']);
        }

        $provider = Socialite::driver('google');
        if ($provider instanceof GoogleProvider) {
            $provider->with(['prompt' => 'select_account']);
        }

        return $provider->redirect();
    }

    public function callback(Request $request, ResolveGoogleUser $resolve): RedirectResponse
    {
        if ($request->has('error')) {
            return to_route('home')->withErrors(['google' => 'Google sign-in was cancelled. You can try again.']);
        }

        try {
            $identity = Socialite::driver('google')->user();
        } catch (Exception) {
            return to_route('home')->withErrors(['google' => 'Google sign-in could not be verified. Please try again.']);
        }

        if (! $identity instanceof GoogleUser) {
            return to_route('home')->withErrors(['google' => 'Google sign-in could not be verified. Please try again.']);
        }

        try {
            $user = $resolve->handle($identity);
        } catch (ValidationException $exception) {
            return to_route('home')->withErrors($exception->errors());
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(EnsureGoogleIdentity::SESSION_KEY, $user->id);
        $pendingToken = $request->session()->get(WorkspaceInvitation::SESSION_KEY);

        if (is_string($pendingToken)) {
            $invitation = WorkspaceInvitation::query()->where('token_hash', hash('sha256', $pendingToken))->first();
            if ($invitation?->isAvailable()) {
                return to_route('workspace-invitations.show', ['token' => $pendingToken]);
            }
            $request->session()->forget(WorkspaceInvitation::SESSION_KEY);
        }

        return to_route('workspaces.index');
    }
}
