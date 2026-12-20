<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Services\Newsletter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    /** Where on the site a sign-up came from (kept for the manager's list). */
    public const SOURCES = ['footer', 'blog', 'article', 'free-patterns', 'home', 'account'];

    public function __construct(private readonly Newsletter $newsletter) {}

    public function subscribe(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'source' => ['nullable', 'string', 'in:'.implode(',', self::SOURCES)],
        ], [
            'email.required' => __('Please type your email address.'),
            'email.email' => __('This does not look like an email address. Please check it.'),
        ]);

        $state = $this->newsletter->subscribe($data['email'], $data['source'] ?? null, $request->ip(), $request->user());
        $email = e(mb_strtolower(trim($data['email'])));

        $message = match (true) {
            $state === 'active' && $request->user()?->email === mb_strtolower(trim($data['email'])) => __('You are subscribed! Your free pattern is on its way to your inbox.'),
            $state === 'active' => __('This address is already on our list — thank you!'),
            default => __('Almost done! We have sent a letter to <b>:email</b>. Please press the button in it to confirm.', ['email' => $email]),
        };

        if ($request->expectsJson()) {
            return response()->json(['state' => $state, 'message' => $message]);
        }

        return back()->with('newsletter', ['source' => $data['source'] ?? null, 'message' => $message]);
    }

    public function confirm(string $token): View
    {
        $subscriber = $this->find($token);
        if (! $subscriber) {
            return $this->invalid();
        }

        $this->newsletter->confirm($subscriber);

        return view('newsletter.page', ['state' => 'confirmed', 'subscriber' => $subscriber]);
    }

    /** Ask first: mail scanners open links, and a GET must not unsubscribe anyone. */
    public function showUnsubscribe(string $token): View
    {
        $subscriber = $this->find($token);
        if (! $subscriber) {
            return $this->invalid();
        }

        return view('newsletter.page', [
            'state' => $subscriber->isActive() ? 'ask' : 'unsubscribed',
            'subscriber' => $subscriber,
        ]);
    }

    /** Also the RFC 8058 one-click target (List-Unsubscribe-Post), hence no CSRF. */
    public function unsubscribe(Request $request, string $token): View|Response
    {
        $subscriber = $this->find($token);

        if ($request->input('List-Unsubscribe') === 'One-Click') {
            $subscriber?->unsubscribe();

            return response('Unsubscribed', 200);
        }

        if (! $subscriber) {
            return $this->invalid();
        }

        $subscriber->unsubscribe();

        return view('newsletter.page', ['state' => 'unsubscribed', 'subscriber' => $subscriber]);
    }

    /** "Changed my mind" on the unsubscribed page: the token proves the inbox. */
    public function resubscribe(string $token): View
    {
        $subscriber = $this->find($token);
        if (! $subscriber) {
            return $this->invalid();
        }

        $subscriber->activate();

        return view('newsletter.page', ['state' => 'resubscribed', 'subscriber' => $subscriber]);
    }

    private function find(string $token): ?NewsletterSubscriber
    {
        return strlen($token) === 48
            ? NewsletterSubscriber::query()->where('token', $token)->first()
            : null;
    }

    private function invalid(): View
    {
        return view('newsletter.page', ['state' => 'invalid', 'subscriber' => null]);
    }
}
