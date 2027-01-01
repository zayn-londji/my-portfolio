<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! self::isConfigured()) {
            $route = Auth::check() ? 'member.profile' : 'login';

            return redirect()->route($route)->withErrors([
                'google' => 'La connexion Google n’est pas encore activée (ajoutez GOOGLE_CLIENT_ID et GOOGLE_CLIENT_SECRET dans .env).',
            ]);
        }

        if (Auth::check()) {
            if ($request->user()->is_admin) {
                return redirect()->route('member.profile')->withErrors([
                    'google' => 'La connexion Google n’est pas autorisée sur les comptes administrateurs.',
                ]);
            }

            $request->session()->put('google_auth_intent', 'link');
        } else {
            $request->session()->put('google_auth_intent', 'login');
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        $intent = (string) $request->session()->pull('google_auth_intent', 'login');
        $isLinking = $intent === 'link' && Auth::check();
        $fallbackRoute = $isLinking ? 'member.profile' : 'login';

        if (! self::isConfigured()) {
            return redirect()->route($fallbackRoute)->withErrors([
                'google' => 'La connexion Google n’est pas encore activée.',
            ]);
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()->route($fallbackRoute)->withErrors([
                'google' => 'La connexion avec Google a été annulée ou a expiré. Veuillez réessayer.',
            ]);
        }

        $googleId = trim((string) $googleUser->getId());
        $email = strtolower(trim((string) $googleUser->getEmail()));
        $raw = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $emailVerified = (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? false);
        $avatarUrl = $googleUser->getAvatar() ?: null;

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            return redirect()->route($fallbackRoute)->withErrors([
                'google' => 'Votre compte Google doit disposer d’une adresse email vérifiée.',
            ]);
        }

        // Branch 1: authenticated member linking Google from profile.
        if ($isLinking) {
            return $this->handleLinkCallback($request->user(), $googleId, $email, $avatarUrl);
        }

        // Branch 2: guest sign-in / registration.
        return $this->handleLoginCallback($request, $googleId, $email, $googleUser->getName(), $avatarUrl);
    }

    public function unlink(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->hasGoogleLinked()) {
            return back();
        }

        if (! $user->hasPassword()) {
            return back()->withErrors([
                'google' => 'Définissez d’abord un mot de passe avant de dissocier Google afin de ne pas perdre l’accès à votre compte.',
            ]);
        }

        $user->forceFill([
            'google_id' => null,
            'google_linked_at' => null,
        ])->save();

        return back()->with('status', 'Votre compte Google a bien été dissocié.');
    }

    private function handleLinkCallback(
        User $currentUser,
        string $googleId,
        string $email,
        ?string $avatarUrl
    ): RedirectResponse {
        if ($currentUser->is_admin) {
            return redirect()->route('member.profile')->withErrors([
                'google' => 'La connexion Google n’est pas autorisée sur les comptes administrateurs.',
            ]);
        }

        $alreadyLinkedElsewhere = User::query()
            ->where('google_id', $googleId)
            ->where('id', '!=', $currentUser->id)
            ->exists();

        if ($alreadyLinkedElsewhere) {
            return redirect()->route('member.profile')->withErrors([
                'google' => 'Ce compte Google est déjà associé à un autre compte membre.',
            ]);
        }

        $sameEmail = $email === strtolower($currentUser->email);
        if (! $sameEmail && User::query()->whereRaw('LOWER(email) = ?', [$email])->where('id', '!=', $currentUser->id)->exists()) {
            return redirect()->route('member.profile')->withErrors([
                'google' => 'Cet email Google appartient déjà à un autre compte existant.',
            ]);
        }

        $currentUser->forceFill([
            'google_id' => $googleId,
            'google_linked_at' => now(),
            'avatar_url' => $avatarUrl ?: $currentUser->avatar_url,
        ])->save();

        if ($sameEmail && ! $currentUser->hasVerifiedEmail()) {
            $currentUser->markEmailAsVerified();
        }

        return redirect()->route('member.profile')
            ->with('status', 'Votre compte Google est désormais lié à votre espace membre.');
    }

    private function handleLoginCallback(
        Request $request,
        string $googleId,
        string $email,
        ?string $name,
        ?string $avatarUrl
    ): RedirectResponse {
        // 1. Existing account matched by google_id.
        $user = User::query()->where('google_id', $googleId)->first();
        if ($user) {
            if ($user->is_admin) {
                return redirect()->route('login')->withErrors([
                    'google' => 'Impossible de vous connecter avec ce compte via Google. Utilisez votre accès habituel.',
                ]);
            }

            $user->forceFill([
                'avatar_url' => $avatarUrl ?: $user->avatar_url,
            ])->save();

            if (! $user->hasVerifiedEmail() && $email === strtolower($user->email)) {
                $user->markEmailAsVerified();
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('member.dashboard'));
        }

        // 2. Existing account matched by verified email (safe linking).
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user) {
            if ($user->is_admin) {
                return redirect()->route('login')->withErrors([
                    'google' => 'Impossible de vous connecter avec ce compte via Google. Utilisez votre accès habituel.',
                ]);
            }

            if (filled($user->google_id) && $user->google_id !== $googleId) {
                return redirect()->route('login')->withErrors([
                    'google' => 'Un autre compte Google est déjà associé à cette adresse email.',
                ]);
            }

            if ($user->hasVerifiedEmail()) {
                // Keep the existing verified password intact so both methods keep working.
                $user->forceFill([
                    'google_id' => $googleId,
                    'google_linked_at' => now(),
                    'avatar_url' => $avatarUrl ?: $user->avatar_url,
                ])->save();

                $flash = 'Votre compte Google a été automatiquement lié à votre compte existant.';
            } else {
                // Prevent pre-hijacking: invalidate any unverified password and existing sessions.
                $user->forceFill([
                    'google_id' => $googleId,
                    'google_linked_at' => now(),
                    'avatar_url' => $avatarUrl ?: $user->avatar_url,
                    'password' => null,
                    'remember_token' => Str::random(60),
                    'email_verified_at' => now(),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                }

                $flash = 'Votre compte a été vérifié et lié à Google. Vous pouvez définir un mot de passe à tout moment dans votre profil.';
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('member.dashboard'))->with('status', $flash);
        }

        // 3. Brand new member account created from Google.
        $user = User::create([
            'name' => trim((string) ($name ?: Str::before($email, '@'))),
            'email' => $email,
            'google_id' => $googleId,
            'avatar_url' => $avatarUrl,
            'google_linked_at' => now(),
            'password' => null,
            'is_admin' => false,
            'role' => 'member',
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('member.dashboard'))
            ->with('status', 'Bienvenue ! Votre espace membre a été créé avec Google.');
    }
}
