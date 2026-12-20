<?php

namespace App\Http\Controllers\Manager\Concerns;

use App\Http\Resources\Manager\MediaResource;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

trait HandlesEntityMedia
{
    abstract protected function resolveMediaEntity(int $id): Model;

    abstract protected function mediaStorageDirectory(Model $entity): string;

    abstract protected function mediaAltFallback(Model $entity): string;

    public function indexMedia(int $entity): AnonymousResourceCollection
    {
        $model = $this->resolveMediaEntity($entity);

        return MediaResource::collection(
            $model->media()->orderBy('sort_order')->get()
        );
    }

    public function storeMedia(Request $request, int $entity): JsonResponse
    {
        $model = $this->resolveMediaEntity($entity);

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

        $path = $file->store($this->mediaStorageDirectory($model), 'public');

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
            'alt' => $validated['alt'] ?? $this->mediaAltFallback($model),
            'sort_order' => $sortOrder,
        ]);

        if (! $isVideo) {
            app(\App\Services\MediaVariantGenerator::class)->generate($media);
        }

        return (new MediaResource($media))
            ->response()
            ->setStatusCode(201);
    }

    public function updateMedia(Request $request, int $entity, int $media): MediaResource
    {
        $model = $this->resolveMediaEntity($entity);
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

        return new MediaResource($item->fresh());
    }

    public function destroyMedia(int $entity, int $media): JsonResponse
    {
        $model = $this->resolveMediaEntity($entity);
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

    public function reorderMedia(Request $request, int $entity): JsonResponse
    {
        $model = $this->resolveMediaEntity($entity);

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'exists:media,id'],
        ]);

        $ids = $validated['order'];
        $ownedIds = $model->media()->whereIn('id', $ids)->pluck('id')->all();

        if (count($ownedIds) !== count($ids)) {
            return response()->json(['message' => 'Некоторые медиафайлы не принадлежат записи.'], 422);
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

    public function setMainMedia(int $entity, int $media): MediaResource
    {
        $model = $this->resolveMediaEntity($entity);
        $item = $model->media()->whereKey($media)->firstOrFail();

        if ($item->type !== 'image') {
            abort(422, 'Главным можно сделать только изображение.');
        }

        $model->media()->where('role', 'main')->update(['role' => 'gallery']);
        $item->update(['role' => 'main']);

        return new MediaResource($item->fresh());
    }
}
