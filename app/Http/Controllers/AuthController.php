<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const GENERIC_RESET_STATUS = 'Si un compte membre correspond à cette adresse email, un lien de réinitialisation vient de vous être envoyé.';

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        // Admin accounts can only authenticate through the secret back-office URL.
        if ($user && $user->is_admin) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects. Vérifiez votre email et votre mot de passe.'])
                ->onlyInput('email');
        }

        // Guide Google-only accounts clearly instead of showing a confusing wrong-password error.
        if ($user && ! $user->hasPassword() && $user->hasGoogleLinked()) {
            return back()
                ->withErrors(['email' => 'Ce compte est connecté via Google. Cliquez sur « Continuer avec Google » ci-dessous, ou utilisez « Mot de passe oublié » pour créer un mot de passe.'])
                ->onlyInput('email');
        }

        $attemptEmail = $user?->email ?? $email;

        if (! Auth::attempt(['email' => $attemptEmail, 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Identifiants incorrects. Vérifiez votre email et votre mot de passe.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('member.dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'country' => ['nullable', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'country' => $validated['country'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_admin' => false,
            'role' => 'member',
        ]);

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('member.dashboard'))
            ->with('status', 'Bienvenue dans votre espace membre ! Un email de confirmation vient d’être envoyé à votre adresse.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showVerificationNotice(Request $request): View|RedirectResponse
    {
        if ($request->user()->is_admin || $request->user()->hasVerifiedEmail()) {
            return redirect()->route('member.dashboard');
        }

        return view('auth.verify-email');
    }

    public function verifyEmail(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return redirect()->route('member.dashboard')
            ->with('status', 'Votre adresse email est désormais confirmée ! Toutes les fonctionnalités sont débloquées.');
    }

    public function resendVerificationEmail(Request $request): RedirectResponse
    {
        if ($request->user()->is_admin || $request->user()->hasVerifiedEmail()) {
            return redirect()->route('member.dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'Un nouveau lien de confirmation vient d’être envoyé à votre adresse email.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$validated['email']])->first();

        // Never send member password reset emails for admin accounts (and avoid user enumeration).
        if (! $user || $user->is_admin) {
            return back()->with('status', self::GENERIC_RESET_STATUS);
        }

        PasswordBroker::sendResetLink(['email' => $user->email]);

        return back()->with('status', self::GENERIC_RESET_STATUS);
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => strtolower(trim((string) $request->query('email', ''))),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::query()->whereRaw('LOWER(email) = ?', [$validated['email']])->first();

        if ($user && $user->is_admin) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré.']);
        }

        $status = PasswordBroker::reset(
            [
                'email' => $user?->email ?? $validated['email'],
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $validated['token'],
            ],
            function (User $account, string $password): void {
                $account->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                if (! $account->hasVerifiedEmail()) {
                    $account->markEmailAsVerified();
                }
            }
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Ce lien de réinitialisation est invalide ou a expiré.']);
        }

        return redirect()->route('login')
            ->with('status', 'Votre mot de passe a bien été mis à jour. Vous pouvez maintenant vous connecter.');
    }
}
