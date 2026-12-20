<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Product;
use App\Services\HealthCheck;
use App\Services\Marketing\EtsyProductParser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class HealthCheckController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $shopId = $request->integer('shop_id') ?: null;
        $shops = DB::table('shops')->whereIn('id', DB::table('products')->where('kind', 'pattern')->distinct()->pluck('shop_id'))
            ->orderBy('sort_order')->orderBy('id')->get(['id', 'name', 'color']);

        return response()->json([...(new HealthCheck($shopId))->report(), 'shop_id' => $shopId, 'shops' => $shops]);
    }

    /** The few fields the quick-fix popup edits, for one product. */
    public function product(int $product): JsonResponse
    {
        return response()->json(['data' => $this->present($this->find($product))]);
    }

    /** Saves only the fields sent: the quick-fix popup edits one thing at a time. */
    public function fix(Request $request, int $product, EtsyProductParser $parser): JsonResponse
    {
        $model = $this->find($product);
        $data = $request->validate([
            'price' => ['sometimes', 'numeric', 'min:0.01', 'max:9999'],
            'skill_level' => ['sometimes', Rule::in(array_keys(Product::SKILL_LEVELS))],
            'category_id' => ['sometimes', 'integer', Rule::exists('categories', 'id')],
            'collection_id' => ['sometimes', 'nullable', 'integer', Rule::exists('collections', 'id')],
            'short_description' => ['sometimes', 'string', 'max:1000'],
            'description' => ['sometimes', 'string', 'max:50000'],
            'is_published' => ['sometimes', 'boolean'],
            'etsy_url' => ['sometimes', 'string', 'max:2048'],
        ], [
            'price.min' => 'Цена должна быть больше нуля.',
            'skill_level.in' => 'Выберите сложность.',
        ]);

        DB::transaction(function () use ($model, $data, $parser) {
            if (array_key_exists('etsy_url', $data)) {
                $url = $parser->normalizeListingUrl($data['etsy_url']);
                $listingId = $parser->extractListingId($url);
                $other = Product::query()->withoutGlobalScopes()->where('etsy_listing_id', $listingId)->where('id', '!=', $model->id)->first(['id']);
                abort_if((bool) $other, 422, "Этот листинг уже привязан к товару №{$other?->id}.");
                $model->etsy_listing_id = $listingId;
                $model->link = $url;
                $model->externalLinks()->updateOrCreate(['type' => 'etsy'], ['label' => 'Buy on Etsy', 'url' => $url, 'sort_order' => 1]);
                unset($data['etsy_url']);
            }
            if (array_key_exists('category_id', $data)) {
                $model->categories()->syncWithoutDetaching([$data['category_id'] => ['sort_order' => 0]]);
            }
            if (($data['is_published'] ?? false) && ! $model->published_at) {
                $model->published_at = now();
            }
            $model->fill($data)->save();
        });

        return response()->json(['data' => $this->present($model->fresh()), 'message' => 'Сохранено.']);
    }

    private function find(int $id): Product
    {
        return Product::query()->withoutGlobalScopes()->withTrashed()->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function present(Product $p): array
    {
        $main = Media::query()->where('mediable_type', $p->getMorphClass())->where('mediable_id', $p->id)->where('role', 'main')->first();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'shop' => DB::table('shops')->where('id', $p->shop_id)->value('name'),
            'thumb' => $main?->card_url ?? $main?->thumb_url,
            'price' => $p->price,
            'skill_level' => $p->skill_level,
            'category_id' => $p->category_id,
            'collection_id' => $p->collection_id,
            'short_description' => $p->short_description,
            'description' => $p->description,
            'is_published' => (bool) $p->is_published,
            'etsy_url' => $p->link ?: ($p->etsy_listing_id ? 'https://www.etsy.com/listing/'.$p->etsy_listing_id : null),
            'deleted' => (bool) $p->deleted_at,
        ];
    }
}
