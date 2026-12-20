<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);
        $this->call(ShopSeeder::class);
        $this->call(DemoSeeder::class);
        $this->call(CatalogSeeder::class);
        $this->call(ReviewSeeder::class);
        $this->call(StorefrontSectionsSeeder::class);
    }
}
