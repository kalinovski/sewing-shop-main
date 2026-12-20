<?php

namespace Database\Seeders;

use App\Services\CatalogImporter;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['bss', 'mint'] as $shop) {
            $result = app(CatalogImporter::class)->import($shop);
            $this->command?->info(
                "Catalog [{$result['shop']}]: {$result['imported']} imported, {$result['skipped']} skipped."
            );
        }
    }
}
