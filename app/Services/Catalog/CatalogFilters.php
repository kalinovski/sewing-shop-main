<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Storefront filters shared by the catalog and the search page.
 *
 * URL: ?level=beginner&time=quick,evening&size=small&purpose=travel&style=coquette
 *      &material=corduroy&lang=de&avoid=zipper,snaps&price_min=5&price_max=12
 *
 * Every choice narrows the list: a pattern must have all chosen tags (Travel and Phone).
 * Skill level, sewing time and size hold one value per pattern, so there only one can be chosen.
 * "avoid" hides patterns that have any of the chosen construction tags (No zipper…).
 */
final class CatalogFilters
{
    /** URL parameter => product column. */
    public const FIELDS = ['level' => 'skill_level', 'time' => 'sew_time', 'size' => 'size'];

    /** URL parameter => tag group. */
    public const TAG_GROUPS = ['purpose' => 'purpose', 'style' => 'style', 'material' => 'material', 'lang' => 'language'];

    public const LABELS = [
        'level' => 'Skill level',
        'time' => 'Sewing time',
        'size' => 'Finished size',
        'avoid' => 'Hide patterns with',
        'purpose' => 'What it is for',
        'style' => 'Style',
        'material' => 'Fabric',
        'lang' => 'Instructions in',
        'price' => 'Price',
    ];

    /** Order of the groups in the filter panel. */
    public const ORDER = ['level', 'time', 'size', 'avoid', 'purpose', 'style', 'material', 'lang', 'price'];

    /** @var array<string, list<string>> */
    public array $values;

    /** @var Collection<string, Tag>|null shopper tags by code, loaded once */
    private static ?Collection $tags = null;

    /** @param  array<string, list<string>>  $values  keyed by URL parameter (FIELDS, TAG_GROUPS, 'avoid') */
    public function __construct(array $values = [], public readonly ?float $priceMin = null, public readonly ?float $priceMax = null)
    {
        $this->values = array_filter($values, fn ($list) => $list !== []);
    }

    public static function fromRequest(Request $request): self
    {
        $values = [];
        foreach ([...array_keys(self::FIELDS), ...array_keys(self::TAG_GROUPS), 'avoid'] as $param) {
            $values[$param] = self::listFrom($request->input($param));
        }

        // "hard" was renamed to "advanced".
        $values['level'] = array_map(fn ($v) => $v === 'hard' ? 'advanced' : $v, $values['level']);

        // Old links: ?tag=travel and ?tags[]=travel put a tag into its own group.
        foreach ([...self::listFrom($request->input('tag')), ...self::listFrom($request->input('tags'))] as $code) {
            $param = self::paramForTag($code);
            if ($param !== null && $param !== 'avoid') {
                $values[$param][] = $code;
            }
        }

        $allowed = [
            'level' => array_keys(Product::SKILL_LEVELS),
            'time' => array_keys(Product::SEW_TIMES),
            'size' => array_keys(Product::SIZES),
        ];
        foreach ($values as $param => $list) {
            $list = array_values(array_unique($list));
            if (isset($allowed[$param])) {
                $list = array_slice(array_values(array_intersect($list, $allowed[$param])), 0, 1);
            } elseif ($param === 'avoid') {
                $list = array_values(array_filter($list, fn ($code) => self::tags()->get($code)?->avoidable === true));
            } else {
                $list = array_values(array_filter($list, fn ($code) => self::tags()->get($code)?->group === self::TAG_GROUPS[$param]));
            }
            $values[$param] = $list;
        }

        $price = fn (string $key) => is_numeric($request->input($key)) && (float) $request->input($key) >= 0 ? (float) $request->input($key) : null;

        return new self($values, $price('price_min'), $price('price_max'));
    }

    /** @return list<string> from "a,b" or ['a', 'b'] */
    private static function listFrom(mixed $input): array
    {
        $items = is_array($input) ? $input : explode(',', (string) $input);

        return array_values(array_filter(
            array_map(fn ($v) => is_string($v) ? mb_strtolower(trim($v)) : '', $items),
            fn ($v) => $v !== '' && preg_match('/^[a-z0-9-]{1,80}$/', $v) === 1
        ));
    }

    /** @return Collection<string, Tag> */
    public static function tags(): Collection
    {
        return self::$tags ??= Tag::query()->whereNotNull('group')->orderBy('name')->get()->keyBy('code');
    }

    /** The URL parameter a tag belongs to ("lang" for German, "avoid"-able construction tags → null for include). */
    public static function paramForTag(string $code): ?string
    {
        $tag = self::tags()->get($code);
        if (! $tag) {
            return null;
        }
        if ($tag->group === 'construction') {
            return $tag->avoidable ? 'avoid' : null;
        }

        return array_search($tag->group, self::TAG_GROUPS, true) ?: null;
    }

