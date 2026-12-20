<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Http\Resources\Manager\MediaResource;
use App\Models\Media;
use App\Models\Product;
use App\Services\MediaVariantGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductMediaController extends Controller
{
    public function index(int $product): AnonymousResourceCollection
    {
        $model = Product::query()->findOrFail($product);

        return MediaResource::collection(
            $model->media()->orderBy('sort_order')->get()
        );
    }

    public function store(Request $request, int $product): JsonResponse
    {
        $model = Product::query()->findOrFail($product);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:51200', 'mimes:jpg,jpeg,png,webp,gif,mp4'],
            'alt' => ['nullable', 'string', 'max:255'],
            'as_main' => ['sometimes', 'boolean'],
        ], [
            'file.required' => 'Выберите файл.',
            'file.mimes' => 'Допустимы изображения jpg/png/webp/gif и видео mp4.',
            'file.max' => 'Максимальный размер файла — 50 МБ.',
        ]);

        $file = $validated['file'];
        $extension = strtolower($file->getClientOriginalExtension());
        $isVideo = $extension === 'mp4';
        $asMain = $request->boolean('as_main');

        $directory = 'products/'.$model->id;
        $path = $file->store($directory, 'public');

        if ($asMain && ! $isVideo) {
            $model->media()->where('role', 'main')->update(['role' => 'gallery']);
        }

        $hasMain = $model->media()->where('role', 'main')->exists();
        $role = (! $isVideo && ($asMain || ! $hasMain)) ? 'main' : 'gallery';
        $sortOrder = ((int) $model->media()->max('sort_order')) + 1;

        $media = $model->media()->create([
            'type' => $isVideo ? 'video' : 'image',
            'role' => $role,
            'disk' => 'public',
            'path' => $path,
            'alt' => $validated['alt'] ?? $model->name,
            'sort_order' => $sortOrder,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        if ($role === 'main' && $asMain) {
            $this->moveToFront($model, $media);
        }

        // Smaller copies for the storefront, like every other catalog photo.
        if (! $isVideo) {
            app(MediaVariantGenerator::class)->generate($media);
        }

        return (new MediaResource($media->refresh()))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, int $product, int $media): MediaResource
    {
        $model = Product::query()->findOrFail($product);
        $item = $model->media()->whereKey($media)->firstOrFail();

        $validated = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::in(['main', 'gallery', 'video_thumb'])],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        if (($validated['role'] ?? null) === 'main' && $item->type === 'image') {
            $model->media()->where('role', 'main')->whereKeyNot($item->id)->update(['role' => 'gallery']);
        }

        $item->fill(array_filter($validated, fn ($value) => $value !== null))->save();

        if (($validated['role'] ?? null) === 'main' && $item->type === 'image') {
            $this->moveToFront($model, $item);
        }

        return new MediaResource($item->fresh());
    }

    public function destroy(int $product, int $media): JsonResponse
    {
        $model = Product::query()->findOrFail($product);
        $item = $model->media()->whereKey($media)->firstOrFail();

        if ($item->disk === 'public' && $item->path) {
            Storage::disk('public')->delete($item->path);
        }

        $wasMain = $item->role === 'main';
        $item->delete();

        if ($wasMain) {
            $next = $model->media()->where('type', 'image')->orderBy('sort_order')->first();
            $next?->update(['role' => 'main']);
        }

        return response()->json(['message' => 'Медиафайл удалён.']);
    }

    public function reorder(Request $request, int $product): JsonResponse
    {
        $model = Product::query()->findOrFail($product);

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'exists:media,id'],
        ]);

        $ids = $validated['order'];
        $ownedIds = $model->media()->whereIn('id', $ids)->pluck('id')->all();

        if (count($ownedIds) !== count($ids)) {
            return response()->json(['message' => 'Некоторые медиафайлы не принадлежат товару.'], 422);
        }

        foreach ($ids as $index => $id) {
            Media::query()->whereKey($id)->update(['sort_order' => $index]);
        }

        return response()->json([
            'media' => MediaResource::collection(
                $model->media()->orderBy('sort_order')->get()
            )->resolve(),
        ]);
    }

    public function setMain(int $product, int $media): MediaResource
    {
        $model = Product::query()->findOrFail($product);
        $item = $model->media()->whereKey($media)->firstOrFail();

        if ($item->type !== 'image') {
            abort(422, 'Главным можно сделать только изображение.');
        }

        $model->media()->where('role', 'main')->update(['role' => 'gallery']);
        $item->update(['role' => 'main']);
        $this->moveToFront($model, $item);

        return new MediaResource($item->fresh());
    }

    /** The main photo always goes first: it gets 0, the rest keep their order after it. */
    private function moveToFront(Product $model, Media $item): void
    {
        $others = $model->media()->whereKeyNot($item->id)->orderBy('sort_order')->orderBy('id')->pluck('id');
        $item->update(['sort_order' => 0]);
        foreach ($others as $index => $id) {
            $model->media()->whereKey($id)->update(['sort_order' => $index + 1]);
        }
    }
}
