<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Shop;
use Illuminate\Database\Seeder;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $bss = Shop::query()->updateOrCreate(
            ['code' => 'bss'],
            [
                'name' => 'Beginner Sewing Studio',
                'tagline' => 'Sew simple · Create beautiful',
                'badge_label' => 'Soft & floral',
                'theme' => 'lilac',
                'cta_label' => 'Enter the studio',
                'description' => 'Gentle, romantic patterns for total beginners — florals, soft neutrals, and calm step-by-step video tutorials.',
                'images' => null,
                'is_default' => true,
                'is_active' => true,
                'sort_order' => 0,
            ],
        );

        Shop::query()->updateOrCreate(
            ['code' => 'mint'],
            [
                'name' => 'DIY and Mint Tea',
                'tagline' => 'Bold prints · Everyday bags',
                'badge_label' => 'Bold & playful',
                'theme' => 'mint',
                'cta_label' => 'Visit the shop',
                'description' => 'Colourful, eclectic makes with personality — bold prints, paisley, and clever everyday bags for confident stitchers.',
                'images' => null,
                'is_default' => false,
                'is_active' => true,
                'sort_order' => 1,
            ],
        );

        // Only backfill products that still have no shop.
        Product::query()
            ->whereNull('shop_id')
            ->update(['shop_id' => $bss->id]);
    }
}
