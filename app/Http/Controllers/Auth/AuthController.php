<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Customer sign-in, registration and password reset for the storefront.
 * (The manager has its own JSON login in Manager\AuthController.)
 */
class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['forCheckout' => $this->goingToCheckout()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($credentials['email'])).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $minutes = (int) ceil(RateLimiter::availableIn($throttleKey) / 60);
            throw ValidationException::withMessages([
                'email' => __('Too many attempts. Please try again in :minutes minute(s).', ['minutes' => $minutes]),
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => __('The email or password is not correct.'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return redirect()->intended(route('account.index'));
    }

    public function showRegister(): View
    {
        return view('auth.register', ['forCheckout' => $this->goingToCheckout()]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'email.unique' => __('An account with this email already exists. Try signing in instead.'),
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
            'is_admin' => false,
            // Emails in the language they signed up in; changeable in account settings.
            'locale' => app()->getLocale(),
        ]);

        event(new Registered($user)); // sends the "confirm your email" letter
        Auth::login($user, true);
        $request->session()->regenerate();

        // On the way to checkout, don't stop the purchase: the reminder waits in the account.
        if ($this->goingToCheckout()) {
            return redirect()->intended(route('account.index'))
                ->with('status', __('Welcome, :name! We have also sent you an email to confirm your address.', ['name' => $user->name]));
        }

        return redirect()->route('verification.notice');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Same answer whether or not the email exists, so accounts can't be guessed.
        return back()->with('status', __('If an account exists for this email, we have sent a link to reset the password. Please check your inbox.'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __('This reset link is invalid or has expired. Please request a new one.'),
            ]);
        }

        return redirect()->route('login')->with('status', __('Your password has been changed. You can sign in now.'));
    }

    private function goingToCheckout(): bool
    {
        return str_contains((string) session('url.intended'), '/checkout');
    }
}
