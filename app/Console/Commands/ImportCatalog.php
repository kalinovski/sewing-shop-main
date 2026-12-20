<?php

namespace App\Console\Commands;

use App\Services\CatalogImporter;
use Illuminate\Console\Command;

class ImportCatalog extends Command
{
    protected $signature = 'catalog:import {shop=bss : Shop code (bss|mint)}';

    protected $description = 'Import products from docs/data catalog SQL and attach images';

    public function handle(CatalogImporter $importer): int
    {
        $shop = (string) $this->argument('shop');

        $result = $importer->import($shop);

        $this->info("Shop [{$result['shop']}]: imported {$result['imported']} products, skipped {$result['skipped']}.");

        return self::SUCCESS;
    }
}
