<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cart and checkout exist only while "Продажа на сайте" is on in the manager. */
class EnsureSalesEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteSetting::salesEnabled()) {
            if ($request->expectsJson()) {
                abort(404);
            }

            return redirect()->route('home');
        }

        return $next($request);
    }
}
