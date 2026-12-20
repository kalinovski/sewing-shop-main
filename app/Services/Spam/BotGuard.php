<?php

namespace App\Services\Spam;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class BotGuard
{
    public const HONEYPOT = 'website';

    public const STAMP = '_form_ts';

    /** Encrypted moment the form was shown, so it can't be faked by the client. */
    public function stamp(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    public function turnstileSiteKey(): ?string
    {
        $cfg = config('shop.antispam.turnstile');

        return ! empty($cfg['site_key']) && ! empty($cfg['secret']) ? $cfg['site_key'] : null;
    }

    /** Null when the request looks human, otherwise a short reason for the log. */
    public function check(Request $request): ?string
    {
        if (filled($request->input(self::HONEYPOT))) {
            return 'honeypot';
        }

        try {
            $shownAt = (int) Crypt::decryptString((string) $request->input(self::STAMP));
        } catch (DecryptException) {
            return 'no_stamp';
        }

        if (now()->getTimestamp() - $shownAt < config('shop.antispam.min_seconds', 2)) {
            return 'too_fast';
        }

        if ($this->turnstileSiteKey() && ! $this->turnstilePassed($request)) {
            return 'turnstile';
        }

        return null;
    }

    private function turnstilePassed(Request $request): bool
    {
        $token = (string) $request->input('cf-turnstile-response');
        if ($token === '') {
            return false;
        }

        $response = rescue(fn () => Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => config('shop.antispam.turnstile.secret'),
            'response' => $token,
            'remoteip' => $request->ip(),
        ]), null, false);

        // If Cloudflare can't be reached, don't lock real customers out.
        if (! $response || ! $response->successful()) {
            return true;
        }

        return (bool) $response->json('success');
    }
}
