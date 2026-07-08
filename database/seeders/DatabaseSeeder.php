<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(ReviewSeeder::class);
    }
}
