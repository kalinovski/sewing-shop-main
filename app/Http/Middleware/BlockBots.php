<?php

namespace App\Http\Middleware;

use App\Services\Spam\BotGuard;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stops form spam without puzzles: a hidden "website" field only bots fill in,
 * a minimum time between showing the form and sending it, and — when keys are
 * configured — Cloudflare Turnstile. Pair with <x-bot-trap /> inside the form.
 */
class BlockBots
{
    public function __construct(private readonly BotGuard $guard) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && ($reason = $this->guard->check($request))) {
            Log::info('Form blocked as likely spam', ['reason' => $reason, 'path' => $request->path(), 'ip' => $request->ip()]);

            throw ValidationException::withMessages([
                'form' => $reason === 'too_fast'
                    ? 'That was very quick! Please check your details and press the button once more.'
                    : 'Sorry, we could not send the form. Please try again.',
            ]);
        }

        return $next($request);
    }
}
