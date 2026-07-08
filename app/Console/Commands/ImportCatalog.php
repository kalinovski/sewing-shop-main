<?php

namespace App\Console\Commands;

use App\Services\CatalogImporter;
use Illuminate\Console\Command;

class ImportCatalog extends Command
{
    protected $signature = 'catalog:import';

    protected $description = 'Import products from docs/data/catalog.sql and copy images into storage';

    public function handle(CatalogImporter $importer): int
    {
        $result = $importer->import();

        $this->info("Imported {$result['imported']} products, skipped {$result['skipped']}.");

        return self::SUCCESS;
    }
}
