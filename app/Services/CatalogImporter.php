<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogImporter
{
    public function __construct(
        private readonly CatalogSqlParser $parser,
        private readonly MediaVariantGenerator $variants,
    ) {}

    /** @return array{imported: int, skipped: int, shop: string} */
    public function import(string $shopCode = 'bss'): array
    {
        $sources = config('catalog.sources', []);
        $source = $sources[$shopCode] ?? null;

        if (! is_array($source)) {
            throw new \InvalidArgumentException("Unknown catalog source [{$shopCode}].");
        }

        $sqlPath = $source['sql_path'] ?? null;
        $imagesPath = $source['images_path'] ?? null;
        $featuredIds = $source['featured_legacy_ids'] ?? [];
        $skipIds = config('catalog.skip_legacy_ids', []);
        $freeIds = config('catalog.free_legacy_ids', []);

        if (! is_string($sqlPath) || ! is_file($sqlPath)) {
            throw new \RuntimeException("Catalog SQL not found: {$sqlPath}");
        }

        if (! is_string($imagesPath) || $imagesPath === '') {
            throw new \RuntimeException("Catalog images path missing for [{$shopCode}].");
        }

        $shopId = Shop::query()->where('code', $shopCode)->value('id');

        if (! $shopId) {
            throw new \RuntimeException("Shop [{$shopCode}] not found. Run ShopSeeder first.");
        }

        $rows = $this->parser->parse(file_get_contents($sqlPath));
        $legacyIds = array_column($rows, 'id');
        $categories = Category::query()->pluck('id', 'code');
        $imported = 0;
        $skipped = 0;

        Product::query()
            ->whereIn('legacy_id', $legacyIds)
            ->each(function (Product $product): void {
                $product->media()->delete();
                $product->files()->delete();
                $product->externalLinks()->delete();
                $product->categories()->detach();
            });

        foreach ($rows as $row) {
            if ($shopCode === 'bss' && in_array($row['id'], $skipIds, true)) {
                $skipped++;
                continue;
            }

            $code = $this->productCode($row['id'], $row['title']);
            $skillLevel = $this->detectSkillLevel($row['description'], $row['title']);
            $isBundle = str_contains(strtolower($row['title']), 'bundle')
                || str_contains(strtolower($row['title']), 'set of')
                || preg_match('/\b\d+\s+(sewing\s+)?patterns?\b/i', $row['title']) === 1;
            $categoryCodes = $this->resolveCategories($row['id'], $row['title'], $isBundle);

            $primaryCategoryId = null;
            foreach ($categoryCodes as $categoryCode) {
                if ($categories->has($categoryCode)) {
                    $primaryCategoryId ??= $categories[$categoryCode];
                }
            }

            $product = Product::query()->updateOrCreate(
                ['legacy_id' => $row['id']],
                [
                    'shop_id' => $shopId,
                    'code' => $code,
                    'category_id' => $primaryCategoryId,
                    'name' => $this->cleanTitle($row['title']),
                    'short_description' => $this->shortDescription($row['description']),
                    'description' => $this->formatDescription($row['description']),
                    'price' => 0,
                    'skill_level' => $skillLevel,
                    'is_free' => in_array($row['id'], $freeIds, true),
                    'is_bundle' => $isBundle,
                    'is_published' => true,
                    'is_featured' => in_array($row['id'], $featuredIds, true),
                    'sort_order' => $row['id'],
                    'published_at' => $this->parseTimestamp($row['created_at']),
                ],
            );

            $product->externalLinks()->delete();
            $product->externalLinks()->create([
                'type' => 'etsy',
                'label' => 'Buy on Etsy',
                'url' => $row['link'],
                'sort_order' => 0,
            ]);

            $categoryIds = [];
            foreach ($categoryCodes as $index => $categoryCode) {
                if ($categories->has($categoryCode)) {
                    $categoryIds[$categories[$categoryCode]] = ['sort_order' => $index];
                }
            }
            $product->categories()->sync($categoryIds);

            $this->importAssets($product, $row['id'], $imagesPath);
            $imported++;
        }

        if ($shopCode === 'bss') {
            Product::query()
                ->whereNull('legacy_id')
                ->whereIn('code', $this->demoProductCodes())
                ->delete();
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'shop' => $shopCode,
        ];
    }

    private function productCode(int $legacyId, string $title): string
    {
        $slug = Str::slug(Str::limit($title, 80, ''));
        $slug = $slug !== '' ? $slug : 'product';

        return "{$slug}-{$legacyId}";
    }

    private function cleanTitle(string $title): string
    {
        $title = preg_replace('/\s+/', ' ', trim($title)) ?? $title;

        return Str::limit($title, 250, '');
    }

    private function shortDescription(string $description): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', $description) ?? $description);

        return Str::limit($plain, 280, '…');
    }

    private function formatDescription(string $description): string
    {
        $paragraphs = preg_split("/\r\n|\n|\r/", trim($description)) ?: [];
        $html = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if ($paragraph === '') {
                continue;
            }

            $escaped = e($paragraph);
            $escaped = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
            $html[] = '<p>'.$escaped.'</p>';
        }

        return implode("\n", $html);
    }

    private function detectSkillLevel(string $description, string $title): string
    {
        $haystack = strtolower($description.' '.$title);

        if (preg_match('/skill\s*level:\s*(beginner|easy)/i', $haystack)) {
            return 'beginner';
        }

        if (preg_match('/skill\s*level:\s*intermediate/i', $haystack)) {
            return 'intermediate';
        }

        if (preg_match('/skill\s*level:\s*(hard|advanced)/i', $haystack)) {
            return 'advanced';
        }

        if (str_contains($haystack, 'intermediate')) {
            return 'intermediate';
        }

        if (str_contains($haystack, 'advanced') || str_contains($haystack, ' hard ')) {
            return 'advanced';
        }

        return 'beginner';
    }

    /** @return list<string> */
    private function resolveCategories(int $legacyId, string $title, bool $isBundle): array
    {
        $overrides = config('catalog.category_overrides', []);
        if (isset($overrides[$legacyId])) {
            return $overrides[$legacyId];
        }

        $titleLower = strtolower($title);
        $codes = [];

        if ($isBundle) {
            $codes[] = 'bundles';
        }

        if (str_contains($titleLower, 'organizer') || str_contains($titleLower, 'brush roll') || str_contains($titleLower, 'storage')) {
            $codes[] = 'organizers';
        }

        if (
            str_contains($titleLower, 'book sleeve')
            || str_contains($titleLower, 'reading')
            || str_contains($titleLower, 'gift box')
            || str_contains($titleLower, 'gift bag')
            || str_contains($titleLower, 'christmas')
            || str_contains($titleLower, 'easter')
            || str_contains($titleLower, 'halloween')
        ) {
            $codes[] = 'home-accessories';
        }

        if (str_contains($titleLower, 'charm') && ! str_contains($titleLower, 'pouch') && ! str_contains($titleLower, 'bag')) {
            $codes[] = 'home-accessories';
        }

        if (
            str_contains($titleLower, 'pouch')
            || str_contains($titleLower, 'cosmetic')
            || str_contains($titleLower, 'glasses')
            || str_contains($titleLower, 'wristlet')
            || str_contains($titleLower, 'pencil case')
            || str_contains($titleLower, 'wallet')
            || str_contains($titleLower, 'charm')
        ) {
            $codes[] = 'pouches';
        }

        if (
            str_contains($titleLower, 'phone bag')
            || str_contains($titleLower, 'tote')
            || str_contains($titleLower, 'crossbody')
            || str_contains($titleLower, 'handbag')
            || str_contains($titleLower, 'clutch')
            || str_contains($titleLower, 'bottle')
            || str_contains($titleLower, 'thermos')
        ) {
            $codes[] = 'bags';
        }

        return array_values(array_unique($codes ?: ['pouches']));
    }

    private function importAssets(Product $product, int $legacyId, string $imagesPath): void
    {
        $sourceDir = $imagesPath.DIRECTORY_SEPARATOR.$legacyId;
        $storageDir = config('catalog.storage_prefix').'/'.$legacyId;

        $product->media()->delete();
        $product->files()->delete();

        if (! is_dir($sourceDir)) {
            return;
        }

        Storage::disk('public')->makeDirectory($storageDir);

        $files = collect(File::files($sourceDir))
            ->sortBy(fn (\SplFileInfo $file) => $file->getFilename())
            ->values();

        $publicRoot = realpath(Storage::disk('public')->path('')) ?: '';
        $sourceReal = realpath($sourceDir) ?: '';
        $alreadyInPublic = $publicRoot !== ''
            && $sourceReal !== ''
            && str_starts_with($sourceReal, $publicRoot);

        $imageFiles = $files
            ->filter(fn (\SplFileInfo $file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true))
            ->sortByDesc(fn (\SplFileInfo $file) => $file->getSize())
            ->values();

        $otherFiles = $files->reject(
            fn (\SplFileInfo $file) => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
        )->values();

        $imageSort = 0;
        $fileSort = 0;

        foreach ($imageFiles as $index => $file) {
            $targetPath = $storageDir.'/'.$file->getFilename();

            if (! $alreadyInPublic) {
                Storage::disk('public')->put($targetPath, file_get_contents($file->getPathname()));
            }

            $media = $product->media()->create([
                'type' => 'image',
                'role' => $index === 0 ? 'main' : 'gallery',
                'disk' => 'public',
                'path' => $targetPath,
                'alt' => $product->name,
                'sort_order' => $imageSort++,
            ]);

            $this->variants->generate($media);
        }

        foreach ($otherFiles as $file) {
            $extension = strtolower($file->getExtension());
            $targetPath = $storageDir.'/'.$file->getFilename();

            if (! $alreadyInPublic) {
                Storage::disk('public')->put($targetPath, file_get_contents($file->getPathname()));
            }

            if ($extension === 'mp4') {
                $product->media()->create([
                    'type' => 'video',
                    'role' => 'gallery',
                    'disk' => 'public',
                    'path' => $targetPath,
                    'alt' => $product->name.' video',
                    'sort_order' => $imageSort++,
                ]);

                $product->files()->create([
                    'file_type' => 'video',
                    'label' => 'Tutorial video',
                    'disk' => 'public',
                    'path' => $targetPath,
                    'size_bytes' => $file->getSize(),
                    'sort_order' => $fileSort++,
                ]);

                continue;
            }

            $product->files()->create([
                'file_type' => $extension !== '' ? $extension : 'file',
                'label' => $file->getFilename(),
                'disk' => 'public',
                'path' => $targetPath,
                'size_bytes' => $file->getSize(),
                'sort_order' => $fileSort++,
            ]);
        }
    }

    private function parseTimestamp(string $value): ?\DateTimeInterface
    {
        try {
            return new \DateTimeImmutable(substr($value, 0, 19));
        } catch (\Exception) {
            return now();
        }
    }

    /** @return list<string> */
    private function demoProductCodes(): array
    {
        return [
            'puffy-cosmetic-bag',
            'everyday-tote',
            'book-sleeve',
            'phone-pouch',
            'glasses-case',
            'desk-organizer',
            'zipper-pouch-trio',
            'beginner-starter-bundle',
            'quilted-pencil-case',
            'fabric-basket',
            'makeup-brush-roll',
            'tote-pouch-bundle',
        ];
    }
}
