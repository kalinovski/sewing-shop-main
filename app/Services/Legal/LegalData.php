<?php

namespace App\Services\Legal;

use App\Models\LegalVersion;
use App\Models\SiteSetting;
use Illuminate\Support\HtmlString;

/**
 * Seller details and the legal texts built from them (Terms, Privacy Policy, checkout consents)
 * in English, Russian and Kazakh. One source: the texts live in resources/legal/{en,ru,kk}.php,
 * the values in the site setting "legal" (edited in the manager, «Юридические данные»).
 *
 * A document's version is a hash of its texts and values, so any change gives a new version;
 * the first time a version is accepted at checkout it is kept in legal_versions.
 */
class LegalData
{
    public const LOCALES = ['en' => 'English', 'ru' => 'Русский', 'kk' => 'Қазақша'];

    public const DOCUMENTS = ['terms', 'privacy'];

    /**
     * key => [label, multilingual, required]. Labels are for the manager (Russian).
     */
    public const FIELDS = [
        'store_name' => ['Название магазина (бренд)', false, true],
        'website_url' => ['Адрес сайта', false, true],
        'company_name' => ['Полное наименование ТОО', true, true],
        'bin' => ['БИН (12 цифр, с ведущими нулями)', false, true],
        'legal_address' => ['Юридический адрес (со страной)', true, true],
        'actual_address' => ['Фактический адрес (со страной)', true, true],
        'phone' => ['Телефон', false, true],
        'email' => ['Email для обращений', false, true],
        'working_hours' => ['Режим работы (с часовым поясом)', true, true],
        'authority_url' => ['Ссылка на сайт Комитета по защите прав потребителей', true, true],
        'payment_methods' => ['Способы оплаты', true, true],
        'delivery_method' => ['Способ получения файлов', true, true],
        'delivery_time' => ['Срок предоставления доступа', true, true],
        'warranty_terms' => ['Гарантийный срок (или что гарантии нет)', true, true],
        'personal_data_list' => ['Какие персональные данные собираются', true, true],
        'data_processing_period' => ['Срок обработки данных', true, true],
        'consent_period' => ['Срок действия согласия', true, true],
        'third_party_transfer' => ['Передача третьим лицам (кому и зачем)', true, true],
        'cross_border_transfer' => ['Трансграничная передача (почта, оплата, хостинг…)', true, true],
        'public_data_distribution' => ['Распространение в общедоступных источниках', true, true],
        'sales_scope' => ['Для кого магазин (например: только для нерезидентов РК), необязательно', true, false],
    ];

    /** Checked by the owner after making sure the database really is in Kazakhstan. */
    public const DB_IN_KZ = 'db_in_kazakhstan';

    /** Values a fresh shop starts with (the owner confirms or changes them). */
    public static function defaults(): array
    {
        $gov = 'https://www.gov.kz/memleket/entities/mti-kzpp/about';

        return [
            'store_name' => (string) config('shop.name'),
            'website_url' => rtrim((string) config('app.url'), '/'),
            'authority_url' => ['en' => $gov.'?lang=en', 'ru' => $gov.'?lang=ru', 'kk' => $gov.'?lang=kk'],
        ];
    }

    /** Values of an accepted version while rebuilding its text (see withValues). */
    protected static ?array $override = null;

    /** @return array<string, mixed> */
    public static function values(): array
    {
        return self::$override ?? array_replace(self::defaults(), (array) SiteSetting::get('legal', []));
    }

    /** Runs $callback with the values a document version had (to rebuild exactly what was accepted). */
    public static function withValues(?array $values, callable $callback): mixed
    {
        if ($values === null) {
            return $callback();
        }
        $before = self::$override;
        self::$override = array_replace(self::defaults(), $values);
        try {
            return $callback();
        } finally {
            self::$override = $before;
        }
    }

    /** Values stored for a document version, if it was kept. */
    public static function versionValues(string $document, ?string $version): ?array
    {
        return $version ? LegalVersion::query()->where('document', $document)->where('version', $version)->first()?->values : null;
    }

