<?php

namespace App\Support;

use Illuminate\Http\Request;

class Locales
{
    public static function default(): string
    {
        return config('locales.default', 'en');
    }

    /** @return array<string, string> code => native name */
    public static function all(): array
    {
        return config('locales.available', ['en' => 'English']);
    }

    /** Prefixed (non-default) language codes. */
    public static function prefixed(): array
    {
        return array_values(array_diff(array_keys(self::all()), [self::default()]));
    }

    /** English name of a language, for prompts. */
    public static function englishName(string $locale): string
    {
        return [
            'en' => 'English',
            'de' => 'German',
            'fr' => 'French',
            'es' => 'Spanish as used in Spain (es-ES)',
            'pt' => 'European Portuguese as used in Portugal (pt-PT)',
        ][$locale] ?? $locale;
    }

    /** Regional variant the translations are written in: Spain and Portugal, not Latin America and Brazil. */
    public static function variantHint(string $locale): string
    {
        return match ($locale) {
            'es' => 'Write for customers in Spain: Castilian Spanish of Spain, not Latin American Spanish. Use the vocabulary of Spain (e.g. "cremallera" for zipper, "ordenador", "móvil", "descargar", "vale") and the address form online shops in Spain use.',
            'pt' => 'Write for customers in Portugal: European Portuguese (Acordo Ortográfico 1990 spelling), not Brazilian Portuguese. Use the vocabulary and grammar of Portugal (e.g. "fecho" or "fecho de correr" for zipper, not "zíper"; "telemóvel", "ecrã", "utilizador", "transferir"; "está a coser", not "está costurando"; "registar", "receção") and the address form online shops in Portugal use.',
            default => '',
        };
    }

    /** Keys of config arrays that hold codes, links or paths: never translated. */
    public const UNTRANSLATED_KEYS = ['related_product', 'code', 'image', 'url', 'href', 'route', 'icon', 'key', 'slug', 'video', 'link'];

    /** Every text in a config array through __(), e.g. a blog article kept in config/pages.php. */
    public static function translateTree(array $tree): array
    {
        foreach ($tree as $key => $value) {
            if (is_array($value)) {
                $tree[$key] = self::translateTree($value);
            } elseif (is_string($value) && ! in_array($key, self::UNTRANSLATED_KEYS, true)) {
                $tree[$key] = __($value);
            }
        }

        return $tree;
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function isDefault(?string $locale = null): bool
    {
        return ($locale ?? self::current()) === self::default();
    }

    /** The language of a raw path like "/de/shop", or null for the default language. */
    public static function fromPath(string $path): ?string
    {
        $first = explode('/', ltrim($path, '/'), 2)[0];

        return in_array($first, self::prefixed(), true) ? $first : null;
    }

    /** A stored language code if the shop has it, otherwise the default. */
    public static function valid(?string $locale): string
    {
        return $locale !== null && array_key_exists($locale, self::all()) ? $locale : self::default();
    }

    /**
     * Runs $callback with links made for the given language (/de/... ), e.g. while writing an email
     * in the customer's language from an English page or from the console. Signed links stay valid,
     * because they are signed with the prefix they will be opened with.
     */
    public static function withUrlsIn(string $locale, callable $callback): mixed
    {
        $host = app()->runningInConsole() && ! app()->runningUnitTests()
            ? rtrim((string) config('app.url'), '/')
            : request()->getSchemeAndHttpHost();

        \Illuminate\Support\Facades\URL::forceRootUrl($host.(self::isDefault($locale) ? '' : '/'.$locale));

        try {
            return $callback();
        } finally {
            \Illuminate\Support\Facades\URL::forceRootUrl(null);
        }
    }

    /** The same page in another language: path (without prefix) and query are kept. */
    public static function urlFor(string $locale, ?Request $request = null): string
    {
        $request ??= request();
        $prefix = self::isDefault($locale) ? '' : '/'.$locale;
        $path = $request->getPathInfo();
        $query = $request->getQueryString();

        $url = $request->getSchemeAndHttpHost().$prefix.($path === '/' && $prefix !== '' ? '' : $path);

        return $url.($query ? '?'.$query : '');
    }
}
