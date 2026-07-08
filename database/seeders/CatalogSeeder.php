<?php

namespace Database\Seeders;

use App\Services\CatalogImporter;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $result = app(CatalogImporter::class)->import();

        $this->command?->info("Catalog import complete: {$result['imported']} products imported, {$result['skipped']} skipped.");
    }
}
