<?php

namespace App\Support;

use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;

/**
 * Footer menu of the site, edited in Настройки → Подвал.
 *
 * Stored in SiteSetting 'footer_menu' as columns [{title, items: [...]}]. Item types:
 *  - system:     a fixed site link by key (see SYSTEM_LINKS), label optional;
 *  - page:       a page from Содержание → Страницы by code, label optional (page title);
 *  - url:        any address, label required, new_tab;
 *  - categories: the shop sections (automatic), up to `limit`;
 *  - social:     the links from Настройки → Контакты (automatic).
 * Titles and labels are English and go through __() on the site, like the rest of the footer.
 */
class FooterMenu
{
    public const MAX_COLUMNS = 6;

    public const MAX_ITEMS = 30;

    /** key => [label, route name] ; route null = special link */
    public const SYSTEM_LINKS = [
        'shop' => ['All patterns', 'shop.index'],
        'learn' => ['Learn', 'learn.index'],
        'free_patterns' => ['Free patterns', 'free-patterns.index'],
        'blog' => ['Blog', 'blog.index'],
        'reviews' => ['Reviews', 'reviews.index'],
        'gift_cards' => ['Gift cards', 'gift-cards.index'],
        'terms' => ['Terms and Conditions', 'legal.terms'],
        'privacy' => ['Privacy Policy', 'legal.privacy'],
        'withdrawal' => ['Withdrawal / Report a problem', 'withdrawal.start'],
        'cookies' => ['Cookie preferences', null],
    ];

    /** Russian names for the admin. */
    public const SYSTEM_LINK_NAMES = [
        'shop' => 'Каталог — все товары',
        'learn' => 'Learn (уроки)',
        'free_patterns' => 'Бесплатные выкройки',
        'blog' => 'Блог',
        'reviews' => 'Отзывы',
        'gift_cards' => 'Подарочные сертификаты (только когда включены продажи)',
        'terms' => 'Условия (Terms)',
        'privacy' => 'Политика конфиденциальности',
        'withdrawal' => 'Отказ от покупки / сообщить о проблеме',
        'cookies' => 'Настройки cookie (открывает окно)',
    ];

    /** The footer as it was before it became editable. */
    public static function defaults(): array
    {
        return [
            ['title' => 'Shop', 'items' => [
                ['type' => 'system', 'key' => 'shop', 'label' => ''],
                ['type' => 'categories', 'limit' => 8],
            ]],
            ['title' => 'Learn', 'items' => [
                ['type' => 'system', 'key' => 'learn', 'label' => 'Video tutorials'],
                ['type' => 'system', 'key' => 'learn', 'label' => 'Sewing basics'],
                ['type' => 'system', 'key' => 'free_patterns', 'label' => ''],
                ['type' => 'system', 'key' => 'blog', 'label' => ''],
            ]],
            ['title' => 'Help', 'items' => [
                ['type' => 'page', 'code' => 'faq', 'label' => 'FAQ'],
                ['type' => 'page', 'code' => 'contact', 'label' => 'Contact us'],
                ['type' => 'page', 'code' => 'commercial-license', 'label' => 'Commercial license'],
                ['type' => 'system', 'key' => 'gift_cards', 'label' => ''],
                ['type' => 'system', 'key' => 'terms', 'label' => ''],
                ['type' => 'system', 'key' => 'privacy', 'label' => ''],
                ['type' => 'system', 'key' => 'withdrawal', 'label' => ''],
                ['type' => 'system', 'key' => 'cookies', 'label' => ''],
            ]],
            ['title' => 'About', 'items' => [
                ['type' => 'page', 'code' => 'about', 'label' => 'About us'],
                ['type' => 'system', 'key' => 'reviews', 'label' => ''],
                ['type' => 'social'],
            ]],
        ];
    }

    /** Saved columns, or the default footer. */
    public static function columns(): array
    {
        $saved = SiteSetting::get('footer_menu', []);

        return is_array($saved) && $saved !== [] ? self::sanitize($saved) : self::defaults();
    }

