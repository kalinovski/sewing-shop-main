<?php

namespace App\Console\Commands;

use App\Services\I18n\ContentTranslations;
use App\Support\Locales;
use Illuminate\Console\Command;

class TranslationsSync extends Command
{
    protected $signature = 'translations:sync
        {--locale=* : de, fr, es, pt (default: all)}
        {--type=* : tag, category, collection, product, product_list_item, product_detail, blog_post}
        {--id=* : only these records (with one --type)}
        {--force : translate again even if up to date}';

    protected $description = 'Machine-translate new and changed catalog/blog texts into the storefront languages';

    public function handle(ContentTranslations $translations): int
    {
        $locales = $this->option('locale') ?: Locales::prefixed();
        $ids = $this->option('id') ? array_map('intval', $this->option('id')) : null;

        $stats = $translations->sync($locales, $this->option('type'), $ids, (bool) $this->option('force'), fn ($line) => $this->line($line));

        $this->info(array_sum($stats) ? 'Done: '.array_sum($stats).' fields.' : 'Everything is translated.');

        return self::SUCCESS;
    }
}
