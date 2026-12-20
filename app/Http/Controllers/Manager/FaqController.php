<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\FaqItem;
use App\Models\FaqSection;
use App\Models\Translation;
use App\Services\I18n\MachineTranslator;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * «Содержание → FAQ»: sections and their questions shown on /pages/faq, with translations.
 * English lives in the columns; other languages in `translations` (types faq_section / faq_item).
 */
class FaqController extends Controller
{
    public function index(): JsonResponse
    {
        $sections = FaqSection::query()->with('allTranslations')->ordered()->get();
        $items = FaqItem::query()->with('allTranslations')->ordered()->get();

        return response()->json([
            'sections' => $sections->map(fn (FaqSection $s) => $this->presentSection($s))->values(),
            'items' => $items->map(fn (FaqItem $i) => $this->presentItem($i))->values(),
            'locales' => collect(Locales::prefixed())->map(fn ($code) => ['code' => $code, 'name' => Locales::all()[$code]])->values(),
            'url' => route('pages.show', 'faq'),
            'translator' => app(MachineTranslator::class)->isConfigured(),
        ]);
    }

    // ---- Questions ----

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedItem($request);
        $item = DB::transaction(function () use ($data) {
            $item = FaqItem::query()->create([
                'section_id' => $data['section_id'],
                'question' => $data['question'],
                'answer' => $data['answer'],
                'is_published' => $data['is_published'] ?? true,
                'sort_order' => (int) FaqItem::query()->where('section_id', $data['section_id'])->max('sort_order') + 1,
            ]);
            $this->saveTranslations($item, $data['translations'] ?? [], $data['machine'] ?? []);

            return $item;
        });

