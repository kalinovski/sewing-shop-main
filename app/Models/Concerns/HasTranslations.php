<?php

namespace App\Models\Concerns;

use App\Models\Translation;
use App\Support\Locales;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Storefront texts in other languages (table translations).
 *
 * A model lists its translatable fields in translatableSources(): field => English text.
 * On a storefront page in another language, reading such a field ($product->description,
 * $category->name) gives the translation, or the English original when there is none yet.
 * Only reading changes: the database columns keep English (smm-admin and the manager use them),
 * saving writes the original attributes, and toArray()/JSON stay English.
 */
trait HasTranslations
{
    /** Short type name stored in translations.translatable_type. */
    abstract public static function translationType(): string;

    /** @return array<string, string|null> field => English source text */
    abstract public function translatableSources(): array;

    /** Translations in the current language only (what the storefront needs). */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'translatable_id')
            ->where('translatable_type', static::translationType())
            ->where('locale', Locales::current());
    }

    /** All languages, for the manager and the translator. */
    public function allTranslations(): HasMany
    {
        return $this->hasMany(Translation::class, 'translatable_id')
            ->where('translatable_type', static::translationType());
    }

    public function getAttribute($key)
    {
        $value = parent::getAttribute($key);

        if (! is_string($key) || ! is_string($value) || Locales::isDefault()
            || $key === 'translations' || ! array_key_exists($key, $this->attributes)) {
            return $value;
        }

        if (! in_array($key, $this->translatableFieldNames(), true)) {
            return $value;
        }

        $translated = $this->translatedValue($key);

        return ($translated !== null && $translated !== '') ? $translated : $value;
    }

    /** Long texts, read per record; everything else is loaded once per page for all records. */
    protected static array $longTranslatedFields = ['description', 'short_description', 'body', 'excerpt', 'meta_description', 'meta_title'];

    /** @var array<string, array<string, string>> "locale|type" => "id.field" => value */
    protected static array $shortTranslations = [];

    protected function translatedValue(string $field): ?string
    {
        if ($this->relationLoaded('translations') || in_array($field, static::$longTranslatedFields, true)) {
            return $this->translations->firstWhere('field', $field)?->value;
        }

        $locale = Locales::current();
        $bucket = $locale.'|'.static::translationType();

        static::$shortTranslations[$bucket] ??= Translation::query()
            ->where('locale', $locale)
            ->where('translatable_type', static::translationType())
            ->whereNotIn('field', static::$longTranslatedFields)
            ->get(['translatable_id', 'field', 'value'])
            ->mapWithKeys(fn ($t) => [$t->translatable_id.'.'.$t->field => $t->value])
            ->all();

        return static::$shortTranslations[$bucket][$this->getKey().'.'.$field] ?? null;
    }

    /** @return list<string> */
    public function translatableFieldNames(): array
    {
        static $cache = [];

        return $cache[static::class] ??= array_keys($this->translatableSources());
    }

    public function tr(string $field, ?string $fallback = null): ?string
    {
        $fallback ??= $this->translatableSources()[$field] ?? null;

        if (Locales::isDefault()) {
            return $fallback;
        }

        $value = $this->translatedValue($field);

        return ($value !== null && $value !== '') ? $value : $fallback;
    }
}
