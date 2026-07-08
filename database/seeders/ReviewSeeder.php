<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Review;
use App\Models\ReviewAggregate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        ReviewAggregate::query()->updateOrCreate(
            ['source' => 'etsy'],
            ['average_rating' => 4.9, 'total_count' => 1342],
        );

        $reviews = [
            ['name' => 'Anna R.', 'meta' => 'Mar 2026 · Puffy Cosmetic Bag', 'text' => 'I had never touched a sewing machine before this. The video made the zipper part so clear that mine turned out perfect on the first try. So proud of it!', 'legacy_id' => 5],
            ['name' => 'Megan T.', 'meta' => 'Feb 2026 · Zipper Pouch Trio', 'text' => 'Zippers finally clicked for me thanks to this. The instructions are calm and beginner-friendly, no assumed knowledge. Already bought two more patterns.', 'legacy_id' => 13],
            ['name' => 'Priya S.', 'meta' => 'Feb 2026 · Everyday Tote', 'text' => 'The PDF printed at exactly the right size and the pieces matched up beautifully. Such a well-tested pattern. My tote gets compliments everywhere.', 'legacy_id' => 2],
            ['name' => 'Lauren K.', 'meta' => 'Jan 2026 · Book Sleeve', 'text' => 'Finished it in one evening with a glass of wine. The step photos are lovely and the video filled in the one bit I was unsure about. Highly recommend for newbies.', 'legacy_id' => 4],
            ['name' => 'Sofia M.', 'meta' => 'Feb 2026 · Glasses Case', 'text' => 'Made five of these as gifts. Quick, satisfying, and everyone thinks I bought them. The instructions leave nothing to guesswork.', 'legacy_id' => 3],
            ['name' => 'Emma D.', 'meta' => 'Mar 2026 · Beginner Starter Bundle', 'text' => 'Worth every penny. Having several patterns in the same clear style meant each project felt a little easier than the last. Best money I\'ve spent learning to sew.', 'legacy_id' => 6],
            ['name' => 'Chloe B.', 'meta' => 'Jan 2026 · Phone Pouch', 'text' => 'So beginner friendly. I love that there\'s a video for every tricky step — it\'s like having a patient teacher next to you.', 'legacy_id' => 1],
            ['name' => 'Hannah W.', 'meta' => 'Feb 2026 · Fabric Basket', 'text' => 'Downloaded instantly and started the same night. Clear, gentle, and genuinely fun. This shop has completely got me into sewing.', 'legacy_id' => 12],
            ['name' => 'Grace L.', 'meta' => 'Mar 2026 · Desk Organizer', 'text' => 'The quilting tips alone were worth it. Everything is explained like you\'ve never done it before, which is exactly what I needed. Thank you!', 'legacy_id' => 11],
        ];

        foreach ($reviews as $i => $row) {
            $product = isset($row['legacy_id'])
                ? Product::query()->where('legacy_id', $row['legacy_id'])->first()
                : null;

            Review::query()->updateOrCreate(
                ['source' => 'etsy', 'external_id' => 'demo-'.($i + 1)],
                [
                    'reviewer_name' => $row['name'],
                    'rating' => 5,
                    'body' => $row['text'],
                    'product_id' => $product?->id,
                    'product_name' => $product?->name ?? Str::after($row['meta'], ' · '),
                    'reviewed_at' => now()->subMonths(rand(0, 3)),
                    'is_verified' => true,
                    'is_featured' => true,
                    'is_published' => true,
                    'sort_order' => $i + 1,
                ],
            );
        }
    }
}
