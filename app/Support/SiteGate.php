<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * "Сайт закрыт" (Настройки → Продажа на сайте): visitors see the coming-soon page, and only a
 * browser that opened a 12-hour link from the manager sees the real site.
 */
class SiteGate
{
    public const COOKIE = 'site_preview';

    public const HOURS = 12;

    /** Paths that work while the site is closed: the manager, health check, buyers' download links. */
    private const OPEN_PATHS = ['manager', 'manager/*', 'up', 'site-preview', 'download/*', 'newsletter/unsubscribe/*', 'livewire/*'];

    public static function closed(): bool
    {
        return (bool) SiteSetting::get('site_closed');
    }

    public static function allows(Request $request): bool
    {
        if (! self::closed() || $request->is(...self::OPEN_PATHS)) {
            return true;
        }

        [$version, $until] = array_pad(explode('|', (string) $request->cookie(self::COOKIE)), 2, 0);

        return (int) $version === self::version() && (int) $until > now()->timestamp;
    }

    /** Bumping the version cuts off every link and browser let in so far. */
    public static function version(): int
    {
        return (int) SiteSetting::get('site_preview_version');
    }

    public static function resetLinks(): void
    {
        SiteSetting::set('site_preview_version', self::version() + 1);
    }

    /** @return array{url: string, expires_at: Carbon} */
    public static function link(): array
    {
        $expires = now()->addHours(self::HOURS);
        // Signed without the host, so the link survives http/https and proxy differences.
        $path = URL::temporarySignedRoute('site.preview', $expires, ['v' => self::version()], absolute: false);

        return ['url' => url($path), 'expires_at' => $expires];
    }
}