    /** Link to the catalog showing patterns with this tag, or null when the tag is not a catalog filter. */
    public static function tagUrl(Tag $tag): ?string
    {
        $param = self::paramForTag($tag->code);

        return $param !== null && $param !== 'avoid' ? route('shop.index', [$param => $tag->code]) : null;
    }

    // ------------------------------------------------------------------ state

    public function isEmpty(): bool
    {
        return $this->values === [] && $this->priceMin === null && $this->priceMax === null;
    }

    public function has(string $param, string $value): bool
    {
        return in_array($value, $this->values[$param] ?? [], true);
    }

    /** @return list<string> */
    public function get(string $param): array
    {
        return $this->values[$param] ?? [];
    }

    /** Codes of every chosen include tag (purpose, style, material, language). */
    public function tagCodes(): array
    {
        return array_values(array_merge(...array_map(fn ($p) => $this->get($p), array_keys(self::TAG_GROUPS))));
    }

    public function toggle(string $param, string $value): self
    {
        $list = $this->get($param);
        if (isset(self::FIELDS[$param])) {
            // One value per pattern: a new choice replaces the old one.
            $list = in_array($value, $list, true) ? [] : [$value];
        } else {
            $list = in_array($value, $list, true) ? array_values(array_diff($list, [$value])) : [...$list, $value];
        }

        return new self([...$this->values, $param => $list], $this->priceMin, $this->priceMax);
    }

    public function without(string $param): self
    {
        if ($param === 'price') {
            return new self($this->values);
        }
        $values = $this->values;
        unset($values[$param]);

        return new self($values, $this->priceMin, $this->priceMax);
    }

    /** URL parameters (comma lists), ready for route(). */
    public function params(): array
    {
        $params = array_map(fn ($list) => implode(',', $list), $this->values);
        if ($this->priceMin !== null) {
            $params['price_min'] = self::number($this->priceMin);
        }
        if ($this->priceMax !== null) {
            $params['price_max'] = self::number($this->priceMax);
        }

        return $params;
    }

    public static function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /**
     * Chosen values for the "Your choices" row: [param, value, label].
     *
     * @return list<array{param: string, value: string, label: string}>
     */
    public function chosen(): array
    {
        $out = [];
        foreach (self::ORDER as $param) {
            if ($param === 'price') {
                if ($this->priceMin !== null || $this->priceMax !== null) {
                    $out[] = ['param' => 'price', 'value' => '', 'label' => $this->priceLabel()];
                }
                continue;
            }
            foreach ($this->get($param) as $value) {
                $label = $this->label($param, $value);
                $out[] = ['param' => $param, 'value' => $value, 'label' => $param === 'avoid' ? 'No ' . mb_strtolower($label) : $label];
            }
        }

        return $out;
    }

    private function priceLabel(): string
    {
        return match (true) {
            $this->priceMin !== null && $this->priceMax !== null => '$' . self::number($this->priceMin) . ' – $' . self::number($this->priceMax),
            $this->priceMin !== null => 'From $' . self::number($this->priceMin),
            default => 'Up to $' . self::number($this->priceMax),
        };
    }

    public function label(string $param, string $value): string
    {
        return match ($param) {
            'level' => Product::SKILL_LEVELS[$value] ?? $value,
            'time' => Product::SEW_TIMES[$value] ?? $value,
            'size' => Product::SIZES[$value] ?? $value,
            default => self::tags()->get($value)?->name ?? $value,
        };
    }

    // ------------------------------------------------------------------ filtering

    /** Narrows a product query; $except leaves one filter out (for counting its options). */
    public function apply(Builder $query, ?string $except = null): Builder
    {
        foreach (self::FIELDS as $param => $column) {
            if ($param !== $except && $this->get($param) !== []) {
                $query->whereIn($query->qualifyColumn($column), $this->get($param));
            }
        }

        foreach (array_keys(self::TAG_GROUPS) as $param) {
            if ($param !== $except && $this->get($param) !== []) {
                foreach ($this->get($param) as $code) {
                    $query->whereHas('tags', fn ($t) => $t->where('tags.code', $code));
                }
            }
        }

        if ($except !== 'avoid' && $this->get('avoid') !== []) {
            $codes = $this->get('avoid');
            $query->whereDoesntHave('tags', fn ($t) => $t->whereIn('tags.code', $codes));
        }

        if ($except !== 'price') {
            // A price of 0 means "not set yet", so it never matches a price filter.
            if ($this->priceMin !== null || $this->priceMax !== null) {
                $query->where($query->qualifyColumn('price'), '>', 0);
            }
            if ($this->priceMin !== null) {
                $query->where($query->qualifyColumn('price'), '>=', $this->priceMin);
            }
            if ($this->priceMax !== null) {
                $query->where($query->qualifyColumn('price'), '<=', $this->priceMax);
            }
        }

        return $query;
    }

