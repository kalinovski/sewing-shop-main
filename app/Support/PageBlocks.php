<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Page;
use Illuminate\Support\Str;

/**
 * Page builder blocks: the list of allowed types and their settings, cleaning of what the
 * admin sends, and the data the storefront templates need.
 *
 * A page has a list of top-level blocks. A "container" holds 1–4 cells, one block each
 * (any type but another container). Every block: {id, type, settings}.
 */
class PageBlocks
{
    public const TYPES = ['container', 'text', 'image', 'contact_form', 'map', 'video', 'social', 'contact_info'];

    public const MAX_BLOCKS = 60;

    public const PADDINGS = ['none', 'sm', 'md', 'lg', 'xl'];

    private const ALIGNS = ['left', 'center', 'right'];

    /** Defaults for each type; anything not listed here is dropped on save. */
    public static function defaults(string $type): array
    {
        return match ($type) {
            'container' => ['columns' => 2, 'gap' => 'md', 'valign' => 'start', 'padding' => 'md', 'background' => 'none'],
            'text' => ['eyebrow' => '', 'heading' => '', 'level' => 'h2', 'text' => '', 'heading_align' => 'left', 'text_align' => 'left', 'buttons' => [], 'padding' => 'md'],
            'image' => ['media_id' => null, 'alt' => '', 'fit' => 'cover', 'align' => 'center', 'height' => 'md', 'width' => 'full', 'link' => '', 'rounded' => true, 'padding' => 'md'],
            'contact_form' => ['heading' => '', 'text' => '', 'padding' => 'md'],
            'map' => ['address' => '', 'zoom' => 14, 'height' => 'md', 'padding' => 'md'],
            'video' => ['heading' => '', 'urls' => [], 'per_row' => 2, 'padding' => 'md'],
            'social' => ['heading' => 'Follow along', 'padding' => 'md'],
            'contact_info' => ['heading' => '', 'show_email' => true, 'show_phone' => true, 'show_address' => true, 'show_hours' => true, 'show_social' => false, 'padding' => 'md'],
            default => [],
        };
    }

    /**
     * Clean a block list sent by the admin: known types and settings only, values within range.
     *
     * @param  array<int, mixed>  $blocks
     * @return array<int, array<string, mixed>>
     */
    public static function sanitize(array $blocks, ?Page $page = null): array
    {
        $out = [];
        foreach (array_slice(array_values($blocks), 0, self::MAX_BLOCKS) as $block) {
            $clean = self::sanitizeBlock($block, $page, true);
            if ($clean) {
                $out[] = $clean;
            }
        }

        return $out;
    }

