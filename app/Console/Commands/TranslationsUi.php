<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Tag;
use App\Services\Catalog\CatalogFilters;
use App\Services\I18n\MachineTranslator;
use App\Support\Locales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Interface strings of the storefront: collects every English text that goes through __()
 * (views, storefront controllers, labels from config and models, JS strings) and
 * machine-translates the missing ones into lang/{locale}.json. Existing translations
 * are kept, so a hand-corrected line is never overwritten (unless --force).
 */
class TranslationsUi extends Command
{
    protected $signature = 'translations:ui
        {--locale=* : de, fr, es, pt (default: all)}
        {--list : only show the collected English strings}
        {--prune : drop keys that are no longer used}
        {--force : translate everything again}';

    protected $description = 'Collect storefront interface strings and machine-translate the missing ones';

    public function handle(MachineTranslator $translator): int
    {
        $keys = $this->collect();
        $this->info(count($keys).' interface strings.');

        if ($this->option('list')) {
            foreach ($keys as $key) {
                $this->line($key);
            }

            return self::SUCCESS;
        }

        foreach ($this->option('locale') ?: Locales::prefixed() as $locale) {
            $path = lang_path("{$locale}.json");
            $current = File::exists($path) ? (json_decode(File::get($path), true) ?: []) : [];

            $missing = $this->option('force')
                ? array_combine($keys, $keys)
                : array_combine($missing = array_values(array_diff($keys, array_keys($current))), $missing);

            if ($missing) {
                $this->line("{$locale}: translating ".count($missing).'…');
                // Keys are the English texts themselves; send short ids instead.
                $ids = array_combine(array_map(fn ($i) => 's'.$i, array_keys(array_values($missing))), array_values($missing));
                $done = $translator->translate($ids, $locale, 'interface');
                foreach ($done as $id => $value) {
                    $current[$ids[$id]] = $value;
                }
                $this->line("{$locale}: +".count($done).(count($done) < count($missing) ? ' ('.(count($missing) - count($done)).' failed, run again)' : ''));
            }

            if ($this->option('prune')) {
                $current = array_intersect_key($current, array_flip($keys));
            }

            ksort($current, SORT_NATURAL | SORT_FLAG_CASE);
            File::ensureDirectoryExists(lang_path());
            File::put($path, json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    protected function collect(): array
    {
        $keys = [];

        // 1. Literal __('…') / __("…") / @lang('…') in storefront code.
        $files = collect(File::allFiles(resource_path('views')))
            ->reject(fn ($f) => in_array($f->getFilename(), ['manager.blade.php', 'welcome.blade.php']))
            ->merge(collect(File::allFiles(app_path('Http/Controllers')))->reject(fn ($f) => str_contains($f->getPathname(), 'Manager')))
            ->merge(File::allFiles(app_path('Models')))
            ->merge(File::allFiles(app_path('Notifications')))
            ->merge(File::allFiles(app_path('Services')))
            ->merge(File::allFiles(app_path('Services/Catalog')));

        foreach ($files as $file) {
            $code = File::get($file->getPathname());
            preg_match_all("/(?:__|@lang|trans)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/s", $code, $m1);
            preg_match_all('/(?:__|@lang|trans)\\(\\s*"((?:[^"\\\\]|\\\\.)*)"/s', $code, $m2);
            foreach ($m1[1] as $s) {
                $keys[] = str_replace(["\\'", '\\\\'], ["'", '\\'], $s);
            }
            foreach ($m2[1] as $s) {
                $keys[] = stripcslashes($s);
            }

            // Literal texts handed to components that translate them (label="Email", hint="…").
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                preg_match_all('/<x-[a-z-]+\\b[^>]*>/s', $code, $tags);
                foreach ($tags[0] as $tag) {
                    preg_match_all('/\\s(label|hint|title|text|button|placeholder|heading|intro|see-all-label)="([^"{:$][^"]*)"/', $tag, $attrs, PREG_SET_ORDER);
                    foreach ($attrs as $a) {
                        if (! preg_match('/^[A-Z0-9-]+$/', $a[2]) && ! str_contains($a[2], '__(')) {
                            $keys[] = $a[2];
                        }
                    }
                }
            }
        }

        // 2. Labels kept in arrays of models/services/views and shown through __($value).
        $keys = array_merge($keys,
            array_values(Product::SKILL_LEVELS), array_values(Product::SEW_TIMES), array_values(Product::SIZES),
            array_values(Tag::GROUPS), array_values(CatalogFilters::LABELS),
            config('js-strings', []),
        );
        foreach (['Order.php' => 'statusLabel', 'GiftCard.php' => 'problem'] as $model => $method) {
            $code = File::get(app_path("Models/{$model}"));
            if (preg_match('/function '.$method.'\\b.*?\\n    \\}/s', $code, $body)) {
                preg_match_all("/=>\\s*'((?:[^'\\\\]|\\\\.)*)'/", $body[0], $m);
                $keys = array_merge($keys, array_map(fn ($s) => str_replace("\\'", "'", $s), $m[1]));
            }
        }
        preg_match_all("/'(?:title|description|details)'\\s*=>\\s*'((?:[^'\\\\]|\\\\.)*)'/", File::get(resource_path('views/components/cookie-consent.blade.php')), $m);
        $keys = array_merge($keys, array_map(fn ($s) => str_replace("\\'", "'", $s), $m[1]));

        // English purchase / consent lines of the legal brief, shown translated in the other shop languages.
        $legal = require resource_path('legal/en.php');
        foreach (['warning', 'refund_link', 'type', 'contents', 'languages', 'print_formats', 'delivery', 'terms_link',
            'consent_privacy', 'consent_digital', 'show_full_consent', 'full_consent_title', 'full_consent',
            'accept_terms', 'pay', 'error_privacy', 'error_digital'] as $key) {
            $keys[] = $legal['ui'][$key];
        }

        // 3. Texts from config shown through __().
        foreach (['shop.nav', 'shop.footer', 'shop.announcements', 'shop.announcement', 'pages', 'home.lessons'] as $path) {
            $value = config($path);
            is_array($value) ? $this->leaves($value, $keys) : (is_string($value) && $keys[] = $value);
        }

        return collect($keys)
            ->map(fn ($k) => (string) $k)
            ->filter(fn ($k) => trim($k) !== '' && preg_match('/\\pL/u', $k) && ! preg_match('#^(https?://|/|\\#|mailto:)#', $k) && ! filter_var($k, FILTER_VALIDATE_EMAIL))
            ->reject(fn ($k) => $k === config('shop.name'))
            ->unique()->sort()->values()->all();
    }

    protected function leaves(array $tree, array &$keys): void
    {
        foreach ($tree as $key => $value) {
            if (is_array($value)) {
                $this->leaves($value, $keys);
            } elseif (is_string($value) && ! in_array($key, Locales::UNTRANSLATED_KEYS, true) && preg_match('/\\s|^[A-Z][a-z]+$/u', $value)) {
                $keys[] = $value;
            }
        }
    }
}
