<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The products a bundle consists of. Read together with the files: ProductAssetController::index.
 */
class ProductBundleController extends Controller
{
    public function update(Request $request, int $product): JsonResponse
    {
        $bundle = Product::query()->findOrFail($product);
        $data = $request->validate([
            'product_ids' => ['present', 'array', 'max:50'],
            'product_ids.*' => ['integer', 'distinct'],
        ]);
        $ids = array_map('intval', $data['product_ids']);

        // Only products of the bundle's own shop. A bundle inside a bundle would make "whose files does the buyer get" ambiguous.
        $allowed = Product::query()->whereKey($ids)->whereKeyNot($bundle->id)
            ->where('is_bundle', false)->where('shop_id', $bundle->shop_id)->count();
        if ($allowed !== count($ids)) {
            throw ValidationException::withMessages([
                'product_ids' => 'В бандл можно добавить только обычные товары того же магазина: не другой бандл и не удалённый товар.',
            ]);
        }

        DB::transaction(function () use ($bundle, $ids) {
            $bundle->bundleItems()->sync(collect($ids)->mapWithKeys(fn (int $id, int $i) => [$id => ['sort_order' => $i]])->all());

            // The checkbox may be ticked in the form but not saved yet; with contents it is a bundle for sure.
            if ($ids && ! $bundle->is_bundle) {
                $bundle->forceFill(['is_bundle' => true])->save();
            }
        });

        return response()->json(['ok' => true]);
    }
}