    /** Whitelist columns and items from the admin. */
    public static function sanitize(array $columns): array
    {
        $out = [];
        foreach (array_slice(array_values($columns), 0, self::MAX_COLUMNS) as $column) {
            if (! is_array($column)) {
                continue;
            }
            $items = [];
            foreach (array_slice(array_values((array) ($column['items'] ?? [])), 0, self::MAX_ITEMS) as $item) {
                $item = self::sanitizeItem(is_array($item) ? $item : []);
                if ($item) {
                    $items[] = $item;
                }
            }
            $out[] = ['title' => self::text($column['title'] ?? '', 60), 'items' => $items];
        }

        return $out;
    }

    private static function sanitizeItem(array $in): ?array
    {
        $label = self::text($in['label'] ?? '', 80);

        return match ($in['type'] ?? null) {
            'system' => isset(self::SYSTEM_LINKS[$in['key'] ?? '']) ? ['type' => 'system', 'key' => $in['key'], 'label' => $label] : null,
            'page' => ($code = self::text($in['code'] ?? '', 120)) !== '' ? ['type' => 'page', 'code' => $code, 'label' => $label] : null,
            'url' => self::validUrl($url = trim((string) ($in['url'] ?? ''))) && $label !== ''
                ? ['type' => 'url', 'url' => $url, 'label' => $label, 'new_tab' => (bool) ($in['new_tab'] ?? false)]
                : null,
            'categories' => ['type' => 'categories', 'limit' => max(1, min(20, (int) ($in['limit'] ?? 8)))],
            'social' => ['type' => 'social'],
            default => null,
        };
    }

    public static function validUrl(string $url): bool
    {
        return $url !== '' && mb_strlen($url) <= 300
            && (preg_match('~^https?://[^\s]+$~i', $url) || preg_match('~^mailto:[^\s]+$~i', $url) || preg_match('~^/[^\s]*$~', $url));
    }

    /**
     * Ready-to-draw footer: [{title, links: [{href, label, external, cookie}]}].
     * Hidden or missing pages, gift cards without sales and empty columns are left out.
     *
     * @param  Collection  $sections  shop sections (navSections)
     */
    public static function resolve(Collection $sections, bool $salesEnabled): array
    {
        $columns = self::columns();
        $codes = collect($columns)->pluck('items')->flatten(1)->where('type', 'page')->pluck('code')->unique();
        $pages = $codes->isEmpty() ? collect() : rescue(
            fn () => Page::query()->published()->whereIn('code', $codes)->get()->keyBy('code'),
            collect(),
            false,
        );
        $social = null;

        $result = [];
        foreach ($columns as $column) {
            $links = [];
            foreach ($column['items'] as $item) {
                switch ($item['type']) {
                    case 'system':
                        [$label, $route] = self::SYSTEM_LINKS[$item['key']];
                        if ($item['key'] === 'gift_cards' && ! $salesEnabled) {
                            break;
                        }
                        $links[] = [
                            'href' => $route ? route($route) : '#',
                            'label' => __($item['label'] ?: $label),
                            'external' => false,
                            'cookie' => $route === null,
                        ];
                        break;
                    case 'page':
                        if ($page = $pages->get($item['code'])) {
                            $links[] = ['href' => $page->publicUrl(), 'label' => __($item['label'] ?: $page->title), 'external' => false, 'cookie' => false];
                        }
                        break;
                    case 'url':
                        $links[] = ['href' => $item['url'], 'label' => __($item['label']), 'external' => $item['new_tab'], 'cookie' => false];
                        break;
                    case 'categories':
                        foreach ($sections->take($item['limit']) as $section) {
                            $links[] = ['href' => route('shop.category', $section), 'label' => $section->name, 'external' => false, 'cookie' => false];
                        }
                        break;
                    case 'social':
                        $social ??= SiteSetting::contacts()['social_links'];
                        foreach ($social as $link) {
                            $links[] = [
                                'href' => $link['url'],
                                'label' => $link['label'] ?: SiteSetting::SOCIAL_NETWORKS[$link['network']],
                                'external' => true,
                                'cookie' => false,
                            ];
                        }
                        break;
                }
            }
            if ($links !== []) {
                $result[] = ['title' => $column['title'] !== '' ? __($column['title']) : '', 'links' => $links];
            }
        }

        return $result;
    }

    private static function text(mixed $value, int $max): string
    {
        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }
}