    public static function save(array $values): void
    {
        $clean = [];
        foreach (self::FIELDS as $key => [, $multi]) {
            $v = $values[$key] ?? null;
            $clean[$key] = $multi
                ? collect(self::LOCALES)->keys()->mapWithKeys(fn ($l) => [$l => trim((string) (is_array($v) ? ($v[$l] ?? '') : ''))])->all()
                : trim((string) (is_array($v) ? '' : $v));
        }
        $clean[self::DB_IN_KZ] = (bool) ($values[self::DB_IN_KZ] ?? false);
        SiteSetting::set('legal', $clean);
    }

    /** One value in one language ('' when empty). */
    public static function value(string $key, string $locale): string
    {
        $v = self::values()[$key] ?? '';

        return trim((string) (is_array($v) ? ($v[$locale] ?? '') : $v));
    }

    /** Texts of one language: terms, privacy, ui (resources/legal/{locale}.php). */
    public static function texts(string $locale): array
    {
        static $cache = [];
        $locale = array_key_exists($locale, self::LOCALES) ? $locale : 'en';

        return $cache[$locale] ??= require resource_path("legal/{$locale}.php");
    }

    public static function ui(string $key, string $locale, array $extra = []): string
    {
        return self::fill(self::texts($locale)['ui'][$key] ?? '', $locale, $extra, false);
    }

    /**
     * A purchase / consent line in any shop language: the brief's wording in EN / RU / KK,
     * the translation of the English wording in the other languages.
     */
    public static function line(string $key, string $locale, array $extra = [], bool $html = false): string
    {
        $official = array_key_exists($locale, self::LOCALES);
        $text = $official ? self::texts($locale)['ui'][$key] : __(self::texts('en')['ui'][$key], [], $locale);

        return self::fill($text, $official ? $locale : 'en', $extra, $html);
    }

    /** Language of the legal texts that goes with a storefront language (ru for Russian, else English). */
    public static function localeFor(string $storeLocale): string
    {
        return array_key_exists($storeLocale, self::LOCALES) ? $storeLocale : 'en';
    }

    /** Placeholders a document uses. */
    public static function placeholders(string $document): array
    {
        $texts = collect(self::LOCALES)->keys()->map(fn ($l) => self::documentSource($document, $l))->implode("\n");
        preg_match_all('/\{([a-z_]+)\}/', $texts, $m);

        return array_values(array_intersect(array_unique($m[1]), array_keys(self::FIELDS)));
    }

    /** Raw texts of a document (for placeholders and the version hash). */
    protected static function documentSource(string $document, string $locale): string
    {
        $t = self::texts($locale);

        return match ($document) {
            'terms' => json_encode($t['terms'], JSON_UNESCAPED_UNICODE).$t['ui']['eu_withdrawal'].$t['ui']['model_form'],
            'privacy' => json_encode($t['privacy'], JSON_UNESCAPED_UNICODE),
            'consent' => $t['ui']['consent_privacy'].$t['ui']['consent_digital'].$t['ui']['full_consent'],
            default => '',
        };
    }

    /** Required values still missing for the published documents: key => missing languages. */
    public static function missing(): array
    {
        $needed = array_unique(array_merge(self::placeholders('terms'), self::placeholders('privacy'), self::placeholders('consent')));
        $out = [];
        foreach ($needed as $key) {
            [, $multi, $required] = self::FIELDS[$key];
            if (! $required) {
                continue;
            }
            $langs = $multi ? array_keys(self::LOCALES) : ['en'];
            $empty = array_values(array_filter($langs, fn ($l) => self::value($key, $l) === ''));
            if ($empty) {
                $out[$key] = $multi ? $empty : [];
            }
        }

        return $out;
    }

    /** Terms and Privacy can be shown and payment taken only with every detail filled in. */
    public static function ready(): bool
    {
        return self::missing() === [];
    }

