<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route('login')->withErrors([
                'email' => __('Unable to authenticate with Google. Please try again.'),
            ]);
        }

        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());

        if ($googleId === '' || $email === '') {
            return redirect()->route('login')->withErrors([
                'email' => __('Your Google account did not provide an email address.'),
            ]);
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if ($user === null) {
            $emailVerified = $googleUser instanceof SocialiteUser
                && (($googleUser->user['email_verified'] ?? false) === true);

            if (! $emailVerified) {
                return redirect()->route('login')->withErrors([
                    'email' => __('Your Google email address must be verified before signing in.'),
                ]);
            }

            $existing = User::query()->where('email', $email)->first();

            if ($existing !== null) {
                if ($existing->google_id !== null && $existing->google_id !== $googleId) {
                    return redirect()->route('login')->withErrors([
                        'email' => __('This email is already linked to a different Google account.'),
                    ]);
                }

                // Link Google account to existing profile matching verified email
                $existing->forceFill([
                    'google_id' => $googleId,
                    'avatar' => $existing->avatar ?: $googleUser->getAvatar(),
                    'email_verified_at' => $existing->email_verified_at ?? now(),
                ])->save();

                $user = $existing;
            } else {
                $user = User::create([
                    'name' => $googleUser->getName() ?: Str::before($email, '@'),
                    'email' => $email,
                    'avatar' => $googleUser->getAvatar(),
                    'google_id' => $googleId,
                    'password' => null,
                ]);

                $user->forceFill(['email_verified_at' => now()])->save();
            }
        }

        Auth::login($user, remember: true);
        request()->session()->regenerate();

        if (blank($user->username)) {
            return redirect()->route('complete-profile');
        }

        return redirect()->intended(route('dashboard'));
    }
}
