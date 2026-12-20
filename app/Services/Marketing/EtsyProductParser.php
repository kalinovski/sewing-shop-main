<?php

namespace App\Services\Marketing;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class EtsyProductParser
{
    protected const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/122.0.0.0 Safari/537.36';

    public function __construct(
        protected EtsyOpenApiClient $apiClient,
    ) {}

    /**
     * @return array{
     *   url: string,
     *   title: string,
     *   description: string|null,
     *   images: array<int, string>,
     *   videos: array<int, string>
     * }
     */
    public function parse(string $url): array
    {
        $url = $this->normalizeListingUrl($url);
        $listingId = $this->extractListingId($url);

        if ($this->apiClient->isConfigured()) {
            return $this->apiClient->fetchListing($listingId, $url);
        }

        try {
            $html = $this->fetchHtml($url);

            return $this->parseHtml($html, $url);
        } catch (RuntimeException $e) {
            throw new RuntimeException(
                $e->getMessage().' '
                .'Etsy блокирует запросы с сервера. Добавьте ETSY_API_KEY и ETSY_API_SECRET в .env '
                .'или вставьте HTML страницы (Ctrl+U на Etsy → скопировать всё).'
            );
        }
    }

    /**
     * @return array{
     *   url: string,
     *   title: string,
     *   description: string|null,
     *   images: array<int, string>,
     *   videos: array<int, string>
     * }
     */
    public function parseHtml(string $html, string $url): array
    {
        $url = $this->normalizeListingUrl($url);

        if ($html === '') {
            throw new RuntimeException('HTML пустой.');
        }

        if ($this->looksBlocked($html) && ! str_contains($html, 'application/ld+json')) {
            throw new RuntimeException('Похоже, это не HTML страницы товара Etsy.');
        }

        $title = $this->extractTitle($html);
        $description = $this->extractDescription($html);
        $images = $this->extractImages($html);
        $videos = $this->extractVideos($html);

        if ($title === '' && $images === []) {
            throw new RuntimeException('Не удалось извлечь данные из HTML.');
        }

        return [
            'url' => $url,
            'title' => $title !== '' ? $title : 'Etsy product',
            'description' => $description,
            'images' => $images,
            'videos' => $videos,
        ];
    }

    public function normalizeListingUrl(string $url): string
    {
        $url = trim($url);
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Некорректный URL.');
        }

        $host = parse_url($url, PHP_URL_HOST) ?? '';
        if (! Str::contains(strtolower($host), 'etsy.com')) {
            throw new RuntimeException('URL должен вести на etsy.com (listing товара).');
        }

        if (! preg_match('#/listing/\d+#', $url)) {
            throw new RuntimeException('URL должен быть страницей listing, например: https://www.etsy.com/listing/123456789/...');
        }

