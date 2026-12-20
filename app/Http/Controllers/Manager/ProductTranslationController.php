<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Translation;
use App\Services\I18n\ContentTranslations;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Manager → product → «Переводы»: storefront texts of one product in every language. */
class ProductTranslationController extends Controller
{
    public const FIELD_LABELS = [
        'display_name' => 'Название на витрине',
        'name' => 'Полное название (SEO)',
        'short_description' => 'Короткое описание',
        'description' => 'Описание',
        'meta_title' => 'Meta title',
        'meta_description' => 'Meta description',
    ];

    public function show(Product $product): JsonResponse
    {
        return response()->json($this->present($product));
    }

    public function update(Request $request, Product $product, string $locale): JsonResponse
    {
        abort_unless(in_array($locale, Locales::prefixed(), true), 404);
        $sources = $product->translatableSources();
        $data = $request->validate([
            'fields' => ['required', 'array'],
            'fields.*' => ['nullable', 'string', 'max:65000'],
        ]);

        foreach ($data['fields'] as $field => $value) {
            if (! array_key_exists($field, $sources)) {
                continue;
            }
            $where = ['translatable_type' => 'product', 'translatable_id' => $product->id, 'locale' => $locale, 'field' => $field];
            if ($value === null || trim($value) === '') {
                Translation::where($where)->delete();

                continue;
            }
            $row = Translation::firstOrNew($where);
            if ($row->exists && $row->value === $value) {
                continue;
            }
            $row->fill(['value' => $value, 'source_hash' => Translation::hash($sources[$field]), 'is_machine' => false])->save();
        }

        return response()->json($this->present($product));
    }

    /** Machine-translate this product again (all fields, or only missing/outdated ones). */
    public function machine(Request $request, Product $product, ContentTranslations $translations): JsonResponse
    {
        $locales = array_values(array_intersect((array) $request->input('locales', Locales::prefixed()), Locales::prefixed()));
        $force = $request->boolean('force');

        $translations->sync($locales, ['product'], [$product->id], $force);
        $translations->sync($locales, ['product_list_item'], $product->listItems()->pluck('id')->all() ?: [0], $force);

        return response()->json($this->present($product));
    }

    protected function present(Product $product): array
    {
        $sources = $product->translatableSources();
        $rows = $product->allTranslations()->get()->groupBy('locale');
        $locales = [];

        foreach (Locales::prefixed() as $locale) {
            $mine = ($rows[$locale] ?? collect())->keyBy('field');
            $fields = [];
            $translated = $outdated = $total = 0;
            foreach ($sources as $field => $source) {
                $has = $source !== null && trim(strip_tags((string) $source)) !== '';
                $t = $mine->get($field);
                $isOutdated = $t && $t->source_hash !== Translation::hash($source);
                if ($has) {
                    $total++;
                    $t && ! $isOutdated && $translated++;
                    $isOutdated && $outdated++;
                }
                $fields[$field] = [
                    'value' => $t?->value,
                    'outdated' => $isOutdated,
                    'machine' => (bool) ($t?->is_machine ?? true),
                    'updated_at' => $t?->updated_at?->toIso8601String(),
                ];
            }
            $locales[] = [
                'code' => $locale,
                'name' => Locales::all()[$locale],
                'url' => url('/'.$locale.'/shop/'.$product->code),
                'total' => $total,
                'translated' => $translated,
                'outdated' => $outdated,
                'fields' => $fields,
            ];
        }

        return [
            'fields' => collect($sources)->map(fn ($source, $field) => [
                'field' => $field,
                'label' => self::FIELD_LABELS[$field] ?? $field,
                'source' => $source,
                'html' => in_array($field, ['description'], true),
                'long' => in_array($field, ['description', 'short_description', 'meta_description'], true),
            ])->values(),
            'locales' => $locales,
            'configured' => app(\App\Services\I18n\MachineTranslator::class)->isConfigured(),
        ];
    }
}
