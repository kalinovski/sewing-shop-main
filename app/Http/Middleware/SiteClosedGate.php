<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use App\Support\SiteGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** While the site is closed in the manager, everyone without a preview link gets the coming-soon page. */
class SiteClosedGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SiteGate::allows($request)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Coming soon.'], 503);
        }

        $shops = Shop::query()->where('kind', 'store')->where('is_active', true)->whereNotNull('homepage_url')
            ->orderBy('sort_order')->get(['name', 'tagline', 'color', 'homepage_url']);

        return response()->view('coming-soon', ['shops' => $shops], 503)
            ->header('Retry-After', '86400')
            ->header('X-Robots-Tag', 'noindex');
    }
}
