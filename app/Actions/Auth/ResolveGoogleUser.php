<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as GoogleUser;

class ResolveGoogleUser
{
    public function handle(GoogleUser $identity): User
    {
        $email = Str::lower(trim((string) $identity->getEmail()));
        $subject = (string) $identity->getId();

        if (($identity->getRaw()['email_verified'] ?? false) !== true
            || $subject === '' || strlen($subject) > 255
            || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw ValidationException::withMessages([
                'google' => 'Google must provide a verified email address. Please try again with a verified Google account.',
            ]);
        }

        return DB::transaction(function () use ($identity, $email, $subject): User {
            $user = User::query()->where('google_id', $subject)->lockForUpdate()->first();

            if ($user === null) {
                if (User::query()->whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw ValidationException::withMessages([
                        'google' => 'This email already belongs to an account. Automatic account linking is not enabled.',
                    ]);
                }

                $user = new User([
                    'name' => Str::limit(trim((string) $identity->getName()) ?: $email, 255, ''),
                    'email' => $email,
                    'password' => Str::password(64),
                ]);
                $user->google_id = $subject;
                $user->email_verified_at = now();
            }

            $user->google_email = $email;
            $user->google_verified_at = now();
            $user->save();

            return $user;
        }, 3);
    }
}
