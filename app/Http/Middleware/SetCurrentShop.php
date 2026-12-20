<?php

namespace App\Http\Middleware;

use App\Models\Shop;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentShop
{
    public const SESSION_KEY = 'selected_shop';

    public function handle(Request $request, Closure $next): Response
    {
        $routeShop = $request->route('shop');
        $shop = null;

        if ($routeShop instanceof Shop) {
            $shop = $routeShop->is_active ? $routeShop : null;
            if (! $shop) {
                abort(404);
            }
        } elseif (is_string($routeShop) && $routeShop !== '') {
            $shop = Shop::query()->active()->where('code', $routeShop)->first();
            if (! $shop) {
                abort(404);
            }
        } else {
            $sessionCode = $request->session()->get(self::SESSION_KEY);
            $shop = $sessionCode
                ? Shop::query()->active()->where('code', $sessionCode)->first()
                : null;
        }

        if (! $shop) {
            $shop = Shop::query()->active()->where('is_default', true)->first()
                ?? Shop::query()->active()->orderBy('sort_order')->first();
        }

        if (! $shop) {
            abort(503, 'No active shop configured.');
        }

        $request->session()->put(self::SESSION_KEY, $shop->code);

        app()->instance('currentShop', $shop);
        URL::defaults(['shop' => $shop->code]);
        View::share('currentShop', $shop);
        View::share('shops', Shop::query()->active()->orderBy('sort_order')->get());

        return $next($request);
    }
}
