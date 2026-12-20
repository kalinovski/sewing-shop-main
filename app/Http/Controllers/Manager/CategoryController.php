<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Media;
use App\Services\MediaVariantGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Shop sections (Settings → Категории): list, edit, order, photo for the home tile. */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->whereNull('parent_id')
            ->with('media')
            ->withCount(['catalogProducts as products_count' => fn ($q) => $q->shop()])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return response()->json(['data' => $categories->map(fn (Category $c) => $this->present($c))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $category = Category::query()->create([
            ...$data,
            'code' => $data['code'] ?: $this->uniqueCode($data['name']),
            'sort_order' => (int) Category::query()->max('sort_order') + 1,
        ]);

        return response()->json(['data' => $this->present($this->reload($category))], 201);
    }

    public function update(Request $request, int $category): JsonResponse
    {
        $model = Category::query()->findOrFail($category);
        $data = $this->validated($request, $model->id);
        $model->update([...$data, 'code' => $data['code'] ?: $model->code]);

        return response()->json(['data' => $this->present($this->reload($model))]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:categories,id'],
        ])['ids'];

        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $i => $id) {
                Category::query()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });

        return response()->json(['message' => 'Порядок сохранён.']);
    }

    /** Only an empty section can be deleted; one with patterns is switched off instead. */
    public function destroy(int $category): JsonResponse
    {
        $model = Category::query()->findOrFail($category);

        $linked = DB::table('category_product')->where('category_id', $model->id)->count()
            + DB::table('products')->where('category_id', $model->id)->count();
        if ($linked > 0) {
            return response()->json(['message' => 'В разделе есть товары — его можно только выключить.'], 422);
        }

        foreach ($model->media as $media) {
            $this->deleteMediaFiles($media);
            $media->delete();
        }
        $model->delete();

        return response()->json(['message' => 'Раздел удалён.']);
    }

    public function storePhoto(Request $request, int $category, MediaVariantGenerator $variants): JsonResponse
    {
        $model = Category::query()->findOrFail($category);
        $file = $request->validate([
            'file' => ['required', 'file', 'max:20480', 'mimes:jpg,jpeg,png,webp'],
        ], [
            'file.required' => 'Выберите файл.',
            'file.mimes' => 'Допустимы изображения jpg, png или webp.',
            'file.max' => 'Максимальный размер файла — 20 МБ.',
        ])['file'];

        $path = $file->store('categories/'.$model->id, 'public');

        foreach ($model->media as $old) {
            $this->deleteMediaFiles($old);
            $old->delete();
        }

        $media = $model->media()->create([
            'type' => 'image',
            'role' => 'main',
            'disk' => 'public',
            'path' => $path,
            'alt' => $model->name,
            'sort_order' => 1,
        ]);
        $variants->generate($media);

        return response()->json(['data' => $this->present($this->reload($model))]);
    }

    public function destroyPhoto(int $category): JsonResponse
    {
        $model = Category::query()->findOrFail($category);
        foreach ($model->media as $media) {
            $this->deleteMediaFiles($media);
            $media->delete();
        }

        return response()->json(['data' => $this->present($this->reload($model))]);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'code' => Str::slug((string) $request->input('code')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:100', Rule::unique('categories', 'code')->ignore($ignoreId)],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
        ], [
            'name.required' => 'Укажите название.',
            'code.unique' => 'Такой адрес уже занят другим разделом.',
        ]);
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    private function uniqueCode(string $name): string
    {
        $base = Str::slug($name) ?: 'section';
        $code = $base;
        for ($i = 2; Category::query()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }

        return $code;
    }

    private function reload(Category $category): Category
    {
        return Category::query()
            ->with('media')
            ->withCount(['catalogProducts as products_count' => fn ($q) => $q->shop()])
            ->findOrFail($category->id);
    }

    private function deleteMediaFiles(Media $media): void
    {
        if ($media->disk !== 'public' || ! $media->path) {
            return;
        }
        $paths = [$media->path, ...array_values((array) ($media->metadata['variants'] ?? []))];
        Storage::disk('public')->delete(array_filter($paths, 'is_string'));
    }

    private function present(Category $c): array
    {
        $photo = $c->media->firstWhere('role', 'main');

        return [
            'id' => $c->id,
            'code' => $c->code,
            'name' => $c->name,
            'description' => $c->description,
            'is_active' => (bool) $c->is_active,
            'meta_title' => $c->meta_title,
            'meta_description' => $c->meta_description,
            'products_count' => (int) ($c->products_count ?? 0),
            'photo_url' => $photo?->card_url,
            'url' => route('shop.category', $c),
        ];
    }
}
