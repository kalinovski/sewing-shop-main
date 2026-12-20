<?php

namespace App\Services\I18n;

use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Collection;
use App\Models\FaqItem;
use App\Models\FaqSection;
use App\Models\Product;
use App\Models\ProductDetail;
use App\Models\ProductListItem;
use App\Models\Tag;
use App\Models\Translation;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps translations of catalog and blog texts up to date: finds fields with no translation
 * or with an outdated one (the English text changed since), and machine-translates them.
 */
class ContentTranslations
{
    /** type => model class, in the order they are translated. */
    public const MODELS = [
        'tag' => Tag::class,
        'category' => Category::class,
        'collection' => Collection::class,
        'product' => Product::class,
        'product_list_item' => ProductListItem::class,
        'product_detail' => ProductDetail::class,
        'blog_post' => BlogPost::class,
        'faq_section' => FaqSection::class,
        'faq_item' => FaqItem::class,
    ];

    public function __construct(protected MachineTranslator $translator) {}

    /**
     * @param  list<string>  $locales
     * @param  list<string>  $types
     * @param  list<int>|null  $ids  only these records (with one type)
     * @return array<string, int> "locale:type" => fields translated
     */
    public function sync(array $locales, array $types = [], ?array $ids = null, bool $force = false, ?callable $progress = null): array
    {
        $types = $types ?: array_keys(self::MODELS);
        $stats = [];

        foreach ($locales as $locale) {
            foreach ($types as $type) {
                $class = self::MODELS[$type];
                $query = $this->query($type);
                if ($ids !== null) {
                    $query->whereKey($ids);
                }

                $query->chunkById(20, function ($records) use ($type, $locale, $force, $progress, &$stats) {
                    $pending = $this->pending($records, $type, $locale, $force);
                    if (! $pending) {
                        return;
                    }

                    $texts = array_map(fn ($p) => $p['source'], $pending);
                    try {
                        $done = $this->translator->translate($texts, $locale);
                    } catch (Throwable $e) {
                        Log::warning('Translation failed', ['locale' => $locale, 'type' => $type, 'error' => $e->getMessage()]);
                        $progress && $progress("{$locale} {$type}: error ".$e->getMessage());

                        return;
                    }

                    foreach ($done as $key => $value) {
                        $p = $pending[$key];
                        Translation::updateOrCreate(
                            ['translatable_type' => $type, 'translatable_id' => $p['id'], 'locale' => $locale, 'field' => $p['field']],
                            ['value' => $value, 'source_hash' => Translation::hash($p['source']), 'is_machine' => true],
                        );
                    }

                    $stats["{$locale}:{$type}"] = ($stats["{$locale}:{$type}"] ?? 0) + count($done);
                    $progress && $progress("{$locale} {$type}: +".count($done));
                });
            }
        }

        return $stats;
    }

    /** Records of a type that are shown on the storefront. Tags: filters, plus the SEO keywords of published patterns. */
    protected function query(string $type)
    {
        if ($type === 'tag') {
            return Tag::query()->withoutGlobalScope('filter')->where(fn ($q) => $q
                ->where('type', 'filter')
                ->orWhere(fn ($k) => $k->where('type', 'keyword')->whereHas('products', fn ($p) => $p->published())));
        }

        return (self::MODELS[$type])::query();
    }

    /** Fields of these records that need a (new) translation: key => [id, field, source]. */
    protected function pending($records, string $type, string $locale, bool $force): array
    {
        $existing = Translation::query()
            ->where('translatable_type', $type)
            ->where('locale', $locale)
            ->whereIn('translatable_id', $records->modelKeys())
            ->get(['translatable_id', 'field', 'source_hash', 'is_machine'])
            ->keyBy(fn ($t) => $t->translatable_id.'.'.$t->field);

        $pending = [];
        foreach ($records as $record) {
            foreach ($record->translatableSources() as $field => $source) {
                if ($source === null || trim(strip_tags((string) $source)) === '') {
                    continue;
                }
                $have = $existing->get($record->getKey().'.'.$field);
                $fresh = $have && $have->source_hash === Translation::hash($source);
                if ($fresh && ! $force) {
                    continue;
                }
                $pending["{$type}.{$record->getKey()}.{$field}"] = ['id' => $record->getKey(), 'field' => $field, 'source' => (string) $source];
            }
        }

        return $pending;
    }

    /** How complete each language is: locale => [fields, translated, outdated]. */
    public function status(Model $record): array
    {
        $type = $record::translationType();
        $sources = array_filter($record->translatableSources(), fn ($s) => $s !== null && trim(strip_tags((string) $s)) !== '');
        $rows = Translation::query()->where('translatable_type', $type)->where('translatable_id', $record->getKey())->get();

        $out = [];
        foreach (Locales::prefixed() as $locale) {
            $mine = $rows->where('locale', $locale)->keyBy('field');
            $translated = $outdated = 0;
            foreach ($sources as $field => $source) {
                if ($t = $mine->get($field)) {
                    $t->source_hash === Translation::hash($source) ? $translated++ : $outdated++;
                }
            }
            $out[$locale] = ['fields' => count($sources), 'translated' => $translated, 'outdated' => $outdated];
        }

        return $out;
    }
}
