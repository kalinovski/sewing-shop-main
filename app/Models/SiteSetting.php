<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Key/value settings edited in the manager (Настройки). */
class SiteSetting extends Model
{
    private const CACHE_KEY = 'site_settings';

    /** Known settings and their defaults. */
    public const DEFAULTS = [
        // Cart and checkout on the site. Off = visitors only see "Buy on Etsy".
        'sales_enabled' => false,
        // Site closed: visitors see the coming-soon page; see App\Support\SiteGate.
        'site_closed' => false,
        // Bumped to withdraw every preview link given out so far.
        'site_preview_version' => 1,
        // Style instruction for AI product covers (Медиа → «Обложка ИИ»).
        'cover_style_prompt' => \App\Services\Marketing\CoverStyler::DEFAULT_PROMPT,
        // Per-shop prompts {shopId: text}; a shop without its own text uses the common one.
        'cover_style_prompts_by_shop' => [],
        // Contacts for the site (contact info, social and map blocks, footer). See contacts().
        'contacts' => [],
        // Footer menu columns (Настройки → Подвал). Empty = the default footer. See App\Support\FooterMenu.
        'footer_menu' => [],
    ];

    /** Social networks that can be set in the admin, in display order. */
    public const SOCIAL_NETWORKS = [
        'instagram' => 'Instagram',
        'pinterest' => 'Pinterest',
        'youtube' => 'YouTube',
        'facebook' => 'Facebook',
        'tiktok' => 'TikTok',
        'etsy' => 'Etsy',
    ];

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = rescue(
            fn () => Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all()),
            [],
            false,
        );

        return array_key_exists($key, $all) ? $all[$key] : ($default ?? self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> every known setting with its current value */
    public static function allKnown(): array
    {
        return collect(self::DEFAULTS)->mapWithKeys(fn ($default, $key) => [$key => static::get($key, $default)])->all();
    }

    /**
     * Contact details for the site: what the admin set in Настройки → Контакты, with the old
     * config values as the starting point.
     *
     * social_links: any number of links, several of one network allowed (two Etsy shops…),
     * each {network, url, label}; label is optional (the network name is shown then).
     *
     * @return array{email: string, phone: string, address: string, hours: string, topics: array<int, string>, social_links: array<int, array{network: string, url: string, label: string}>}
     */
    public static function contacts(): array
    {
        $saved = static::get('contacts', []);
        $saved = is_array($saved) ? $saved : [];

        if (is_array($saved['social_links'] ?? null)) {
            $links = $saved['social_links'];
        } else {
            // Older format: one link per network (or the .env values before anything was saved).
            $links = [];
            foreach (array_keys(self::SOCIAL_NETWORKS) as $key) {
                $url = (string) ($saved['social'][$key] ?? config("shop.social.{$key}") ?? '');
                if ($url !== '') {
                    $links[] = ['network' => $key, 'url' => $url, 'label' => ''];
                }
            }
        }
        $links = array_values(array_filter(array_map(fn ($link) => [
            'network' => (string) ($link['network'] ?? ''),
            'url' => (string) ($link['url'] ?? ''),
            'label' => (string) ($link['label'] ?? ''),
        ], $links), fn ($link) => isset(self::SOCIAL_NETWORKS[$link['network']]) && $link['url'] !== ''));

        return [
            'email' => (string) ($saved['email'] ?? config('pages.contact.email', '')),
            'phone' => (string) ($saved['phone'] ?? ''),
            'address' => (string) ($saved['address'] ?? ''),
            'hours' => (string) ($saved['hours'] ?? config('pages.contact.response_time', '')),
            'topics' => array_values(array_filter((array) ($saved['topics'] ?? config('pages.contact.topics', [])))),
            'social_links' => $links,
        ];
    }

    /** Is the cart / checkout switched on in the manager? */
    public static function salesEnabled(): bool
    {
        return (bool) static::get('sales_enabled');
    }
}
