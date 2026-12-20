<?php

namespace App\Services\Search;

use App\Http\Controllers\ShopController;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use App\Services\Catalog\CatalogFilters;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Site search over patterns and blog articles.
 *
 * Every word of the query must be found somewhere in a pattern (name, tags, section,
 * short or full description). Words are matched from the start ("bag" finds "bags"),
 * simple plurals are folded, and synonym groups from config('shop.search.synonyms') are
 * applied. Results are ranked by where the words were found (a hit in the name counts
 * far more than one deep in the description), plus MySQL full-text relevance when available.
 * If no pattern has all the words, patterns with some of them are shown instead.
 *
 * On a page in another language (/de, /fr …) the translations are searched as well as the
 * English texts, accents are ignored ("fur" finds "für") and simple plural endings of that
 * language are folded.
 */
class SiteSearch
{
    /** Query words shorter than this must match a whole word, not the start of one. */
    private const PREFIX_MIN = 5;

    private const WEIGHTS = ['name' => 10, 'tags' => 6, 'sections' => 5, 'keywords' => 4, 'short' => 3, 'body' => 1];

    private const SYNONYM_FACTOR = 0.6;

    /** @var array<string, string> plain-text descriptions, by product id */
    private array $plain = [];

    // ---------------------------------------------------------------- query words

    /**
     * The query split into words; each word carries its search stems (own + synonyms).
     *
     * @return list<array{word: string, stems: array<string, float>}>
     */
    public function terms(string $text): array
    {
        $words = $this->words($text);
        $stop = array_merge(
            config('shop.search.stopwords', []),
            Locales::isDefault() ? [] : config('shop.search.stopwords_locale.'.Locales::current(), []),
        );
        // Single letters ("a", stray "b" from pasted HTML) would match almost everything.
        $words = array_values(array_filter($words, fn ($w) => mb_strlen($w) > 1 || is_numeric($w)));
        $kept = array_values(array_filter($words, fn ($w) => ! in_array($w, $stop, true)));

        // A query made only of common words ("sewing pattern") still searches for them.
        if ($kept === [] && $words !== []) {
            $kept = array_values(array_filter($words, fn ($w) => mb_strlen($w) > 2));
        }

        $terms = [];
        foreach (array_slice(array_unique($kept), 0, 8) as $word) {
            $stems = [self::localStem($word) => 1.0];
            foreach ($this->synonymsOf($word) as $synonym) {
                $stems[self::stem($synonym)] ??= self::SYNONYM_FACTOR;
            }
            $terms[] = ['word' => $word, 'stems' => $stems];
        }

        return $terms;
    }

    /** @return list<string> */
    private function words(string $text): array
    {
        $text = mb_strtolower($text);
        $text = str_replace(["'", '’', '`'], '', $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text);

        return array_values(array_filter(explode(' ', trim($text)), fn ($w) => $w !== ''));
    }

    /** @return list<string> */
    private function synonymsOf(string $word): array
    {
        $stem = self::stem($word);
        $found = [];
        foreach (config('shop.search.synonyms', []) as $group) {
            $stems = array_map(fn ($w) => self::stem($w), $group);
            if (in_array($stem, $stems, true)) {
                $found = array_merge($found, $group);
            }
        }

        return array_values(array_diff(array_unique($found), [$word]));
    }

    /**
     * Plural folding for the page's language. Other languages: accents dropped, then
     * -s / -es (es, pt, fr) and -en / -n / -e (de) cut, so the rest matches as the start of a word.
     */
    public static function localStem(string $word): string
    {
        if (Locales::isDefault()) {
            return self::stem($word);
        }

        $word = self::fold($word);
        $len = mb_strlen($word);

        if (Locales::current() === 'de') {
            return match (true) {
                $len > 5 && preg_match('/(en|er|es)$/', $word) === 1 => mb_substr($word, 0, -2),
                $len > 4 && preg_match('/[ens]$/', $word) === 1 => mb_substr($word, 0, -1),
                default => $word,
            };
        }

        return match (true) {
            $len > 5 && preg_match('/(oes|aes|ies)$/', $word) === 1 => mb_substr($word, 0, -3),
            $len > 5 && preg_match('/[^aeiou]es$/', $word) === 1 => mb_substr($word, 0, -2),
            $len > 3 && preg_match('/[sx]$/', $word) === 1 && ! str_ends_with($word, 'ss') => mb_substr($word, 0, -1),
            default => $word,
        };
    }

    /** Text without accents ("für" → "fur", "ação" → "acao"), for matching in other languages. */
    public static function fold(string $text): string
    {
        return preg_match('/[^\x00-\x7F]/', $text) === 1 ? Str::ascii($text) : $text;
    }