    /** Version of a document: changes with its wording or any value it shows. */
    public static function version(string $document): string
    {
        $values = collect(self::placeholders($document))->mapWithKeys(fn ($k) => [$k => self::values()[$k] ?? null])->all();
        if ($document === 'privacy') {
            $values[self::DB_IN_KZ] = (bool) (self::values()[self::DB_IN_KZ] ?? false);
        }
        $source = collect(self::LOCALES)->keys()->map(fn ($l) => self::documentSource($document, $l))->implode('|');

        return substr(sha1($source.json_encode($values, JSON_UNESCAPED_UNICODE)), 0, 12);
    }

    /** Keeps the values of the current versions, so an accepted text can be rebuilt later. */
    public static function rememberVersions(): array
    {
        $versions = [];
        foreach (['terms', 'privacy', 'consent'] as $document) {
            $version = self::version($document);
            LegalVersion::query()->firstOrCreate(
                ['document' => $document, 'version' => $version],
                ['values' => self::values()],
            );
            $versions[$document] = $version;
        }

        return $versions;
    }

    /**
     * A text with its {placeholders} filled. HTML mode escapes values and links e-mails and web addresses;
     * missing values show as "[key]" (only the manager's preview ever shows such a text).
     */
    public static function fill(string $text, string $locale, array $extra = [], bool $html = true): string
    {
        $vars = [];
        foreach (array_keys(self::FIELDS) as $key) {
            $vars[$key] = self::value($key, $locale);
        }
        $vars = array_replace($vars, $extra);

        if (! $html) {
            return preg_replace_callback('/\{([a-z_]+)\}/', fn ($m) => array_key_exists($m[1], $vars) && $vars[$m[1]] !== '' ? (string) $vars[$m[1]] : '['.$m[1].']', $text);
        }

        $parts = preg_split('/(\{[a-z_]+\})/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = '';
        foreach ($parts as $part) {
            if (preg_match('/^\{([a-z_]+)\}$/', $part, $m)) {
                $key = $m[1];
                $value = $vars[$key] ?? '';
                if ($value instanceof HtmlString) {
                    $out .= $value->toHtml();
                } elseif ($value === '') {
                    $out .= '<mark class="st-legal__missing">['.e($key).']</mark>';
                } elseif (in_array($key, ['website_url', 'authority_url', 'order_url'], true)) {
                    $out .= '<a href="'.e($value).'" rel="noopener">'.e($value).'</a>';
                } elseif ($key === 'email' && filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $out .= '<a href="mailto:'.e($value).'">'.e($value).'</a>';
                } else {
                    $out .= nl2br(e((string) $value), false);
                }
            } else {
                $out .= e($part);
            }
        }

        return $out;
    }

    /**
     * A document ready to show: title and sections with filled HTML.
     *
     * @return array{title: string, sections: list<array{id: string, title: string, items: list<array>}>}
     */
    public static function document(string $document, string $locale): array
    {
        $t = self::texts($locale);
        $doc = $t[$document];
        $values = self::values();

        foreach ($doc['sections'] as &$section) {
            foreach ($section['items'] as $i => &$item) {
                if (isset($item['p'])) {
                    $text = $item['p'];
                    // "We store personal data in a database located in Kazakhstan." only once the owner checked it.
                    if ($document === 'privacy' && $section['id'] === 'storage' && $i === 0 && empty($values[self::DB_IN_KZ])) {
                        $text = trim(preg_replace('/^[^.]+\.\s*/u', '', $text, 1));
                    }
                    $item['html'] = self::fill($text, $locale);
                } else {
                    $item['label_html'] = e($item['label']);
                    $item['html'] = self::fill($item['value'], $locale);
                }
            }
            unset($item);

            if ($document === 'terms' && $section['id'] === 'ordering' && self::value('sales_scope', $locale) !== '') {
                $section['items'][] = ['html' => self::fill('{sales_scope}', $locale)];
            }
        }
        unset($section);

        if ($document === 'terms') {
            $doc['eu_html'] = self::fill($t['ui']['eu_withdrawal'], $locale);
            $doc['model_form_html'] = self::fill($t['ui']['model_form'], $locale);
        }

        return $doc;
    }
}
