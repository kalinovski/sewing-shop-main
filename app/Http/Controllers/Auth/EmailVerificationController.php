<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\Newsletter;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Soft" email confirmation: customers can browse and buy straight away; the
 * account shows a reminder until the link in the email is pressed. Routes
 * that truly need a confirmed address can use the `verified` middleware.
 */
class EmailVerificationController extends Controller
{
    /** "We sent you an email" page, with resend and fix-the-address options. */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('account.index'));
        }

        return view('auth.verify-email', [
            'continueUrl' => session('url.intended', route('home')),
        ]);
    }

    /**
     * The link from the email. Signed and time-limited, so it may be opened on
     * another device: a signed-out visitor is signed in to that account.
     */
    public function verify(Request $request, Newsletter $newsletter, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);

        if (! $request->hasValidSignature() || ! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->expired();
        }

        $current = $request->user();

        // Already confirmed (link pressed twice): the link no longer signs anyone in.
        if ($user->hasVerifiedEmail()) {
            return $current
                ? redirect()->route('account.index')->with('status', __('Your email is already confirmed.'))
                : redirect()->route('login')->with('status', __('Your email is already confirmed. Please sign in.'));
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        // A newsletter sign-up waiting on this same address is proven by this click too.
        $pending = $newsletter->forUser($user);
        if ($pending?->status === NewsletterSubscriber::PENDING) {
            $newsletter->confirm($pending);
        }

        if (! $current) {
            Auth::login($user, true);
            $request->session()->regenerate();
        } elseif ($current->isNot($user)) {
            return redirect()->route('home')
                ->with('status', __('Thank you! The email address :email is now confirmed.', ['email' => $user->email]));
        }

        return redirect()->intended(route('account.index'))
            ->with('status', __('Thank you, your email is confirmed!'));
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('account.index');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', __('We have sent the email again to :email. It can take a minute or two to arrive.', ['email' => $request->user()->email]));
    }

    /** Typo in the address at sign-up: fix it here and get a fresh email. */
    public function changeEmail(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('account.settings');
        }

        $data = $request->validateWithBag('changeEmail', [
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'email.unique' => __('Another account already uses this email.'),
        ]);

        $user->forceFill(['email' => Str::lower($data['email']), 'email_verified_at' => null])->save();
        $user->sendEmailVerificationNotification();

        return redirect()->route('verification.notice')
            ->with('status', __('Address changed. We have sent a new email to :email.', ['email' => $user->email]));
    }

    private function expired(): RedirectResponse
    {
        return redirect()->route(Auth::check() ? 'verification.notice' : 'login')
            ->with('status', __('This confirmation link is out of date. Please sign in and press “Send the email again”.'));
    }
}