    /** Folds simple English plurals: bags → bag, pouches → pouch, accessories → accessor. */
    public static function stem(string $word): string
    {
        $len = mb_strlen($word);

        return match (true) {
            $len > 4 && str_ends_with($word, 'ies') => mb_substr($word, 0, -3),
            $len > 4 && preg_match('/(ss|x|ch|sh|z)es$/u', $word) === 1 => mb_substr($word, 0, -2),
            $len > 3 && str_ends_with($word, 's') && ! str_ends_with($word, 'ss') => mb_substr($word, 0, -1),
            default => $word,
        };
    }

    // ---------------------------------------------------------------- patterns

    /**
     * Matching patterns, best first. Each product gets a `search_score` attribute.
     *
     * @return array{products: Collection<int, Product>, partial: bool, missing: list<string>}
     */
    public function products(SearchQuery $query): array
    {
        $base = $this->filtered($query);

        if (! $query->hasText()) {
            return ['products' => $this->ordered($base, $query)->get(), 'partial' => false, 'missing' => []];
        }

        $terms = $this->terms($query->text);
        if ($terms === []) {
            return ['products' => $this->ordered($base, $query)->get(), 'partial' => false, 'missing' => []];
        }

        $scored = $this->scored($base, $terms, $query->text);

        $all = $scored->filter(fn (Product $p) => $p->search_hits === count($terms));
        $partial = false;

        if ($all->isEmpty() && count($terms) > 1) {
            $all = $scored->filter(fn (Product $p) => $p->search_hits > 0);
            $partial = $all->isNotEmpty();
        }

        $missing = array_values(array_map(fn ($t) => $t['word'], array_filter(
            $terms,
            fn ($term) => ! $scored->contains(fn (Product $p) => $this->termScore($p, $term['stems']) > 0)
        )));

        return ['products' => $this->sortScored($all, $query), 'partial' => $partial, 'missing' => $missing];
    }

    /**
     * The same matching as the storefront, over any product query (the manager searches drafts too).
     * Products with every word come first; if none has them all, those with some of the words.
     *
     * @return Collection<int, Product> best first, each with `search_score`
     */
    public function rank(Builder $base, string $text): Collection
    {
        $terms = $this->terms($text);
        if ($terms === []) {
            return $base->get();
        }

        $scored = $this->scored($base, $terms, $text);
        $all = $scored->filter(fn (Product $p) => $p->search_hits === count($terms));
        if ($all->isEmpty()) {
            $all = $scored->filter(fn (Product $p) => $p->search_hits > 0);
        }

        return $all->sortByDesc('search_score')->values();
    }

    /** Candidates for the words, each with `search_hits` (words found) and `search_score`. */
    private function scored(Builder $base, array $terms, string $text): Collection
    {
        $candidates = $this->withFullText(
            $base->with(['keywords', 'tags', 'categories'])->where(fn (Builder $q) => $this->anyStemLike($q, $terms)),
            $text
        )->get();

        $phrase = implode(' ', array_column($terms, 'word'));

        return $candidates->map(function (Product $product) use ($terms, $phrase) {
            $perTerm = array_map(fn ($term) => $this->termScore($product, $term['stems']), $terms);
            $product->setAttribute('search_hits', count(array_filter($perTerm)));
            $product->setAttribute('search_score', array_sum($perTerm)
                + (count($terms) > 1 ? $this->phraseBonus($product, $phrase) : 0)
                + min(5.0, (float) ($product->getAttribute('ft_score') ?? 0)));

            return $product;
        });
    }

    /** Published, paid patterns narrowed by section and the catalog filters. */
    public function filtered(SearchQuery $query): Builder
    {
        $builder = Product::query()->shop()->with(ShopController::CARD_RELATIONS);

        if ($query->section !== '') {
            $builder->whereHas('categories', fn ($c) => $c->where('code', $query->section));
        }

        return $query->filters->apply($builder);
    }

    /** Everything the words find in the chosen section, ignoring the filters: the filter panel counts on these. */
    public function withoutFilters(SearchQuery $query): Collection
    {
        return $this->products($query->withFilters(new CatalogFilters()))['products'];
    }