    private static function sanitizeBlock(mixed $block, ?Page $page, bool $topLevel): ?array
    {
        if (! is_array($block) || ! in_array($block['type'] ?? null, self::TYPES, true)) {
            return null;
        }
        $type = $block['type'];
        if ($type === 'container' && ! $topLevel) {
            return null;
        }
        $in = is_array($block['settings'] ?? null) ? $block['settings'] : [];
        $s = self::defaults($type);

        $s['padding'] = self::pick($in['padding'] ?? null, self::PADDINGS, $s['padding']);

        switch ($type) {
            case 'container':
                $s['columns'] = max(1, min(4, (int) ($in['columns'] ?? 2)));
                $s['gap'] = self::pick($in['gap'] ?? null, ['none', 'sm', 'md', 'lg'], 'md');
                $s['valign'] = self::pick($in['valign'] ?? null, ['start', 'center', 'end', 'stretch'], 'start');
                $s['background'] = self::pick($in['background'] ?? null, ['none', 'soft', 'brand', 'dark'], 'none');
                $cells = array_values(is_array($block['cells'] ?? null) ? $block['cells'] : []);
                $cleanCells = [];
                for ($i = 0; $i < $s['columns']; $i++) {
                    $cleanCells[] = isset($cells[$i]) ? self::sanitizeBlock($cells[$i], $page, false) : null;
                }

                return ['id' => self::id($block), 'type' => $type, 'settings' => $s, 'cells' => $cleanCells];
            case 'text':
                $s['eyebrow'] = self::text($in['eyebrow'] ?? '', 80);
                $s['heading'] = self::text($in['heading'] ?? '', 300);
                $s['level'] = self::pick($in['level'] ?? null, ['h1', 'h2', 'h3'], 'h2');
                $s['text'] = self::text($in['text'] ?? '', 10000, true);
                $s['heading_align'] = self::pick($in['heading_align'] ?? null, self::ALIGNS, 'left');
                $s['text_align'] = self::pick($in['text_align'] ?? null, [...self::ALIGNS, 'justify'], 'left');
                $s['buttons'] = [];
                foreach (array_slice((array) ($in['buttons'] ?? []), 0, 3) as $button) {
                    $label = self::text(is_array($button) ? ($button['label'] ?? '') : '', 60);
                    $url = self::link(is_array($button) ? ($button['url'] ?? '') : '');
                    if ($label !== '' && $url !== '') {
                        $s['buttons'][] = ['label' => $label, 'url' => $url, 'style' => self::pick($button['style'] ?? null, ['primary', 'secondary'], 'primary')];
                    }
                }
                break;
            case 'image':
                $mediaId = (int) ($in['media_id'] ?? 0);
                $s['media_id'] = $mediaId && $page && $page->media()->whereKey($mediaId)->where('type', 'image')->exists() ? $mediaId : null;
                $s['alt'] = self::text($in['alt'] ?? '', 255);
                $s['fit'] = self::pick($in['fit'] ?? null, ['cover', 'contain'], 'cover');
                $s['align'] = self::pick($in['align'] ?? null, self::ALIGNS, 'center');
                $s['height'] = self::pick($in['height'] ?? null, ['auto', 'sm', 'md', 'lg', 'xl'], 'md');
                $s['width'] = self::pick($in['width'] ?? null, ['full', 'lg', 'md', 'sm'], 'full');
                $s['link'] = self::link($in['link'] ?? '');
                $s['rounded'] = (bool) ($in['rounded'] ?? true);
                break;
            case 'contact_form':
                $s['heading'] = self::text($in['heading'] ?? '', 300);
                $s['text'] = self::text($in['text'] ?? '', 2000, true);
                break;
            case 'map':
                $s['address'] = self::text($in['address'] ?? '', 300);
                $s['zoom'] = max(3, min(19, (int) ($in['zoom'] ?? 14)));
                $s['height'] = self::pick($in['height'] ?? null, ['sm', 'md', 'lg'], 'md');
                break;
            case 'video':
                $s['heading'] = self::text($in['heading'] ?? '', 300);
                $urls = is_array($in['urls'] ?? null) ? $in['urls'] : [];
                $s['urls'] = array_values(array_slice(array_filter(array_map(
                    fn ($url) => self::youtubeId((string) $url) ? trim((string) $url) : null,
                    $urls,
                )), 0, 24));
                $s['per_row'] = max(1, min(4, (int) ($in['per_row'] ?? 2)));
                break;
            case 'social':
                $s['heading'] = self::text($in['heading'] ?? $s['heading'], 300);
                break;
            case 'contact_info':
                $s['heading'] = self::text($in['heading'] ?? '', 300);
                foreach (['show_email', 'show_phone', 'show_address', 'show_hours'] as $flag) {
                    $s[$flag] = (bool) ($in[$flag] ?? true);
                }
                $s['show_social'] = (bool) ($in['show_social'] ?? false);
                break;
        }

        return ['id' => self::id($block), 'type' => $type, 'settings' => $s];
    }

    /** YouTube video id from a watch, short, shorts, embed or live link (or a bare id). */
    public static function youtubeId(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) {
            return $url;
        }
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /** @return array<int, array{id: string, start: int}> */
    public static function videos(array $urls): array
    {
        return collect($urls)->map(function ($url) {
            $id = self::youtubeId((string) $url);
            if (! $id) {
                return null;
            }
            parse_str((string) parse_url((string) $url, PHP_URL_QUERY), $query);
            $start = $query['t'] ?? $query['start'] ?? 0;
            $start = is_numeric($start) ? (int) $start : (int) preg_replace('~\D~', '', (string) $start);

            return ['id' => $id, 'start' => $start];
        })->filter()->values()->all();
    }

    /** The image of an image block, if it still exists. */
    public static function media(array $settings): ?Media
    {
        return ! empty($settings['media_id']) ? Media::query()->find($settings['media_id']) : null;
    }

    /** Media ids used by image blocks (so the page can load them at once). */
    public static function mediaIds(array $blocks): array
    {
        $ids = [];
        foreach ($blocks as $block) {
            foreach ($block['type'] === 'container' ? array_filter($block['cells'] ?? []) : [$block] as $item) {
                if ($item['type'] === 'image' && ! empty($item['settings']['media_id'])) {
                    $ids[] = (int) $item['settings']['media_id'];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    private static function id(array $block): string
    {
        $id = (string) ($block['id'] ?? '');

        return preg_match('~^[A-Za-z0-9_-]{4,40}$~', $id) ? $id : 'b'.Str::lower(Str::random(10));
    }

    private static function pick(mixed $value, array $allowed, mixed $default): mixed
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function text(mixed $value, int $max, bool $multiline = false): string
    {
        $value = str_replace("\r\n", "\n", (string) $value);
        $value = $multiline ? preg_replace("~\n{3,}~", "\n\n", $value) : preg_replace('~\s+~', ' ', $value);

        return Str::limit(trim((string) $value), $max, '');
    }

    /** http(s) links, site paths (/shop) and mailto: only. */
    private static function link(mixed $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return Str::limit($value, 500, '');
        }

        return preg_match('~^(https?://|mailto:)~i', $value) ? Str::limit($value, 500, '') : '';
    }
}
