<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Storefront languages by URL prefix: /de/shop/... is the German /shop/....
 *
 * The prefix is turned into the request's base URL (as if the site lived in a /de folder),
 * so routes stay as they are and every route(), url(), redirect and pagination link
 * built while handling the request keeps the /de prefix by itself.
 * Assets keep the real origin, so css/js/storage are shared by all languages.
 */
class SetLocaleFromUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locales::fromPath($request->getPathInfo());

        if ($locale === null) {
            app()->setLocale(Locales::default());

            return $next($request);
        }

        // /de -> /de/ so the prefix can be taken as a folder.
        $uri = $request->server->get('REQUEST_URI', '/');
        [$path, $query] = array_pad(explode('?', $uri, 2), 2, null);
        if (rtrim($path, '/') === '/'.$locale) {
            $path = '/'.$locale.'/';
        }

        $server = $request->server->all();
        $server['REQUEST_URI'] = $path.($query !== null ? '?'.$query : '');
        $server['SCRIPT_NAME'] = '/'.$locale.'/index.php';
        $server['PHP_SELF'] = '/'.$locale.'/index.php';
        $server['SCRIPT_FILENAME'] = public_path('index.php');

        $localized = $request->duplicate(server: $server);

        app()->setLocale($locale);
        \Carbon\Carbon::setLocale($locale);
        URL::useAssetOrigin($request->getSchemeAndHttpHost());

        return $next($localized);
    }
}
