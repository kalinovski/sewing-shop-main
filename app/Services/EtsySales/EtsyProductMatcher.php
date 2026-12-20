<?php

namespace App\Services\EtsySales;

use App\Models\EtsyProductAlias;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Finds the catalogue product an Etsy order line belongs to:
 * by Etsy listing id first, otherwise by a close title match within the same shop.
 */
class EtsyProductMatcher
{
    public const MIN_SIMILARITY = 82.0;

    /** Lines the e-mail parser mistook for products. */
    public const JUNK = '/^(цена|ндс|сумма|price|tax|vat|subtotal|total)\b/iu';

    /** @var Collection<int, Product>|null */
    private ?Collection $products = null;

    /** @var array<string, int>|null  "shopId|hash" => product id */
    private ?array $aliases = null;

    /** @var array<string, ?int> */
    private array $cache = [];

    public function match(?string $listingId, string $name, ?int $shopId): ?int
    {
        $listingId = trim((string) $listingId);
        $name = trim($name);
        $key = $listingId.'|'.$shopId.'|'.$name;

        return $this->cache[$key] ??= $this->find($listingId, $name, $shopId);
    }

    public function forget(): void
    {
        $this->products = null;
        $this->aliases = null;
        $this->idf = null;
        $this->cache = [];
    }

    private function find(string $listingId, string $name, ?int $shopId): ?int
    {
        $products = $this->products();

        if ($listingId !== '') {
            $byListing = $products->first(fn (Product $p) => (string) $p->etsy_listing_id === $listingId
                || str_contains((string) $p->link, '/listing/'.$listingId));
            if ($byListing) {
                return $byListing->id;
            }
        }

        if ($name === '' || preg_match(self::JUNK, $name)) {
            return null;
        }

        $aliases = $this->aliases();
        $hash = EtsyProductAlias::hash($name);
        $aliased = $aliases[$shopId.'|'.$hash] ?? $aliases['|'.$hash] ?? null;
        if ($aliased && $products->contains('id', $aliased)) {
            return $aliased;
        }

        $candidates = $shopId ? $products->where('shop_id', $shopId) : $products;
        $needle = $this->normalize($name);
        $best = null;
        $bestScore = 0.0;

        foreach ($candidates as $product) {
            $hay = $this->normalize((string) $product->name);
            if ($hay === '' || $needle === '') {
                continue;
            }
            if ($hay === $needle || str_starts_with($hay, $needle) || str_starts_with($needle, $hay)) {
                return $product->id;
            }

            similar_text($needle, $hay, $percent);
            if ($percent > $bestScore) {
                $bestScore = $percent;
                $best = $product;
            }
        }

        return $bestScore >= self::MIN_SIMILARITY ? $best?->id : null;
    }

    /** @var array<string, float>|null  word => inverse document frequency over catalogue names */
    private ?array $idf = null;

    /**
     * Closest catalogue patterns of the order's shop for a title, best first, for the manager to pick from.
     * Words are weighted by how rare they are in the catalogue, so a distinctive word
     * ("tie-top", "tarot") counts far more than "gift" or "bag".
     *
     * @return array<int, array{id: int, score: float}>
     */
    public function suggest(string $name, ?int $shopId, int $limit = 3): array
    {
        $needle = $this->tokens($name);
        if ($needle === []) {
            return [];
        }

        $idf = $this->idf();
        $weight = fn (array $words) => array_sum(array_map(fn ($w) => $idf[$w] ?? $this->maxIdf(), $words));
        $needleWeight = $weight($needle);
        $needleText = $this->normalize($name);

        $scores = [];
        foreach ($this->products() as $product) {
            // An order's shop is known: only that shop's patterns are candidates.
            if ($product->kind !== Product::KIND_PATTERN || ($shopId && $product->shop_id !== $shopId)) {
                continue;
            }
            $hay = $this->tokens((string) $product->name);
            if ($hay === []) {
                continue;
            }
            $shared = array_intersect($needle, $hay);
            // How much of the sold title is found in the product, and vice versa.
            $coverage = $needleWeight > 0 ? $weight($shared) / $needleWeight : 0;
            $precision = $weight($hay) > 0 ? $weight($shared) / $weight($hay) : 0;
            similar_text($needleText, $this->normalize((string) $product->name), $chars);

            $score = 100 * (0.6 * $coverage + 0.25 * $precision) + 0.15 * $chars;
            $scores[] = ['id' => $product->id, 'score' => round(min(100, $score), 1)];
        }

        usort($scores, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_values(array_filter(array_slice($scores, 0, $limit), fn ($s) => $s['score'] >= 25));
    }

    /** @return array<int, string> */
    private function tokens(string $text): array
    {
        $text = mb_strtolower($text);
        // "tie-top" and "tie top" both become "tietop".
        $text = preg_replace('/(?<=[a-z])-(?=[a-z])/u', '', $text) ?? $text;
        $words = preg_split('/[^a-z0-9а-я]+/u', $this->normalize($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) > 1)));
    }

    /** @return array<string, float> */
    private function idf(): array
    {
        if ($this->idf !== null) {
            return $this->idf;
        }
        $docs = $this->products()->map(fn (Product $p) => $this->tokens((string) $p->name));
        $count = max(1, $docs->count());
        $df = [];
        foreach ($docs as $words) {
            foreach ($words as $w) {
                $df[$w] = ($df[$w] ?? 0) + 1;
            }
        }

        return $this->idf = array_map(fn ($n) => log(($count + 1) / ($n + 0.5)), $df);
    }

    private function maxIdf(): float
    {
        return log(max(1, $this->products()->count()) + 1) + 0.7;
    }

    /** @return array<string, int> */
    private function aliases(): array
    {
        return $this->aliases ??= EtsyProductAlias::query()
            ->get(['shop_id', 'name_hash', 'product_id'])
            ->mapWithKeys(fn ($a) => [$a->shop_id.'|'.$a->name_hash => (int) $a->product_id])
            ->all();
    }

    /** @return Collection<int, Product> */
    private function products(): Collection
    {
        return $this->products ??= Product::query()
            ->withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->get(['id', 'shop_id', 'kind', 'name', 'link', 'etsy_listing_id']);
    }

    private function normalize(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/\b(pdf|pattern|patterns|sewing|tutorial|digital|download|instant|diy|the|and|with|for)\b/u', ' ', $text) ?? $text;

        return trim(preg_replace('/[^a-z0-9а-я]+/u', ' ', $text) ?? $text);
    }
}
