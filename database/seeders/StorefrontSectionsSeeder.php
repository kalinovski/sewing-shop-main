<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Storefront sections (categories) and tags for the unified shop.
 *
 * Idempotent: re-running updates names/descriptions and adds missing links.
 * It never detaches a product from a category or a tag set in the manager.
 *
 *   php artisan db:seed --class=StorefrontSectionsSeeder
 */
class StorefrontSectionsSeeder extends Seeder
{
    /** Sections in menu order. `match` is a regex run against the product name. */
    private const SECTIONS = [
        'phone-bags' => [
            'name' => 'Phone Bags & Wristlets',
            'description' => 'Wristlets, phone pouches and card wallets — small, quick projects you will use every day.',
            'match' => '/phone|wallet|card holder|wristlet/i',
        ],
        'bags' => [
            'name' => 'Bags & Totes',
            'description' => 'Small bags, totes, crossbody and shoulder bags, clutches and bottle carriers.',
            'match' => '/\btote|crossbody|clutch|shoulder bag|handbag|bottle|purse|bag set/i',
        ],
        'makeup-bags' => [
            'name' => 'Cosmetic Bags',
            'description' => 'Zipper cosmetic pouches, clear vinyl bags, brush rolls and manicure cases.',
            'match' => '/cosmetic|makeup|manicure|brush|hygiene|beauty/i',
        ],
        'pencil-cases' => [
            'name' => 'Pencil Cases',
            'description' => 'Pencil cases, pen holders and planner organizers for school, work and crafts.',
            'match' => '/pencil|pen holder|planner|a4 organi[sz]er|school/i',
        ],
        'organizers' => [
            'name' => 'Organizers & Holders',
            'description' => 'Fabric baskets, car visor organizers, jewelry rolls and craft storage.',
            'match' => '/organi[sz]er|storage|basket|jewelry|visor|thread|holder/i',
        ],
        'accessories' => [
            'name' => 'Everyday & Puffy Accessories',
            'description' => 'Puffy pouches, bow charms, drawstring bags and other little things that make the day nicer.',
            'match' => '/puffy|charm|drawstring|scrunchie|heart wallet|ruffle/i',
        ],
        'book-lovers' => [
            'name' => 'Book & Device Sleeves',
            'description' => 'Padded book sleeves, Kindle and tablet covers, glasses cases for readers.',
            'match' => '/book|kindle|tablet|reading|glasses|eyeglass/i',
        ],
        'holidays' => [
            'name' => 'Holidays & Gifts',
            'description' => 'Christmas gift boxes, Easter bunny bags, Halloween candy pouches and other things to give.',
            'match' => '/christmas|easter|halloween|gift|candy|new year/i',
        ],
        'bundles' => [
            'name' => 'Bundles & Sets',
            'description' => 'Several patterns together for a better price — sew a matching set.',
            'match' => '/bundle|set of|\b\d+ (sewing )?patterns|\d patterns in 1/i',
        ],
        'board-games' => [
            'name' => 'Board Games',
            'description' => 'Sewn fabric board games and game bags — screen-free fun for the whole family.',
            'match' => '/board game|tic.?tac|checkers|chess|\bgame\b/i',
        ],
    ];

    /** Old sections no longer shown on the storefront (kept in the DB with their links). */
    private const RETIRED = ['home-accessories', 'pouches'];

    /** Tags derived from product names: code => [name, regex]. */
    private const TAGS = [
        'zipper' => ['Zipper', '/zip/i'],
        'quilted' => ['Quilted & puffy', '/quilt|puffy|padded/i'],
        'crossbody' => ['Crossbody', '/crossbody/i'],
        'wristlet' => ['Wristlet', '/wristlet/i'],
        'phone' => ['Phone', '/phone/i'],
        'travel' => ['Travel', '/travel/i'],
        'kids' => ['For kids', '/\bkids?\b|school/i'],
        'christmas' => ['Christmas', '/christmas|new year|holiday/i'],
        'easter' => ['Easter', '/easter/i'],
        'halloween' => ['Halloween', '/halloween/i'],
        'gift-idea' => ['Gift idea', '/gift|candy|omiyage/i'],
        'coquette' => ['Coquette & bows', '/coquette|\bbow\b|ruffle/i'],
        'vinyl' => ['Clear vinyl', '/vinyl|clear|transparent/i'],
        'patchwork' => ['Patchwork', '/patchwork/i'],
        'embroidery' => ['Embroidery', '/embroider/i'],
        'drawstring' => ['Drawstring', '/drawstring/i'],
        'makeup' => ['Makeup & beauty', '/cosmetic|makeup|beauty|manicure|brush/i'],
        'reading' => ['Reading', '/book|kindle|reading/i'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $sections = $this->upsertSections();
            $tags = $this->upsertTags();

            Product::query()->withTrashed()->get()->each(function (Product $product) use ($sections, $tags) {
                $this->assignSections($product, $sections);
                $this->assignTags($product, $tags);
            });
        });
    }

    /** @return array<string, Category> */
    private function upsertSections(): array
    {
        $result = [];
        $order = 10;

        foreach (self::SECTIONS as $code => $section) {
            $result[$code] = Category::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => $section['name'],
                    'description' => $section['description'],
                    'sort_order' => $order,
                    'is_active' => true,
                ],
            );
            $order += 10;
        }

        Category::query()->whereIn('code', self::RETIRED)->update(['is_active' => false]);

        return $result;
    }

    /** @return array<string, Tag> */
    private function upsertTags(): array
    {
        $result = [];

        foreach (self::TAGS as $code => [$name]) {
            $result[$code] = Tag::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }

        return $result;
    }

    /** @param array<string, Category> $sections */
    private function assignSections(Product $product, array $sections): void
    {
        $matched = [];

        foreach (self::SECTIONS as $code => $section) {
            if (preg_match($section['match'], $product->name)) {
                $matched[] = $sections[$code]->id;
            }
        }

        if ($product->is_bundle) {
            $matched[] = $sections['bundles']->id;
        }


        // Anything left over goes to everyday accessories.
        if ($matched === []) {
            $matched[] = $sections['accessories']->id;
        }

        $existing = $product->categories()->pluck('categories.id')->all();
        $next = count($existing);

        foreach (array_unique($matched) as $categoryId) {
            if (! in_array($categoryId, $existing, true)) {
                $product->categories()->attach($categoryId, ['sort_order' => $next++]);
            }
        }
    }

    /** @param array<string, Tag> $tags */
    private function assignTags(Product $product, array $tags): void
    {
        $ids = [];

        foreach (self::TAGS as $code => [, $pattern]) {
            if (preg_match($pattern, $product->name)) {
                $ids[] = $tags[$code]->id;
            }
        }

        if ($ids !== []) {
            $product->tags()->syncWithoutDetaching($ids);
        }
    }
}