    private function anyStemLike(Builder $q, array $terms): void
    {
        foreach ($terms as $term) {
            foreach (array_keys($term['stems']) as $stem) {
                $like = '%' . addcslashes($stem, '%_\\') . '%';
                $q->orWhere('name', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', $like))
                    ->orWhereHas('keywords', fn ($t) => $t->where('tags.name', 'like', $like))
                    ->orWhereHas('categories', fn ($c) => $c->where('name', 'like', $like));

                if (! Locales::isDefault()) {
                    $q->orWhereExists(fn ($t) => $this->translationLike($t, 'product', 'products.id', $like))
                        ->orWhereHas('tags', fn ($t) => $t->whereExists(fn ($x) => $this->translationLike($x, 'tag', 'tags.id', $like)))
                        ->orWhereHas('keywords', fn ($t) => $t->whereExists(fn ($x) => $this->translationLike($x, 'tag', 'tags.id', $like)))
                        ->orWhereHas('categories', fn ($c) => $c->whereExists(fn ($x) => $this->translationLike($x, 'category', 'categories.id', $like)));
                }
            }
        }
    }

    /** A translation of the record in the page's language that contains the word. */
    private function translationLike($query, string $type, string $idColumn, string $like): void
    {
        $query->selectRaw('1')->from('translations')
            ->where('translations.translatable_type', $type)
            ->whereColumn('translations.translatable_id', $idColumn)
            ->where('translations.locale', Locales::current())
            ->whereNotIn('translations.field', ['meta_title', 'meta_description'])
            ->where('translations.value', 'like', $like);
    }

    /** Translated text first, then the English original, so both languages are found. */
    private static function bothLanguages($model, string $field): string
    {
        $shown = (string) $model->{$field};
        $english = (string) ($model->getAttributes()[$field] ?? '');

        return $shown === $english ? $shown : $shown.' · '.$english;
    }

    /** Adds MySQL full-text relevance as `ft_score` (0 on other databases). */
    private function withFullText(Builder $builder, string $text): Builder
    {
        // Keep columns already chosen (e.g. withCount in the manager); otherwise select the product row.
        if ($builder->getQuery()->columns === null) {
            $builder->select('products.*');
        }

        if ($this->fullTextAvailable()) {
            $builder->selectRaw(
                'MATCH(products.name, products.short_description, products.description) AGAINST (? IN NATURAL LANGUAGE MODE) as ft_score',
                [$text]
            );
        }

        return $builder;
    }

    private function fullTextAvailable(): bool
    {
        static $available = null;

        return $available ??= in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            && rescue(fn () => DB::select("SHOW INDEX FROM products WHERE Key_name = 'products_search_fulltext'") !== [], false, false);
    }

    /** The whole multi-word query found together: in the name, or as one keyword / filter tag. */
    private function phraseBonus(Product $product, string $phrase): float
    {
        $phrase = self::fold($phrase);
        $fields = $this->fields($product);

        if (str_contains(mb_strtolower($fields['name']), $phrase)) {
            return 15;
        }

        $names = collect(explode(' · ', $fields['tags'].' · '.$fields['keywords']))
            ->map(fn ($name) => implode(' ', $this->words((string) $name)));

        return $names->contains(fn ($name) => str_contains($name, $phrase)) ? 12 : 0;
    }

    /** @var array<int, array<string, string>> searchable texts by product id (both languages, accents folded) */
    private array $fieldCache = [];

    /** @return array<string, string> */
    private function fields(Product $product): array
    {
        if (isset($this->fieldCache[$product->id])) {
            return $this->fieldCache[$product->id];
        }

        if (Locales::isDefault()) {
            return $this->fieldCache[$product->id] = [
                'name' => $product->name,
                'tags' => $product->tags->pluck('name')->implode(' · '),
                'sections' => $product->categories->pluck('name')->implode(' · '),
                'keywords' => $product->keywords->pluck('name')->implode(' · '),
                'short' => (string) $product->short_description,
                'body' => $this->plain[$product->id] ??= self::plain((string) $product->description),
            ];
        }

        $names = fn ($items) => $items->map(fn ($m) => self::bothLanguages($m, 'name'))->implode(' · ');
        $english = (string) ($product->getAttributes()['description'] ?? '');

        return $this->fieldCache[$product->id] = array_map(self::fold(...), [
            'name' => self::bothLanguages($product, 'name').' · '.$product->displayName(),
            'tags' => $names($product->tags),
            'sections' => $names($product->categories),
            'keywords' => $names($product->keywords),
            'short' => self::bothLanguages($product, 'short_description'),
            'body' => self::plain((string) $product->description).' · '.self::plain($english),
        ]);
    }

    /** @param  array<string, float>  $stems */
    private function termScore(Product $product, array $stems): float
    {
        $fields = $this->fields($product);

        $best = 0.0;
        foreach ($stems as $stem => $factor) {
            $score = 0;
            foreach ($fields as $field => $value) {
                if (self::matchesWord($value, $stem)) {
                    $score += self::WEIGHTS[$field];
                }
            }
            $best = max($best, $score * $factor);
        }

        return $best;
    }

    /**
     * A query word found in a text. Short words must be the whole word (plural endings allowed):
     * otherwise "spa" would match "Spanish" and "space", "kit" would match "kitchen".
     * Longer words may still be the start of a word ("embroider" → "embroidery").
     */
    public static function matchesWord(string $haystack, string $stem): bool
    {
        if (mb_strlen($stem) >= self::PREFIX_MIN) {
            // German glues words together: "tasche" must also find "Kosmetiktasche".
            if (Locales::current() === 'de') {
                return mb_stripos($haystack, $stem) !== false;
            }

            return self::hasWord($haystack, $stem);
        }

        return $stem !== '' && preg_match(
            '/(?<![\p{L}\p{N}])' . preg_quote($stem, '/') . '(?:s|es|ies)?(?![\p{L}\p{N}])/iu',
            $haystack
        ) === 1;
    }

    public static function hasWord(string $haystack, string $stem): bool
    {
        return $stem !== '' && preg_match('/(?<![\p{L}\p{N}])' . preg_quote($stem, '/') . '/iu', $haystack) === 1;
    }

    public static function plain(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES | ENT_HTML5)));
    }

    private function ordered(Builder $builder, SearchQuery $query): Builder
    {
        return match ($query->effectiveSort()) {
            'popular' => $builder->orderByDesc('sales_count')->orderBy('sort_order'),
            'new' => $builder->orderByDesc('published_at')->orderByDesc('id'),
            'low' => $builder->orderBy('price'),
            'high' => $builder->orderByDesc('price'),
            'az' => $builder->orderBy('name'),
            default => $builder->orderByDesc('is_featured')->orderByDesc('sales_count')->orderBy('sort_order'),
        };
    }

    private function sortScored(Collection $products, SearchQuery $query): Collection
    {
        $sorted = match ($query->effectiveSort()) {
            'popular' => $products->sortBy([['sales_count', 'desc'], ['sort_order', 'asc']]),
            'new' => $products->sortBy([['published_at', 'desc'], ['id', 'desc']]),
            'low' => $products->sortBy(fn ($p) => (float) $p->price),
            'high' => $products->sortByDesc(fn ($p) => (float) $p->price),
            'az' => $products->sortBy(fn ($p) => mb_strtolower($p->name)),
            'featured' => $products->sortBy([['is_featured', 'desc'], ['sales_count', 'desc'], ['sort_order', 'asc']]),
            default => $products->sortBy([['search_score', 'desc'], ['is_featured', 'desc'], ['sales_count', 'desc']]),
        };

        return $sorted->values();
    }

    // ---------------------------------------------------------------- articles

    /** Blog articles matching the words (all of them) or, without words, the chosen tags. */
    public function articles(SearchQuery $query, int $limit = 6): Collection
    {
        $terms = $query->hasText() ? $this->terms($query->text) : [];

        if ($terms === [] && $query->tags === []) {
            return collect();
        }

        $builder = BlogPost::query()->published()->with(['media', 'category', 'tags']);

        if ($terms === []) {
            return $builder->whereHas('tags', fn ($t) => $t->whereIn('code', $query->tags))
                ->latest('published_at')->limit($limit)->get();
        }

        $posts = $builder->where(function (Builder $q) use ($terms) {
            foreach ($terms as $term) {
                foreach (array_keys($term['stems']) as $stem) {
                    $like = '%' . addcslashes($stem, '%_\\') . '%';
                    $q->orWhere('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('body', 'like', $like)
                        ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', $like));
                    if (! Locales::isDefault()) {
                        $q->orWhereExists(fn ($t) => $this->translationLike($t, 'blog_post', 'blog_posts.id', $like))
                            ->orWhereHas('tags', fn ($t) => $t->whereExists(fn ($x) => $this->translationLike($x, 'tag', 'tags.id', $like)));
                    }
                }
            }
        })->get();

        return $posts->map(function (BlogPost $post) use ($terms) {
            $fields = Locales::isDefault() ? [
                10 => $post->title,
                6 => $post->tags->pluck('name')->implode(' · '),
                3 => (string) $post->excerpt,
                1 => self::plain((string) $post->body),
            ] : array_map(self::fold(...), [
                10 => self::bothLanguages($post, 'title'),
                6 => $post->tags->map(fn ($t) => self::bothLanguages($t, 'name'))->implode(' · '),
                3 => self::bothLanguages($post, 'excerpt'),
                1 => self::plain((string) $post->body).' · '.self::plain((string) ($post->getAttributes()['body'] ?? '')),
            ]);
            $total = 0;
            $hits = 0;
            foreach ($terms as $term) {
                $best = 0;
                foreach ($term['stems'] as $stem => $factor) {
                    $s = 0;
                    foreach ($fields as $weight => $value) {
                        $s += self::matchesWord($value, $stem) ? $weight : 0;
                    }
                    $best = max($best, $s * $factor);
                }
                $total += $best;
                $hits += $best > 0 ? 1 : 0;
            }
            $post->setAttribute('search_score', $hits === count($terms) ? $total : 0);

            return $post;
        })->filter(fn ($p) => $p->search_score > 0)->sortByDesc('search_score')->take($limit)->values();
    }

    // ---------------------------------------------------------------- helpers for the page

    /** "Did you mean …?" for words that found nothing at all. */
    public function didYouMean(string $text, array $missing): ?string
    {
        if ($missing === []) {
            return null;
        }

        $vocabulary = $this->vocabulary();
        $changed = false;
        $words = $this->words($text);

        foreach ($words as $i => $word) {
            if (! in_array($word, $missing, true) || mb_strlen($word) < 3) {
                continue;
            }
            $best = null;
            $bestDistance = PHP_INT_MAX;
            foreach ($vocabulary as $candidate) {
                $distance = levenshtein($word, $candidate);
                if ($distance < $bestDistance) {
                    [$best, $bestDistance] = [$candidate, $distance];
                }
            }
            if ($best !== null && $bestDistance > 0 && $bestDistance <= (mb_strlen($word) >= 6 ? 2 : 1)) {
                $words[$i] = $best;
                $changed = true;
            }
        }

        return $changed ? implode(' ', $words) : null;
    }

    /** @return list<string> words used in pattern names, tags and sections */
    private function vocabulary(): array
    {
        $texts = Product::query()->shop()->pluck('name')
            ->merge(Tag::query()->pluck('name'))
            // smm-admin keywords of shop patterns, so "did you mean" knows their words too.
            ->merge(Tag::query()->withoutGlobalScope('filter')->where('type', 'keyword')
                ->whereHas('products', fn ($q) => $q->shop())->pluck('name'))
            ->merge(Category::query()->where('is_active', true)->pluck('name'));

        if (! Locales::isDefault()) {
            $texts = $texts->merge(DB::table('translations')->where('locale', Locales::current())
                ->whereIn('translatable_type', ['product', 'tag', 'category'])
                ->whereIn('field', ['name', 'display_name'])->pluck('value'));
        }

        return $texts->flatMap(fn ($t) => $this->words($t))
            ->filter(fn ($w) => mb_strlen($w) >= 3 && ! is_numeric($w))
            ->unique()->values()->all();
    }

    /**
     * Quick suggestions while typing in the header search box.
     *
     * @return array{tags: array, sections: array, products: array}
     */
    public function suggest(string $text): array
    {
        $terms = $this->terms($text);
        if ($terms === []) {
            return ['tags' => [], 'sections' => [], 'products' => []];
        }

        $matchesAll = fn (string $name) => collect($terms)->every(
            fn ($term) => collect(array_keys($term['stems']))->contains(fn ($stem) => self::hasWord(self::fold($name), $stem))
        );

        $tags = Tag::query()->whereIn('group', ['purpose', 'style', 'material'])
            ->whereHas('products', fn ($q) => $q->shop())->withCount(['products' => fn ($q) => $q->shop()])
            ->orderByDesc('products_count')->get()
            ->filter(fn (Tag $tag) => $matchesAll($tag->name))->take(4)
            ->map(fn (Tag $tag) => [
                'label' => $tag->name,
                'count' => $tag->products_count,
                'url' => CatalogFilters::tagUrl($tag) ?? route('search', ['q' => $tag->name]),
            ])->values()->all();

        $sections = Category::query()->where('is_active', true)->orderBy('sort_order')->get()
            ->filter(fn (Category $c) => $matchesAll($c->name))->take(3)
            ->map(fn (Category $c) => ['label' => $c->name, 'url' => route('shop.category', $c)])->values()->all();

        $products = $this->products(new SearchQuery(text: $text))['products']->take(5)
            ->map(fn (Product $p) => [
                'label' => $p->displayName(),
                'price' => $p->hasPrice() ? $p->formattedPrice() : null,
                'image' => $p->mainImageMedia()?->card_url,
                'url' => route('shop.show', $p),
            ])->values()->all();

        return compact('tags', 'sections', 'products');
    }
}