        return $url;
    }

    public function extractListingId(string $url): int
    {
        if (! preg_match('#/listing/(\d+)#', $url, $m)) {
            throw new RuntimeException('Не удалось определить ID товара из URL.');
        }

        return (int) $m[1];
    }

    protected function fetchHtml(string $url): string
    {
        $response = Http::withHeaders([
            'User-Agent' => self::USER_AGENT,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'en-US,en;q=0.9',
            'Referer' => 'https://www.etsy.com/',
            'Upgrade-Insecure-Requests' => '1',
        ])->timeout(30)->get($url);

        if (! $response->successful()) {
            throw new RuntimeException('Не удалось загрузить страницу Etsy (HTTP '.$response->status().').');
        }

        $html = $response->body();
        if ($html === '') {
            throw new RuntimeException('Etsy вернул пустую страницу.');
        }

        if ($this->looksBlocked($html)) {
            throw new RuntimeException('Etsy заблокировал запрос (HTTP 403).');
        }

        return $html;
    }

    protected function looksBlocked(string $html): bool
    {
        return str_contains($html, 'datadome')
            || (str_contains($html, 'captcha') && ! str_contains($html, 'application/ld+json'));
    }

    protected function extractTitle(string $html): string
    {
        foreach ($this->extractJsonLdProducts($html) as $product) {
            if (! empty($product['name']) && is_string($product['name'])) {
                return html_entity_decode(trim($product['name']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        if ($title = $this->metaContent($html, 'og:title')) {
            return html_entity_decode(trim(preg_replace('/\s*-\s*Etsy\s*$/i', '', $title)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match('#<h1[^>]*data-buy-box-listing-title[^>]*>(.*?)</h1>#si', $html, $m)) {
            return html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (preg_match('#<title>(.*?)</title>#si', $html, $m)) {
            return html_entity_decode(trim(preg_replace('/\s*-\s*Etsy\s*$/i', '', strip_tags($m[1]))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return '';
    }

    protected function extractDescription(string $html): ?string
    {
        foreach ($this->extractJsonLdProducts($html) as $product) {
            if (! empty($product['description']) && is_string($product['description'])) {
                $text = html_entity_decode(trim(strip_tags($product['description'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');

                return $text !== '' ? $text : null;
            }
        }

        if ($desc = $this->metaContent($html, 'og:description')) {
            $text = html_entity_decode(trim($desc), ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return $text !== '' ? $text : null;
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function extractImages(string $html): array
    {
        $images = [];

        foreach ($this->extractJsonLdProducts($html) as $product) {
            if (! empty($product['image'])) {
                $images = array_merge($images, $this->normalizeImageList($product['image']));
            }
        }

        if ($og = $this->metaContent($html, 'og:image')) {
            $images[] = $og;
        }

        if (preg_match_all('#https://i\.etsystatic\.com/[^"\s\'<>]+#i', $html, $matches)) {
            $images = array_merge($images, $matches[0]);
        }

        $images = array_map([$this, 'normalizeImageUrl'], $images);
        $images = array_values(array_unique(array_filter($images)));

        return $this->sortImagesBestFirst($images);
    }

    /**
     * @return array<int, string>
     */
    protected function extractVideos(string $html): array
    {
        $videos = [];

        if (preg_match_all('#https://[^"\s\'<>]+\.mp4(?:\?[^"\s\'<>]*)?#i', $html, $matches)) {
            foreach ($matches[0] as $videoUrl) {
                if (str_contains($videoUrl, 'etsystatic.com') || str_contains($videoUrl, 'etsy.com')) {
                    $videos[] = html_entity_decode($videoUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }
        }

        if (preg_match_all('#"video_url"\s*:\s*"((?:\\\\.|[^"\\\\])*)"#', $html, $matches)) {
            foreach ($matches[1] as $raw) {
                $videoUrl = stripcslashes($raw);
                if (str_contains($videoUrl, '.mp4')) {
                    $videos[] = $videoUrl;
                }
            }
        }

        return array_values(array_unique($videos));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function extractJsonLdProducts(string $html): array
    {
        $products = [];

        if (! preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#si', $html, $blocks)) {
            return $products;
        }

        foreach ($blocks[1] as $json) {
            $decoded = json_decode(trim($json), true);
            if (! is_array($decoded)) {
                continue;
            }

            foreach ($this->flattenJsonLd($decoded) as $node) {
                $type = $node['@type'] ?? null;
                if ($type === 'Product' || (is_array($type) && in_array('Product', $type, true))) {
                    $products[] = $node;
                }
            }
        }

        return $products;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<int, array<string, mixed>>
     */
    protected function flattenJsonLd(array $node): array
    {
        $items = [$node];

        if (isset($node['@graph']) && is_array($node['@graph'])) {
            foreach ($node['@graph'] as $child) {
                if (is_array($child)) {
                    $items = array_merge($items, $this->flattenJsonLd($child));
                }
            }
        }

        return $items;
    }

    protected function metaContent(string $html, string $property): ?string
    {
        $patterns = [
            '#<meta[^>]+property=["\']'.preg_quote($property, '#').'["\'][^>]+content=["\']([^"\']+)["\']#i',
            '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']'.preg_quote($property, '#').'["\']#i',
            '#<meta[^>]+name=["\']'.preg_quote($property, '#').'["\'][^>]+content=["\']([^"\']+)["\']#i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        return null;
    }

    /**
     * @param  mixed  $images
     * @return array<int, string>
     */
    protected function normalizeImageList(mixed $images): array
    {
        if (is_string($images)) {
            return [$images];
        }

        if (! is_array($images)) {
            return [];
        }

        $urls = [];
        foreach ($images as $image) {
            if (is_string($image)) {
                $urls[] = $image;
            } elseif (is_array($image) && ! empty($image['url']) && is_string($image['url'])) {
                $urls[] = $image['url'];
            } elseif (is_array($image) && ! empty($image['contentURL']) && is_string($image['contentURL'])) {
                $urls[] = $image['contentURL'];
            }
        }

        return $urls;
    }

    protected function normalizeImageUrl(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = preg_replace('#\?.*$#', '', $url) ?? $url;

        if (str_contains($url, 'etsystatic.com')) {
            $url = preg_replace('#/il_(?:\d+x\d+|\d+xN|75x75|170x135|340x270|570xN|794xN|1588xN)/#', '/il_fullxfull/', $url) ?? $url;
        }

        return $url;
    }

    /**
     * @param  array<int, string>  $images
     * @return array<int, string>
     */
    protected function sortImagesBestFirst(array $images): array
    {
        usort($images, function (string $a, string $b): int {
            $score = fn (string $url): int => (
                (str_contains($url, 'fullxfull') ? 100 : 0)
                + (str_contains($url, '794xN') ? 50 : 0)
                + (str_contains($url, '570xN') ? 30 : 0)
                - (str_contains($url, '75x75') ? 100 : 0)
            );

            return $score($b) <=> $score($a);
        });

        $seen = [];
        $unique = [];
        foreach ($images as $url) {
            $key = preg_replace('#/il_[^/]+/#', '/il_/', $url) ?? $url;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $url;
        }

        return array_slice($unique, 0, 20);
    }
}
