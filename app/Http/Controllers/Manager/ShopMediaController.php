<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manager\Concerns\HandlesEntityMedia;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShopMediaController extends Controller
{
    use HandlesEntityMedia;

    public const MAX_PHOTOS = 5;

    public function index(int $shop)
    {
        return $this->indexMedia($shop);
    }

    public function store(Request $request, int $shop): JsonResponse
    {
        $model = $this->resolveMediaEntity($shop);

        if ($model->media()->count() >= self::MAX_PHOTOS) {
            return response()->json([
                'message' => 'Можно загрузить не больше '.self::MAX_PHOTOS.' фото.',
            ], 422);
        }

        $request->merge(['as_main' => false]);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required' => 'Выберите файл.',
            'file.mimes' => 'Допустимы изображения jpg/png/webp/gif.',
            'file.max' => 'Максимальный размер файла — 10 МБ.',
        ]);

        $file = $validated['file'];
        $path = $file->store($this->mediaStorageDirectory($model), 'public');
        $sortOrder = ((int) $model->media()->max('sort_order')) + 1;
        $hasMain = $model->media()->where('role', 'main')->exists();

        $media = $model->media()->create([
            'type' => 'image',
            'role' => $hasMain ? 'gallery' : 'main',
            'disk' => 'public',
            'path' => $path,
            'alt' => $validated['alt'] ?? $this->mediaAltFallback($model),
            'sort_order' => $sortOrder,
        ]);

        app(\App\Services\MediaVariantGenerator::class)->generate($media);

        return (new \App\Http\Resources\Manager\MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, int $shop, int $media)
    {
        return $this->updateMedia($request, $shop, $media);
    }

    public function destroy(int $shop, int $media)
    {
        return $this->destroyMedia($shop, $media);
    }

    public function reorder(Request $request, int $shop)
    {
        return $this->reorderMedia($request, $shop);
    }

    public function setMain(int $shop, int $media)
    {
        return $this->setMainMedia($shop, $media);
    }

    protected function resolveMediaEntity(int $id): Model
    {
        return Shop::query()->findOrFail($id);
    }

    protected function mediaStorageDirectory(Model $entity): string
    {
        return 'shops/'.$entity->id;
    }

    protected function mediaAltFallback(Model $entity): string
    {
        return $entity->name;
    }
}
