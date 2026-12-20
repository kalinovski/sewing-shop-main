<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\Media;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    private const PLACEHOLDER = 'images/placeholder-product.png';

    public function run(): void
    {
        $this->seedCategories();
        $this->seedBlogPosts();
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $items = [
            ['code' => 'bags', 'name' => 'Bags', 'sort_order' => 1],
            ['code' => 'pouches', 'name' => 'Pouches', 'sort_order' => 2],
            ['code' => 'organizers', 'name' => 'Organizers', 'sort_order' => 3],
            ['code' => 'home-accessories', 'name' => 'Home Accessories', 'sort_order' => 4],
            ['code' => 'bundles', 'name' => 'Bundles', 'sort_order' => 5],
        ];

        $map = [];
        foreach ($items as $item) {
            $map[$item['code']] = Category::query()->updateOrCreate(
                ['code' => $item['code']],
                [...$item, 'is_active' => true],
            );
        }

        return $map;
    }

    private function seedBlogPosts(): void
    {
        $categories = [
            'guides' => BlogCategory::query()->updateOrCreate(['code' => 'guides'], ['name' => 'Guides', 'sort_order' => 1]),
            'tutorials' => BlogCategory::query()->updateOrCreate(['code' => 'tutorials'], ['name' => 'Tutorials', 'sort_order' => 2]),
            'fabric' => BlogCategory::query()->updateOrCreate(['code' => 'fabric'], ['name' => 'Fabric', 'sort_order' => 3]),
            'gifts' => BlogCategory::query()->updateOrCreate(['code' => 'gifts'], ['name' => 'Gifts', 'sort_order' => 4]),
            'inspiration' => BlogCategory::query()->updateOrCreate(['code' => 'inspiration'], ['name' => 'Inspiration', 'sort_order' => 5]),
        ];

        $posts = [
            ['code' => 'how-to-sew-first-zip-pouch', 'category' => 'tutorials', 'title' => 'How to Sew Your First Zip Pouch', 'excerpt' => 'Zippers scare a lot of beginners — they shouldn\'t. Here\'s the calm, step-by-step way to sew a lined zip pouch you\'ll actually be proud of.', 'read' => 5],
            ['code' => 'best-beginner-sewing-projects', 'category' => 'guides', 'title' => 'Best beginner sewing projects to try first', 'excerpt' => 'Ten little makes that build real skills without the overwhelm.', 'read' => 6],
            ['code' => 'easy-cosmetic-bag-tutorial', 'category' => 'tutorials', 'title' => 'Easy cosmetic bag tutorial', 'excerpt' => 'A soft, quilted zip bag you can finish in an afternoon.', 'read' => 7],
            ['code' => 'best-fabrics-for-beginners', 'category' => 'fabric', 'title' => 'Best fabrics for beginners', 'excerpt' => 'Why quilting cotton is your friend, and what to avoid at first.', 'read' => 5],
            ['code' => 'handmade-gifts-in-an-hour', 'category' => 'gifts', 'title' => '8 handmade gifts you can sew in an hour', 'excerpt' => 'Quick, thoughtful makes for birthdays and holidays.', 'read' => 6],
            ['code' => 'how-to-sew-first-pouch', 'category' => 'tutorials', 'title' => 'How to sew your first pouch', 'excerpt' => 'The lined-pouch method that works for almost any bag.', 'read' => 5],
            ['code' => 'calm-guide-to-reading-pdf-patterns', 'category' => 'guides', 'title' => 'A calm guide to reading PDF patterns', 'excerpt' => 'Seam allowances, notches, and print settings, demystified.', 'read' => 4],
            ['code' => 'fabric-guide-prints-for-small-projects', 'category' => 'fabric', 'title' => 'Fabric guide: choosing prints for small projects', 'excerpt' => 'How scale and colour change the look of a finished make.', 'read' => 6],
            ['code' => 'cosy-sewing-corner', 'category' => 'inspiration', 'title' => 'Building a cosy little sewing corner', 'excerpt' => 'You don\'t need a studio — just a tidy, happy nook.', 'read' => 5],
            ['code' => 'how-to-quilt-for-puffy-finish', 'category' => 'tutorials', 'title' => 'How to quilt fabric for a puffy finish', 'excerpt' => 'Simple straight-line quilting that adds instant softness.', 'read' => 7],
            ['code' => 'beginners-guide-to-choosing-fabric', 'category' => 'fabric', 'title' => "A beginner's guide to choosing fabric", 'excerpt' => 'Cotton, linen, and blends — what works for your first projects.', 'read' => 7],
        ];

        foreach ($posts as $i => $row) {
            $post = BlogPost::query()->updateOrCreate(
                ['code' => $row['code']],
                [
                    'blog_category_id' => $categories[$row['category']]->id,
                    'title' => $row['title'],
                    'excerpt' => $row['excerpt'],
                    'read_time_minutes' => $row['read'],
                    'is_published' => true,
                    'published_at' => now()->subDays($i + 1),
                ],
            );

            // Keep a picture already chosen for the article; only new posts get the placeholder.
            $current = $post->media()->where('role', 'main')->first();
            if ($current && $current->path !== self::PLACEHOLDER) {
                continue;
            }

            $post->media()->delete();
            $post->media()->create([
                'type' => 'image',
                'role' => 'main',
                'disk' => 'public',
                'path' => self::PLACEHOLDER,
                'alt' => $post->title,
                'sort_order' => 0,
            ]);
        }
    }
}

