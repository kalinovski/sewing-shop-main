<?php

namespace App\Services\Marketing;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class EtsyOpenApiClient
{
    protected string $baseUrl = 'https://openapi.etsy.com/v3/application';

    public function isConfigured(): bool
    {
        $key = (string) config('services.etsy.api_key');
        $secret = (string) config('services.etsy.api_secret');

        return $key !== '' && $secret !== '';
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
    public function fetchListing(int|string $listingId, string $url): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKeyHeader(),
        ])->timeout(30)->get("{$this->baseUrl}/listings/{$listingId}", [
            'includes' => 'Images,Videos',
        ]);

        if ($response->status() === 404) {
            throw new RuntimeException('Товар не найден в Etsy API.');
        }

        if (! $response->successful()) {
            $message = $response->json('error') ?? $response->json('message') ?? $response->body();
            throw new RuntimeException('Etsy API: '.$message.' (HTTP '.$response->status().').');
        }

        return $this->mapListing($response->json(), $url);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *   url: string,
     *   title: string,
     *   description: string|null,
     *   images: array<int, string>,
     *   videos: array<int, string>
     * }
     */
    protected function mapListing(array $data, string $url): array
    {
        $images = [];
        foreach ($data['images'] ?? [] as $image) {
            if (! is_array($image)) {
                continue;
            }
            $src = $image['url_fullxfull']
                ?? $image['url_794xN']
                ?? $image['url_570xN']
                ?? $image['url_170x135']
                ?? null;
            if (is_string($src) && $src !== '') {
                $images[] = $src;
            }
        }

        $videos = [];
        foreach ($data['videos'] ?? [] as $video) {
            if (! is_array($video)) {
                continue;
            }
            $src = $video['video_url'] ?? $video['url'] ?? null;
            if (is_string($src) && $src !== '') {
                $videos[] = $src;
            }
        }

        if ($images === [] && ! empty($data['listing_id'])) {
            $images = $this->fetchListingImages((int) $data['listing_id']);
        }

        if ($videos === [] && ! empty($data['listing_id'])) {
            $videos = $this->fetchListingVideos((int) $data['listing_id']);
        }

        $title = is_string($data['title'] ?? null) ? trim($data['title']) : '';
        $description = is_string($data['description'] ?? null) ? trim(strip_tags($data['description'])) : null;

        if ($title === '' && $images === []) {
            throw new RuntimeException('Etsy API не вернул данные товара.');
        }

        return [
            'url' => is_string($data['url'] ?? null) && $data['url'] !== '' ? $data['url'] : $url,
            'title' => $title !== '' ? $title : 'Etsy product',
            'description' => $description !== '' ? $description : null,
            'images' => array_values(array_unique($images)),
            'videos' => array_values(array_unique($videos)),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function fetchListingImages(int $listingId): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKeyHeader(),
        ])->timeout(30)->get("{$this->baseUrl}/listings/{$listingId}/images");

        if (! $response->successful()) {
            return [];
        }

        $images = [];
        foreach ($response->json('results') ?? [] as $image) {
            if (! is_array($image)) {
                continue;
            }
            $src = $image['url_fullxfull'] ?? $image['url_570xN'] ?? null;
            if (is_string($src) && $src !== '') {
                $images[] = $src;
            }
        }

        return $images;
    }

    /**
     * @return array<int, string>
     */
    protected function fetchListingVideos(int $listingId): array
    {
        $response = Http::withHeaders([
            'x-api-key' => $this->apiKeyHeader(),
        ])->timeout(30)->get("{$this->baseUrl}/listings/{$listingId}/videos");

        if (! $response->successful()) {
            return [];
        }

        $videos = [];
        foreach ($response->json('results') ?? [] as $video) {
            if (! is_array($video)) {
                continue;
            }
            $src = $video['video_url'] ?? null;
            if (is_string($src) && $src !== '') {
                $videos[] = $src;
            }
        }

        return $videos;
    }

    protected function apiKeyHeader(): string
    {
        return config('services.etsy.api_key').':'.config('services.etsy.api_secret');
    }
}
