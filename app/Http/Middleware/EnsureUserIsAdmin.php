<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('manager/api/*')) {
                return response()->json(['message' => 'Недостаточно прав.'], 403);
            }

            return redirect()->guest('/manager/login');
        }

        return $next($request);
    }
}