    /** The same test as apply(), on a loaded product (its tags loaded). */
    public function matches(Product $product, ?string $except = null): bool
    {
        foreach (self::FIELDS as $param => $column) {
            if ($param !== $except && $this->get($param) !== [] && ! in_array($product->{$column}, $this->get($param), true)) {
                return false;
            }
        }

        $codes = $product->tags->pluck('code')->all();
        foreach (array_keys(self::TAG_GROUPS) as $param) {
            if ($param !== $except && array_diff($this->get($param), $codes) !== []) {
                return false;
            }
        }

        if ($except !== 'avoid' && array_intersect($codes, $this->get('avoid')) !== []) {
            return false;
        }

        if ($except !== 'price' && ($this->priceMin !== null || $this->priceMax !== null)) {
            $price = (float) $product->price;
            if ($price <= 0 || ($this->priceMin !== null && $price < $this->priceMin) || ($this->priceMax !== null && $price > $this->priceMax)) {
                return false;
            }
        }

        return true;
    }

    /**
     * The filter panel: for each group its options with how many patterns each would show.
     * A count is taken with every other filter applied, so it is what you get after clicking.
     *
     * @param  Collection<int, Product>  $products  everything in scope (section, collection, search words), tags loaded
     * @return list<array{param: string, label: string, options: list<array{value: string, label: string, count: int, on: bool}>, price?: array}>
     */
    public function panel(Collection $products): array
    {
        $groups = [];

        foreach (self::ORDER as $param) {
            if ($param === 'price') {
                $prices = $products->filter(fn (Product $p) => $this->matches($p, 'price'))->pluck('price')->map(fn ($v) => (float) $v)->filter(fn ($v) => $v > 0);
                if ($prices->isNotEmpty()) {
                    $groups[] = ['param' => 'price', 'label' => self::LABELS['price'], 'options' => [],
                        'price' => ['min' => floor($prices->min()), 'max' => ceil($prices->max())]];
                }
                continue;
            }

            // Level, time and size: a click replaces the value, so count without it.
            // Tags: a click adds one more condition, so count on what is shown now.
            $pool = $products->filter(fn (Product $p) => $this->matches($p, isset(self::FIELDS[$param]) ? $param : null));

            $options = match (true) {
                isset(self::FIELDS[$param]) => collect(match ($param) {
                    'level' => Product::SKILL_LEVELS, 'time' => Product::SEW_TIMES, default => Product::SIZES,
                })->map(fn ($label, $value) => [
                    'value' => $value,
                    'label' => $label,
                    'count' => $pool->where(self::FIELDS[$param], $value)->count(),
                ])->values(),
                $param === 'avoid' => self::tags()->filter(fn (Tag $t) => $t->avoidable)->map(fn (Tag $t) => [
                    'value' => $t->code,
                    'label' => $t->name,
                    // Patterns left after hiding this one too.
                    'count' => $pool->filter(fn (Product $p) => ! $p->tags->contains('code', $t->code))->count(),
                    'has' => $pool->filter(fn (Product $p) => $p->tags->contains('code', $t->code))->count(),
                ])->filter(fn ($o) => $o['has'] > 0 || $this->has('avoid', $o['value']))->values(),
                default => self::tags()->filter(fn (Tag $t) => $t->group === self::TAG_GROUPS[$param])->map(fn (Tag $t) => [
                    'value' => $t->code,
                    'label' => $t->name,
                    'count' => $pool->filter(fn (Product $p) => $p->tags->contains('code', $t->code))->count(),
                ])->sortByDesc('count')->values(),
            };

            $options = $options
                ->map(fn ($o) => [...$o, 'on' => $this->has($param, $o['value']), 'single' => isset(self::FIELDS[$param])])
                ->filter(fn ($o) => $o['on'] || ($param === 'avoid' ? $o['has'] > 0 : $o['count'] > 0))
                ->values()
                ->all();

            // English: every pattern has it. Shown ticked and locked with the full count,
            // so nobody wonders whether a pattern comes in English.
            if ($param === 'lang' && $pool->isNotEmpty()) {
                array_unshift($options, ['value' => 'english', 'label' => __('English'), 'count' => $pool->count(), 'on' => true, 'single' => false, 'fixed' => true]);
                $groups[] = ['param' => $param, 'label' => self::LABELS[$param], 'options' => $options];

                continue;
            }

            // A group with a single possible choice that is not chosen tells the shopper nothing.
            if (count($options) > 1 || collect($options)->contains('on', true) || ($param === 'avoid' && $options !== [])) {
                $groups[] = ['param' => $param, 'label' => self::LABELS[$param], 'options' => $options];
            }
        }

        return $groups;
    }
}
