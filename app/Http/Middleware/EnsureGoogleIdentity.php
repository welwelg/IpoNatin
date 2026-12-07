<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGoogleIdentity
{
    public const string SESSION_KEY = 'google_authenticated_user_id';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->hasGoogleIdentity()
            || $request->session()->get(self::SESSION_KEY) !== $user->id) {
            return to_route('google.redirect');
        }

        return $next($request);
    }
}
