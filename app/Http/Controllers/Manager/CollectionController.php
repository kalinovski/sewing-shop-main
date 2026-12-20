<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CollectionController extends Controller
{
    public function index(): JsonResponse
    {
        $collections = Collection::query()
            ->withCount(['products' => fn ($q) => $q->withoutGlobalScopes()->whereNull('deleted_at')])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $collections->map(fn (Collection $c) => $this->present($c))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $collection = Collection::query()->create([
            'name' => $data['name'],
            'sort_order' => (int) Collection::query()->max('sort_order') + 1,
        ]);
        $collection->products_count = 0;

        return response()->json(['data' => $this->present($collection)], 201);
    }

    public function update(Request $request, int $collection): JsonResponse
    {
        $model = Collection::query()->findOrFail($collection);
        $data = $this->validated($request, $model->id);
        $model->update(['name' => $data['name']]);

        // Keep the text copy that smm-admin reads in step.
        Product::query()->withoutGlobalScopes()->where('collection_id', $model->id)
            ->update(['collection' => $model->name]);

        $model->products_count = Product::query()->withoutGlobalScopes()
            ->where('collection_id', $model->id)->whereNull('deleted_at')->count();

        return response()->json(['data' => $this->present($model)]);
    }

    public function destroy(int $collection): JsonResponse
    {
        $model = Collection::query()->findOrFail($collection);

        Product::query()->withoutGlobalScopes()->where('collection_id', $model->id)
            ->update(['collection_id' => null, 'collection' => null]);
        $model->delete();

        return response()->json(['message' => 'Коллекция удалена.']);
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('collections', 'name')->ignore($ignoreId)],
        ], [
            'name.required' => 'Укажите название коллекции.',
            'name.unique' => 'Такая коллекция уже есть.',
            'name.max' => 'Название длиннее 150 символов.',
        ]);
    }

    private function present(Collection $c): array
    {
        return [
            'id' => $c->id,
            'name' => $c->name,
            'products_count' => (int) ($c->products_count ?? 0),
        ];
    }
}
