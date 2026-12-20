<?php

namespace App\Http\Controllers;

use App\Support\SiteGate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Opens the closed site in this browser until the link's own expiry (12 hours from when it was made). */
class SitePreviewController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless((int) $request->query('v') === SiteGate::version(), 403, 'This link has been withdrawn.');

        $until = (int) $request->query('expires');
        $minutes = max(1, (int) ceil(($until - now()->timestamp) / 60));

        return redirect()->route('home')
            ->withCookie(cookie(SiteGate::COOKIE, SiteGate::version().'|'.$until, $minutes, httpOnly: true, sameSite: 'lax'));
    }
}
