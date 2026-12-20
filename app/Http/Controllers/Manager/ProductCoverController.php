<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Resources\Manager\MediaResource;
use App\Models\Product;
use App\Services\Marketing\CoverStyler;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/** «Промо-фото»: one selected gallery image → a new image in the shop's style, added to the gallery. */
class ProductCoverController extends Controller
{
    public function generate(int $product, int $media, CoverStyler $styler): JsonResponse
    {
        $model = Product::query()->withoutGlobalScopes()->findOrFail($product);
        $source = $model->media()->whereKey($media)->firstOrFail();

        @set_time_limit(240);

        try {
            $created = $styler->generateInto($model, $source);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new MediaResource($created))->response()->setStatusCode(201);
    }
}
