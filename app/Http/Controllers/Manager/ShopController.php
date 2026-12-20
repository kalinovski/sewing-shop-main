<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Requests\Manager\ShopRequest;
use App\Http\Resources\Manager\ShopResource;
use App\Models\Shop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Shop::query()
            ->with('media')
            ->withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name');

        if ($search = trim($request->string('q')->toString())) {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%");
            });
        }

        return ShopResource::collection($query->get());
    }

    public function show(int $shop): ShopResource
    {
        $model = Shop::query()
            ->with('media')
            ->withCount('products')
            ->findOrFail($shop);

        return new ShopResource($model);
    }

    public function store(ShopRequest $request): JsonResponse
    {
        $shop = new Shop;
        $this->fillShop($shop, $request);
        $shop->save();
        $shop->load('media');
        $shop->loadCount('products');

        return (new ShopResource($shop))
            ->response()
            ->setStatusCode(201);
    }

    public function update(ShopRequest $request, int $shop): ShopResource
    {
        $model = Shop::query()->findOrFail($shop);

        $this->fillShop($model, $request);
        $model->save();
        $model->load('media');
        $model->loadCount('products');

        return new ShopResource($model);
    }

    public function destroy(int $shop): JsonResponse
    {
        $model = Shop::query()->findOrFail($shop);

        if ($model->is_default) {
            return response()->json([
                'message' => 'Нельзя удалить магазин по умолчанию.',
            ], 422);
        }

        if ($model->products()->exists()) {
            return response()->json([
                'message' => 'Сначала перенесите или удалите товары этого магазина.',
            ], 422);
        }

        $model->delete();

        return response()->json([
            'message' => 'Магазин удалён.',
        ]);
    }

    private function fillShop(Shop $shop, ShopRequest $request): void
    {
        $data = $request->validated();

        DB::transaction(function () use ($shop, $data) {
            if (! empty($data['is_default'])) {
                Shop::query()
                    ->when($shop->exists, fn ($q) => $q->whereKeyNot($shop->id))
                    ->update(['is_default' => false]);
            }

            $shop->fill([
                'code' => $data['code'],
                'name' => $data['name'],
                'tagline' => $data['tagline'] ?? null,
                'badge_label' => $data['badge_label'] ?? null,
                'theme' => $data['theme'] ?? 'lilac',
                'cta_label' => $data['cta_label'] ?? null,
                'description' => $data['description'] ?? null,
                'is_default' => (bool) ($data['is_default'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'sort_order' => (int) ($data['sort_order'] ?? 0),
            ]);
        });
    }
}
