<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\ProductRequest;
use App\Http\Resources\Manager\ProductResource;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Models\Shop;
use App\Models\Tag;
use App\Services\Marketing\FilterTagSuggester;
use App\Services\Marketing\TagKeywordGenerator;
use App\Services\Search\SiteSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ProductController extends Controller
{
    /**
     * The catalog list: cards with shop, counters and links; search works like the storefront search.
     * Filters: shop_ids[] (+ include_unknown for products without a shop), q, category, skill_level,
     * is_published, is_free, is_bundle, exclude.
     */
    public function index(Request $request, SiteSearch $search): AnonymousResourceCollection|\Illuminate\Http\JsonResponse
    {
        $perPage = min(100, max(1, (int) $request->integer('per_page', 12)));
        $page = max(1, (int) $request->integer('page', 1));

        $query = Product::query()
            ->with(['categories', 'media', 'externalLinks', 'tags', 'shop:id,name,code,color'])
            // Bundles: files of their products count too.
            ->with(['bundleItems' => fn ($q) => $q->select('products.id')->withCount([
                'assets as source_assets_count' => fn ($a) => $a->where('kind', 'source'),
                'assets as pdf_assets_count' => fn ($a) => $a->where('kind', 'pdf'),
            ])])
            ->withCount([
                'media', 'tags', 'keywords',
                // Attached working files (sources, sale PDFs, others), shown read-only in the catalog list.
                'assets as source_assets_count' => fn ($q) => $q->where('kind', 'source'),
                'assets as pdf_assets_count' => fn ($q) => $q->where('kind', 'pdf'),
                'assets as other_assets_count' => fn ($q) => $q->where('kind', 'other'),
            ]);

        if ($request->has('shop_ids') || $request->boolean('include_unknown')) {
            $shopIds = array_values(array_filter(array_map('intval', (array) $request->input('shop_ids', []))));
            $unknown = $request->boolean('include_unknown');
            $query->where(function ($builder) use ($shopIds, $unknown) {
                $builder->whereIn('shop_id', $shopIds ?: [0]);
                if ($unknown) {
                    $builder->orWhereNull('shop_id');
                }
            });
        }

        if ($request->filled('exclude')) {
            $query->whereKeyNot((int) $request->integer('exclude'));
        }

        if ($request->filled('category')) {
            $category = $request->string('category')->toString();
            $query->whereHas('categories', function ($builder) use ($category) {
                if (is_numeric($category)) {
                    $builder->where('categories.id', (int) $category);
                } else {
                    $builder->where('categories.code', $category);
                }
            });
        }

        if ($request->filled('skill_level')) {
            $query->where('skill_level', $request->string('skill_level')->toString());
        }

        foreach (['is_published', 'is_free', 'is_bundle'] as $flag) {
            if ($request->filled($flag)) {
                $query->where($flag, $request->boolean($flag));
            }
        }

        // Housekeeping filters: products still missing their working files.
        if ($request->boolean('no_sources')) {
            $query->missingAssets('source');
        }
        if ($request->boolean('no_pdf')) {
            $query->missingAssets('pdf');
        }
        // Bundles with no products attached yet.
        if ($request->boolean('empty_bundle')) {
            $query->where('is_bundle', true)->whereDoesntHave('bundleItems');
        }
        // No site filter tags at all: the card shows «Фильтров нет».
        if ($request->boolean('no_filters')) {
            $query->whereDoesntHave('tags');
        }

        $text = trim($request->string('q')->toString());
        $this->withSales($query);
        // Sorting: a field and a direction. With a search and no explicit field the list stays ranked by relevance.
        $sortField = array_key_exists($request->string('sort')->toString(), self::SORTS) ? $request->string('sort')->toString() : null;
        $sortDir = $request->string('dir')->toString() === 'asc' ? 'asc' : 'desc';
        $sortColumn = self::SORTS[$sortField ?? 'updated'];

        // The whole ordered list of ids (no paging): «‹ ›» browsing on the product page.
        if ($request->boolean('ids_only')) {
            $number = ltrim($text, '№# ');
            $ids = match (true) {
                $text === '' => (clone $query)->setEagerLoads([])->orderBy($sortColumn, $sortDir)->orderByDesc('products.id')->pluck('id'),
                ctype_digit($number) && (clone $query)->whereKey((int) $number)->exists() => collect([(int) $number]),
                default => $this->sortRanked($search->rank($query, $text), $sortField, $sortDir)->pluck('id'),
            };

            return response()->json(['ids' => $ids->values()]);
        }

        if ($text === '') {
            $paginator = $query->orderBy($sortColumn, $sortDir)->orderByDesc('products.id')->paginate($perPage)->withQueryString();
        } else {
            // "71" / "№71" opens the product by its number.
            $number = ltrim($text, '№# ');
            $ranked = ctype_digit($number) && ($byId = (clone $query)->whereKey((int) $number)->get())->isNotEmpty()
                ? $byId
                : $this->sortRanked($search->rank($query, $text), $sortField, $sortDir);

            $paginator = new LengthAwarePaginator(
                $ranked->forPage($page, $perPage)->values(),
                $ranked->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()],
            );
        }

        return ProductResource::collection($paginator)->additional([
            'meta' => ['has_more' => $paginator->hasMorePages()],
        ]);
    }

    /** Catalog sort fields → columns (the sales ones come from withSales()). */
    private const SORTS = [
        'updated' => 'updated_at',
        'created' => 'created_at',
        'name' => 'name',
        'price' => 'price',
        'id' => 'id',
        'units' => 'sales_units',
        'revenue' => 'sales_revenue',
        'units_30' => 'sales_units_30',
        'last_sale' => 'last_sold_at',
    ];

    /** Etsy sales per product: all-time units and paid revenue, units in the last 30 days, the last sale. */
    private function withSales($query): void
    {
        $sold = 'COALESCE(o.order_datetime, o.email_datetime)';
        $paid = 'COALESCE(i.line_total, 0) * CASE WHEN o.original_total > 0
            THEN GREATEST(0, (o.order_total - COALESCE(o.tax_amount, 0)) / o.original_total) ELSE 1 END';
        $base = fn (string $select) => DB::table('etsy_order_items as i')
            ->join('etsy_orders as o', 'o.id', '=', 'i.order_id')
            ->whereColumn('i.product_id', 'products.id')
            ->selectRaw($select);

        $query->addSelect([
            'sales_units' => $base('COALESCE(SUM(i.quantity), 0)'),
            'sales_revenue' => $base("COALESCE(SUM($paid), 0)"),
            'sales_units_30' => $base('COALESCE(SUM(i.quantity), 0)')->whereRaw("$sold >= ?", [now()->subDays(30)]),
            'last_sold_at' => $base("MAX($sold)"),
        ]);
    }

    private function sortRanked($ranked, ?string $field, string $dir)
    {
        if ($field === null) {
            return $ranked;
        }
        $column = self::SORTS[$field];
        $sorted = $ranked->sortBy(
            fn ($p) => in_array($column, ['name'], true) ? mb_strtolower((string) $p->{$column}) : ($p->{$column} instanceof \DateTimeInterface ? $p->{$column}->getTimestamp() : $p->{$column}),
            SORT_REGULAR,
            $dir === 'desc',
        );

        return $sorted->values();
    }

    /** Bulk actions from the catalog toolbar. */
    public function batch(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['publish', 'unpublish', 'assign_shop', 'assign_collection', 'filters', 'delete'])],
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'shop_id' => ['required_if:action,assign_shop', 'nullable', 'integer', Rule::exists('shops', 'id')->where('kind', 'store')],
            // 0 = take the products out of any collection.
            'collection_id' => ['required_if:action,assign_collection', 'nullable', 'integer', 'min:0'],
            // Site filters: a missing key leaves the value as it is, an empty string clears it.
            'skill_level' => ['sometimes', 'nullable', Rule::in(['', ...array_keys(Product::SKILL_LEVELS)])],
            'sew_time' => ['sometimes', 'nullable', Rule::in(['', ...array_keys(Product::SEW_TIMES)])],
            'size' => ['sometimes', 'nullable', Rule::in(['', ...array_keys(Product::SIZES)])],
            'add_tag_ids' => ['sometimes', 'array'],
            'add_tag_ids.*' => ['integer', Rule::exists('tags', 'id')->where('type', 'filter')],
            'remove_tag_ids' => ['sometimes', 'array'],
            'remove_tag_ids.*' => ['integer'],
        ], [
            'shop_id.required_if' => 'Выберите магазин.',
            'shop_id.exists' => 'Магазин не найден.',
            'collection_id.required_if' => 'Выберите коллекцию.',
        ]);

        $collection = null;
        if ($data['action'] === 'assign_collection' && (int) $data['collection_id'] > 0) {
            $collection = Collection::query()->find((int) $data['collection_id']);
            if (! $collection) {
                return response()->json(['message' => 'Коллекция не найдена.', 'errors' => ['collection_id' => ['Коллекция не найдена.']]], 422);
            }
        }

        $products = Product::query()->whereKey($data['ids'])->get();

        if ($data['action'] === 'filters') {
            return $this->batchFilters($products, $request, $data);
        }

        foreach ($products as $product) {
            match ($data['action']) {
                'publish' => $product->forceFill(['is_published' => true, 'published_at' => $product->published_at ?? now()])->save(),
                'unpublish' => $product->forceFill(['is_published' => false])->save(),
                'assign_shop' => $product->forceFill(['shop_id' => (int) $data['shop_id']])->save(),
                // The text copy is what smm-admin reads.
                'assign_collection' => $product->forceFill(['collection_id' => $collection?->id, 'collection' => $collection?->name])->save(),
                'delete' => $product->delete(),
                'filters' => null,
            };
        }

        return response()->json([
            'affected' => $products->count(),
            'message' => match ($data['action']) {
                'publish' => 'Опубликовано: '.$products->count(),
                'unpublish' => 'Снято с публикации: '.$products->count(),
                'assign_shop' => 'Магазин назначен: '.$products->count(),
                'assign_collection' => $collection
                    ? 'Коллекция «'.$collection->name.'» назначена: '.$products->count()
                    : 'Убрано из коллекций: '.$products->count(),
                'delete' => 'Удалено: '.$products->count(),
                'filters' => '',
            },
        ]);
    }

    /** Bulk site filters: set level/time/size, add and remove filter tags; everything else stays. */
    private function batchFilters(\Illuminate\Database\Eloquent\Collection $products, Request $request, array $data): JsonResponse
    {
        $fields = collect(['skill_level', 'sew_time', 'size'])
            ->filter(fn ($field) => $request->has($field))
            ->mapWithKeys(fn ($field) => [$field => ($data[$field] ?? '') === '' ? null : $data[$field]])
            ->all();
        $add = array_values(array_unique(array_map('intval', $data['add_tag_ids'] ?? [])));
        $remove = array_values(array_diff(array_map('intval', $data['remove_tag_ids'] ?? []), $add));

        if ($fields === [] && $add === [] && $remove === []) {
            return response()->json(['message' => 'Нечего менять: ничего не выбрано.'], 422);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($products, $fields, $add, $remove) {
            foreach ($products as $product) {
                if ($fields !== []) {
                    $product->forceFill($fields);
                }
                if ($add !== []) {
                    $product->tags()->syncWithoutDetaching($add);
                }
                if ($remove !== []) {
                    $product->tags()->detach($remove);
                }
                // Touch even when only tags changed, so "updated" sorting and caches see it.
                $product->updated_at = now();
                $product->save();
            }
        });

        $parts = [];
        if ($fields !== []) {
            $parts[] = 'поля: '.count($fields);
        }
        if ($add !== []) {
            $parts[] = 'добавлено тегов: '.count($add);
        }
        if ($remove !== []) {
            $parts[] = 'снято тегов: '.count($remove);
        }

        return response()->json([
            'affected' => $products->count(),
            'message' => 'Фильтры обновлены у товаров: '.$products->count().' ('.implode(', ', $parts).').',
        ]);
    }

    /** Keyword ideas from Gemini for a title/description (preview in the product form, nothing is saved). */
    public function suggestKeywords(Request $request, TagKeywordGenerator $generator): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:20000'],
            'exclude' => ['nullable', 'array', 'max:100'],
            'exclude.*' => ['string', 'max:100'],
        ]);

        try {
            $keywords = $generator->generate(
                $data['title'],
                SiteSearch::plain((string) ($data['description'] ?? '')),
                $data['exclude'] ?? [],
            );
        } catch (Throwable $e) {
            return response()->json(['message' => 'Не удалось получить ключевые слова: '.$e->getMessage()], 422);
        }

        return response()->json(['keywords' => $keywords]);
    }

    /** Generates keywords for a product that has none and saves them (the tag icon on a catalog card). */
    public function generateKeywords(int $product, TagKeywordGenerator $generator): JsonResponse
    {
        $model = Product::query()->findOrFail($product);
        $existing = $model->keywords()->pluck('tags.name')->all();

        try {
            $keywords = $generator->generate($model->name, SiteSearch::plain((string) $model->description), $existing);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Не удалось получить ключевые слова: '.$e->getMessage()], 422);
        }

        $this->syncTagIds($model, 'keywords', $this->keywordIds([...$existing, ...$keywords]));

        return response()->json([
            'keyword_names' => $model->keywords()->pluck('tags.name')->values(),
            'keywords_count' => $model->keywords()->count(),
        ]);
    }

    /** Gemini picks site filters from the existing list and adds them to the product (filter icon on a catalog card). */
    public function generateFilters(int $product, FilterTagSuggester $suggester): JsonResponse
    {
        $model = Product::query()->findOrFail($product);
        $filters = Tag::query()->orderBy('name')->pluck('name', 'code')->all();

        try {
            $codes = $suggester->suggest($model->name, SiteSearch::plain((string) $model->description), $filters);
        } catch (Throwable $e) {
            return response()->json(['message' => 'Не удалось подобрать фильтры: '.$e->getMessage()], 422);
        }

        $current = $model->tags()->pluck('tags.id')->all();
        $picked = Tag::query()->whereIn('code', $codes)->pluck('id')->all();
        $added = array_values(array_diff($picked, $current));
        $this->syncTagIds($model, 'tags', [...$current, ...$added]);

        return response()->json([
            'added' => Tag::query()->whereIn('id', $added)->orderBy('name')->pluck('name')->values(),
            'tag_names' => $model->tags()->orderBy('tags.name')->pluck('tags.name')->values(),
            'tags_count' => $model->tags()->count(),
            'filter_tags' => ProductResource::filterTags($model->tags()->get()),
        ]);
    }

    public function show(int $product): ProductResource
    {
        $model = Product::query()
            ->with(['categories', 'media', 'externalLinks', 'files', 'tags', 'keywords', 'relatedProducts.media', 'relatedProducts.categories'])
            ->findOrFail($product);

        return new ProductResource($model);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $product = new Product;
        $this->fillProduct($product, $request);
        $product->save();

        $this->syncRelations($product, $request);

        $product->load(['categories', 'media', 'externalLinks', 'tags', 'keywords', 'relatedProducts.media', 'relatedProducts.categories']);

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ProductRequest $request, int $product): ProductResource
    {
        $model = Product::query()->findOrFail($product);

        $this->fillProduct($model, $request);
        $model->save();

        $this->syncRelations($model, $request);

        $model->load(['categories', 'media', 'externalLinks', 'tags', 'keywords', 'relatedProducts.media', 'relatedProducts.categories']);

        return new ProductResource($model);
    }

    public function destroy(int $product): JsonResponse
    {
        $model = Product::query()->findOrFail($product);
        $model->delete();

        return response()->json([
            'message' => 'Товар удалён.',
        ]);
    }

    public function meta(): JsonResponse
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name']);

        $shops = Shop::query()
            ->active()
            ->orderBy('sort_order')
            ->get(['id', 'code', 'name', 'color']);

        $tags = Tag::query()->orderBy('name')->get(['id', 'code', 'name', 'group', 'avoidable']);
        $options = fn (array $list) => collect($list)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        $collections = Collection::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'categories' => $categories,
            'shops' => $shops,
            'tags' => $tags,
            'collections' => $collections,
            'skill_levels' => $options(Product::SKILL_LEVELS),
            'sew_times' => $options(Product::SEW_TIMES),
            'sizes' => $options(Product::SIZES),
            'tag_groups' => collect(Tag::GROUPS)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'print_formats_default' => (string) config('shop.print_formats_default'),
        ]);
    }

    private function fillProduct(Product $product, ProductRequest $request): void
    {
        $data = $request->validated();
        $categoryIds = $data['category_ids'] ?? [];
        $primaryCategoryId = $categoryIds[0] ?? null;

        $product->fill([
            'shop_id' => $data['shop_id'],
            'code' => $data['code'],
            'name' => $data['name'],
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'compare_price' => $data['compare_price'] ?? null,
            'currency' => $data['currency'] ?? 'USD',
            'skill_level' => $data['skill_level'] ?? null,
            'sew_time' => $data['sew_time'] ?? null,
            'size' => $data['size'] ?? null,
            'is_free' => $data['is_free'] ?? false,
            'is_bundle' => $data['is_bundle'] ?? false,
            'collection_id' => $data['collection_id'] ?? null,
            // Text copy for smm-admin.
            'collection' => isset($data['collection_id'])
                ? Collection::query()->whereKey($data['collection_id'])->value('name')
                : null,
            'is_published' => $data['is_published'] ?? false,
            'is_featured' => $data['is_featured'] ?? false,
            'sort_order' => $data['sort_order'] ?? 0,
            'meta_title' => $data['meta_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
            'category_id' => $primaryCategoryId,
            'published_at' => ($data['is_published'] ?? false)
                ? ($product->published_at ?? now())
                : null,
        ]);

        // Empty = the storefront shows config('shop.print_formats_default').
        if (array_key_exists('print_formats', $data)) {
            $product->print_formats = trim((string) $data['print_formats']) ?: null;
        }
    }

    private function syncRelations(Product $product, ProductRequest $request): void
    {
        $categoryIds = $request->validated('category_ids') ?? [];
        $sync = [];

        foreach ($categoryIds as $index => $categoryId) {
            $sync[$categoryId] = ['sort_order' => $index];
        }

        $product->categories()->sync($sync);

        $this->syncLink($product, 'etsy', 'Buy on Etsy', $request->validated('etsy_url'));
        // smm-admin reads the listing from `link` (same catalog, same database).
        if ($etsy = $request->validated('etsy_url')) {
            $product->forceFill([
                'link' => $etsy,
                'etsy_listing_id' => preg_match('~/listing/(\d+)~', $etsy, $m) ? (int) $m[1] : $product->etsy_listing_id,
            ])->save();
        }
        $this->syncLink($product, 'youtube', 'Watch tutorial', $request->validated('youtube_url'));
        $this->syncRelatedProducts($product, $request->validated('related_product_ids') ?? []);

        // Filters and keywords share the taggables table: each list only touches its own type.
        if ($request->has('tag_ids')) {
            $this->syncTagIds($product, 'tags', array_map('intval', $request->validated('tag_ids') ?? []));
        }
        if ($request->has('keyword_names')) {
            $this->syncTagIds($product, 'keywords', $this->keywordIds($request->validated('keyword_names') ?? []));
        }
    }

    /** @param  list<string>  $names */
    private function keywordIds(array $names): array
    {
        $ids = [];
        foreach ($names as $name) {
            $name = trim((string) preg_replace('/\s+/u', ' ', (string) $name));
            $code = Str::slug($name);
            if ($name === '' || $code === '') {
                continue;
            }
            $ids[] = Tag::query()->withoutGlobalScope('filter')->firstOrCreate(
                ['type' => 'keyword', 'code' => $code],
                ['name' => $name],
            )->id;
        }

        return array_values(array_unique($ids));
    }

    /** Detaches this relation's tags that are gone and attaches new ones in order; the other tag type is left alone. */
    private function syncTagIds(Product $product, string $relation, array $ids): void
    {
        $current = $product->{$relation}()->pluck('tags.id')->all();

        if ($removed = array_diff($current, $ids)) {
            $product->tags()->detach($removed);
        }

        $at = now();
        foreach (array_values(array_diff($ids, $current)) as $i => $id) {
            // A distinct created_at per keyword keeps their order (smm-admin sorts by it).
            $product->tags()->attach($id, ['created_at' => $at->copy()->addSeconds($i), 'updated_at' => $at]);
        }
    }

    private function syncRelatedProducts(Product $product, array $relatedProductIds): void
    {
        $sync = [];

        foreach ($relatedProductIds as $index => $relatedProductId) {
            $relatedProductId = (int) $relatedProductId;

            if ($relatedProductId === $product->id) {
                continue;
            }

            $sync[$relatedProductId] = ['sort_order' => $index];
        }

        $product->relatedProducts()->sync($sync);
    }

    private function syncLink(Product $product, string $type, string $label, ?string $url): void
    {
        $existing = $product->externalLinks()->where('type', $type)->first();

        if (! $url) {
            $existing?->delete();

            return;
        }

        if ($existing) {
            $existing->update([
                'label' => $label,
                'url' => $url,
            ]);

            return;
        }

        $product->externalLinks()->create([
            'type' => $type,
            'label' => $label,
            'url' => $url,
            'sort_order' => $type === 'youtube' ? 0 : 1,
        ]);
    }
}