        return response()->json(['data' => $this->presentItem($item->fresh('allTranslations'))], 201);
    }

    public function update(Request $request, int $faq): JsonResponse
    {
        $item = FaqItem::query()->findOrFail($faq);
        $data = $this->validatedItem($request);

        DB::transaction(function () use ($item, $data) {
            $moved = $item->section_id !== (int) $data['section_id'];
            $item->fill([
                'section_id' => $data['section_id'],
                'question' => $data['question'],
                'answer' => $data['answer'],
                'is_published' => $data['is_published'] ?? $item->is_published,
            ]);
            if ($moved) {
                $item->sort_order = (int) FaqItem::query()->where('section_id', $data['section_id'])->max('sort_order') + 1;
            }
            $item->save();
            $this->saveTranslations($item, $data['translations'] ?? [], $data['machine'] ?? []);
        });

        return response()->json(['data' => $this->presentItem($item->fresh('allTranslations'))]);
    }

    /** Show / hide from the list without opening the form. */
    public function publish(Request $request, int $faq): JsonResponse
    {
        $item = FaqItem::query()->findOrFail($faq);
        $item->update(['is_published' => $request->boolean('is_published')]);

        return response()->json(['data' => $this->presentItem($item->fresh('allTranslations'))]);
    }

    public function destroy(int $faq): JsonResponse
    {
        $item = FaqItem::query()->findOrFail($faq);
        DB::transaction(function () use ($item) {
            $item->allTranslations()->delete();
            $item->delete();
        });

        return response()->json(['message' => 'Вопрос удалён.']);
    }

    /** After a drag: every section with its questions in their new order (questions may change section). */
    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sections' => ['required', 'array'],
            'sections.*.id' => ['required', 'integer', Rule::exists('faq_sections', 'id')],
            'sections.*.item_ids' => ['present', 'array'],
            'sections.*.item_ids.*' => ['integer'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['sections'] as $section) {
                foreach (array_values($section['item_ids']) as $index => $id) {
                    FaqItem::query()->whereKey($id)->update(['section_id' => $section['id'], 'sort_order' => $index + 1]);
                }
            }
        });

        return response()->json(['message' => 'Порядок сохранён.']);
    }

    // ---- Sections ----

    public function storeSection(Request $request): JsonResponse
    {
        $data = $this->validatedSection($request);
        $section = DB::transaction(function () use ($data) {
            $section = FaqSection::query()->create([
                'title' => $data['title'],
                'is_published' => $data['is_published'] ?? true,
                'sort_order' => (int) FaqSection::query()->max('sort_order') + 1,
            ]);
            $this->saveTranslations($section, $data['translations'] ?? [], $data['machine'] ?? []);

            return $section;
        });

        return response()->json(['data' => $this->presentSection($section->fresh('allTranslations'))], 201);
    }

    public function updateSection(Request $request, int $section): JsonResponse
    {
        $model = FaqSection::query()->findOrFail($section);
        $data = $this->validatedSection($request);
        DB::transaction(function () use ($model, $data) {
            $model->update([
                'title' => $data['title'],
                'is_published' => $data['is_published'] ?? $model->is_published,
            ]);
            $this->saveTranslations($model, $data['translations'] ?? [], $data['machine'] ?? []);
        });

        return response()->json(['data' => $this->presentSection($model->fresh('allTranslations'))]);
    }

    public function publishSection(Request $request, int $section): JsonResponse
    {
        $model = FaqSection::query()->findOrFail($section);
        $model->update(['is_published' => $request->boolean('is_published')]);

        return response()->json(['data' => $this->presentSection($model->fresh('allTranslations'))]);
    }

    /** Only an empty section: its questions would otherwise be lost. */
    public function destroySection(int $section): JsonResponse
    {
        $model = FaqSection::query()->withCount('items')->findOrFail($section);
        if ($model->items_count > 0) {
            return response()->json(['message' => 'В секции есть вопросы — перетащите их в другую секцию или удалите.'], 422);
        }
        DB::transaction(function () use ($model) {
            $model->allTranslations()->delete();
            $model->delete();
        });

        return response()->json(['message' => 'Секция удалена.']);
    }

    public function reorderSections(Request $request): JsonResponse
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer', 'distinct']]);
        DB::transaction(function () use ($data) {
            foreach (array_values($data['ids']) as $index => $id) {
                FaqSection::query()->whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['message' => 'Порядок секций сохранён.']);
    }

    // ---- Machine translation (fills the form; nothing is saved here) ----

    public function translate(Request $request, MachineTranslator $translator): JsonResponse
    {
        $data = $request->validate([
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['nullable', 'string', 'max:10000'],
            'locales' => ['sometimes', 'array'],
            'locales.*' => ['string', Rule::in(Locales::prefixed())],
        ]);

        if (! $translator->isConfigured()) {
            return response()->json(['message' => 'Машинный перевод не настроен (нет ключа Gemini).'], 422);
        }

        $fields = array_filter($data['fields'], fn ($v) => is_string($v) && trim($v) !== '');
        $result = [];
        try {
            foreach ($data['locales'] ?? Locales::prefixed() as $locale) {
                $result[$locale] = $fields === [] ? [] : $translator->translate($fields, $locale);
            }
        } catch (Throwable $e) {
            return response()->json(['message' => 'Перевод не удался: '.$e->getMessage()], 422);
        }

        return response()->json(['data' => $result]);
    }

    // ---- Helpers ----

    private function validatedItem(Request $request): array
    {
        $request->merge([
            'question' => trim((string) $request->input('question')),
            'answer' => trim((string) $request->input('answer')),
        ]);

        return $request->validate([
            'section_id' => ['required', 'integer', Rule::exists('faq_sections', 'id')],
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:10000'],
            'is_published' => ['sometimes', 'boolean'],
            ...$this->translationRules(),
        ], [
            'section_id.required' => 'Выберите секцию.',
            'question.required' => 'Напишите вопрос.',
            'question.max' => 'Вопрос длиннее 300 символов.',
            'answer.required' => 'Напишите ответ.',
            'answer.max' => 'Ответ длиннее 10 000 символов.',
        ]);
    }

    private function validatedSection(Request $request): array
    {
        $request->merge(['title' => trim((string) $request->input('title'))]);

        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'is_published' => ['sometimes', 'boolean'],
            ...$this->translationRules(),
        ], [
            'title.required' => 'Напишите название секции.',
            'title.max' => 'Название длиннее 150 символов.',
        ]);
    }

    private function translationRules(): array
    {
        return [
            'translations' => ['sometimes', 'array'],
            'translations.*' => ['array'],
            'translations.*.*' => ['nullable', 'string', 'max:10000'],
            // "de.answer" for fields filled by the machine and not edited since.
            'machine' => ['sometimes', 'array'],
            'machine.*' => ['string'],
        ];
    }

    /** locale => field => text; an empty text removes that translation. */
    private function saveTranslations(Model $model, array $translations, array $machine): void
    {
        $sources = $model->translatableSources();
        $type = $model::translationType();

        foreach ($translations as $locale => $fields) {
            if (! in_array($locale, Locales::prefixed(), true) || ! is_array($fields)) {
                continue;
            }
            foreach ($fields as $field => $value) {
                if (! array_key_exists($field, $sources)) {
                    continue;
                }
                $where = ['translatable_type' => $type, 'translatable_id' => $model->getKey(), 'locale' => $locale, 'field' => $field];
                $value = trim((string) $value);
                if ($value === '') {
                    Translation::query()->where($where)->delete();

                    continue;
                }
                $row = Translation::query()->firstOrNew($where);
                $hash = Translation::hash($sources[$field]);
                if ($row->exists && $row->value === $value && $row->source_hash === $hash) {
                    continue;
                }
                $row->fill([
                    'value' => $value,
                    'source_hash' => $hash,
                    'is_machine' => in_array("{$locale}.{$field}", $machine, true),
                ])->save();
            }
        }
    }

    /** Per language: the texts and whether each is missing, current or made for an older English text. */
    private function translationsOf(Model $model): array
    {
        $sources = $model->translatableSources();
        $rows = $model->allTranslations->groupBy('locale');
        $out = [];
        foreach (Locales::prefixed() as $locale) {
            $mine = ($rows[$locale] ?? collect())->keyBy('field');
            $fields = [];
            $missing = $outdated = 0;
            foreach ($sources as $field => $source) {
                $row = $mine->get($field);
                $fields[$field] = $row?->value ?? '';
                if (! $row) {
                    $missing++;
                } elseif ($row->source_hash !== Translation::hash($source)) {
                    $outdated++;
                }
            }
            $out[$locale] = [
                'fields' => $fields,
                'status' => $missing === count($sources) ? 'missing' : ($missing || $outdated ? ($outdated ? 'outdated' : 'partial') : 'ok'),
            ];
        }

        return $out;
    }

    private function presentItem(FaqItem $item): array
    {
        return [
            'id' => $item->id,
            'section_id' => $item->section_id,
            'code' => $item->code,
            'question' => $item->question,
            'answer' => $item->answer,
            'is_published' => $item->is_published,
            'translations' => $this->translationsOf($item),
        ];
    }

    private function presentSection(FaqSection $section): array
    {
        return [
            'id' => $section->id,
            'code' => $section->code,
            'title' => $section->title,
            'is_published' => $section->is_published,
            'translations' => $this->translationsOf($section),
        ];
    }
}
