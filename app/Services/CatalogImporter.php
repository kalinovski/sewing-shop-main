<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ExternalLink;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogImporter
{
    public function __construct(
        private readonly CatalogSqlParser $parser,
    ) {}

    /** @return array{imported: int, skipped: int} */
    public function import(): array
    {
        $sqlPath = config('catalog.sql_path');
        $imagesPath = config('catalog.images_path');
        $skipIds = config('catalog.skip_legacy_ids', []);
        $freeIds = config('catalog.free_legacy_ids', []);

        if (! is_file($sqlPath)) {
            throw new \RuntimeException("Catalog SQL not found: {$sqlPath}");
        }

        $rows = $this->parser->parse(file_get_contents($sqlPath));
        $categories = Category::query()->pluck('id', 'code');
        $imported = 0;
        $skipped = 0;

        Product::query()->whereNotNull('legacy_id')->each(function (Product $product): void {
            $product->media()->delete();
            $product->files()->delete();
            $product->externalLinks()->delete();
            $product->categories()->detach();
        });

        foreach ($rows as $row) {
            if (in_array($row['id'], $skipIds, true)) {
                $skipped++;
                continue;
            }

            $code = $this->productCode($row['id'], $row['title']);
            $skillLevel = $this->detectSkillLevel($row['description'], $row['title']);
            $isBundle = str_contains(strtolower($row['title']), 'bundle');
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
                    'is_featured' => in_array($row['id'], [1, 5, 6, 13], true),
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

        Product::query()
            ->whereNull('legacy_id')
            ->whereIn('code', $this->demoProductCodes())
            ->delete();

        return ['imported' => $imported, 'skipped' => $skipped];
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
            return 'hard';
        }

        if (str_contains($haystack, 'intermediate')) {
            return 'intermediate';
        }

        if (str_contains($haystack, 'advanced') || str_contains($haystack, ' hard ')) {
            return 'hard';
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

        if (str_contains($titleLower, 'organizer') || str_contains($titleLower, 'brush roll')) {
            $codes[] = 'organizers';
        }

        if (str_contains($titleLower, 'book sleeve') || str_contains($titleLower, 'reading')) {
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
            || str_contains($titleLower, 'charm')
        ) {
            $codes[] = 'pouches';
        }

        if (str_contains($titleLower, 'phone bag') || str_contains($titleLower, 'tote') || str_contains($titleLower, ' crossbody')) {
            $codes[] = 'bags';
        }

        return array_values(array_unique($codes ?: ['pouches']));
    }

    private function importAssets(Product $product, int $legacyId, string $imagesPath): void
    {
        $sourceDir = $imagesPath.DIRECTORY_SEPARATOR.$legacyId;

        $product->media()->delete();
        $product->files()->delete();

        if (! is_dir($sourceDir)) {
            return;
        }

        $storageDir = config('catalog.storage_prefix').'/'.$legacyId;
        Storage::disk('public')->makeDirectory($storageDir);

        $files = collect(File::files($sourceDir))
            ->sortBy(fn (\SplFileInfo $file) => $file->getFilename())
            ->values();

        $imageSort = 0;
        $fileSort = 0;
        $mainAssigned = false;

        foreach ($files as $file) {
            $extension = strtolower($file->getExtension());
            $targetPath = $storageDir.'/'.$file->getFilename();
            Storage::disk('public')->put($targetPath, file_get_contents($file->getPathname()));

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                $role = ! $mainAssigned ? 'main' : 'gallery';
                $mainAssigned = true;

                $product->media()->create([
                    'type' => 'image',
                    'role' => $role,
                    'disk' => 'public',
                    'path' => $targetPath,
                    'alt' => $product->name,
                    'sort_order' => $imageSort++,
                ]);

                continue;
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
