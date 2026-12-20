<?php

namespace App\Services\Assets;

use App\Models\AssetShare;
use App\Models\Product;
use App\Models\ProductAsset;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Temporary download links to a product's PDFs. Several files are packed into one zip
 * on the private assets disk; zips of links that stopped working are removed by prune().
 */
class AssetShares
{
    public const ZIP_DIR = 'shares';

    /** @param  list<int>  $assetIds  PDFs of this product, in the order to pack them. */
    public function create(Product $product, array $assetIds, ?int $userId = null): AssetShare
    {
        // Cheap, and keeps the folder clean even where the scheduler does not run.
        $this->prune();

        $assets = ProductAsset::query()
            ->where('product_id', $product->id)
            ->where('kind', 'pdf')
            ->whereKey($assetIds)
            ->get()
            ->sortBy(fn (ProductAsset $asset) => array_search($asset->id, $assetIds, true))
            ->values();

        if ($assets->isEmpty() || $assets->count() !== count(array_unique($assetIds))) {
            throw new RuntimeException('Файлы не найдены у этого товара.');
        }

        $disk = Storage::disk(ProductAsset::DISK);
        foreach ($assets as $asset) {
            if (! $disk->exists($asset->path)) {
                throw new RuntimeException("Файл «{$asset->original_name}» пропал из хранилища.");
            }
        }

        // Short, lowercase: a plain-looking key, still ~83 bits of chance to guess.
        $token = $this->newToken();
        $zipPath = null;
        $fileName = $assets->first()->original_name;

        if ($assets->count() > 1) {
            $zipPath = self::ZIP_DIR."/{$token}.zip";
            // Short and readable: the first words of the product name ("almond-mini-organizer-pdf.zip").
            $fileName = (Str::slug(Str::words((string) $product->name, 4, '')) ?: 'pattern-files').'.zip';
            $this->pack($assets, $disk->path($zipPath));
        }

        return AssetShare::query()->create([
            'token' => $token,
            'slug' => Str::limit(Str::slug(Str::words((string) $product->name, 3, '')), 50, '') ?: 'pattern',
            'product_id' => $product->id,
            'asset_ids' => $assets->pluck('id')->all(),
            'zip_path' => $zipPath,
            'file_name' => $fileName,
            'max_downloads' => max(1, (int) config('shop.file_links.downloads', 3)),
            'expires_at' => now()->addDays(max(1, (int) config('shop.file_links.days', 10))),
            'created_by' => $userId,
        ]);
    }

    /**
     * Counts one download, if the link still has one. Atomic, so two clicks at once
     * cannot both take the last download.
     */
    public function claim(AssetShare $share): bool
    {
        $taken = AssetShare::query()
            ->whereKey($share->id)
            ->where('expires_at', '>', now())
            ->whereColumn('downloads', '<', 'max_downloads')
            ->update(['downloads' => DB::raw('downloads + 1'), 'last_downloaded_at' => now()]);

        if ($taken) {
            $share->refresh();
        }

        return (bool) $taken;
    }

    /** Removes zips of links that expired or are used up. Rows stay, as a record of what was sent. */
    public function prune(): int
    {
        $disk = Storage::disk(ProductAsset::DISK);
        $removed = 0;

        AssetShare::query()->finished()->whereNotNull('zip_path')->each(function (AssetShare $share) use ($disk, &$removed) {
            if ($disk->exists($share->zip_path)) {
                $disk->delete($share->zip_path);
                $removed++;
            }
            $share->forceFill(['zip_path' => null])->save();
        });

        // Zips left without a live link (a failed create, a deleted row).
        $live = AssetShare::query()->whereNotNull('zip_path')->pluck('zip_path')->flip();
        foreach ($disk->files(self::ZIP_DIR) as $path) {
            if (! $live->has($path) && $disk->lastModified($path) < now()->subHour()->getTimestamp()) {
                $disk->delete($path);
                $removed++;
            }
        }

        return $removed;
    }

    private function newToken(): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789';
        do {
            $token = '';
            for ($i = 0; $i < 16; $i++) {
                $token .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (AssetShare::query()->where('token', $token)->exists());

        return $token;
    }

    private function pack($assets, string $target): void
    {
        if (! is_dir(dirname($target))) {
            mkdir(dirname($target), 0775, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($target, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Не удалось создать архив.');
        }

        $disk = Storage::disk(ProductAsset::DISK);
        $used = [];
        foreach ($assets as $asset) {
            // Two files with one name would overwrite each other inside the zip.
            $name = $asset->original_name;
            for ($n = 2; isset($used[mb_strtolower($name)]); $n++) {
                $name = pathinfo($asset->original_name, PATHINFO_FILENAME)." ({$n}).".pathinfo($asset->original_name, PATHINFO_EXTENSION);
            }
            $used[mb_strtolower($name)] = true;
            // PDFs barely compress: store them as they are, so packing stays quick.
            $zip->addFile($disk->path($asset->path), $name);
            $zip->setCompressionName($name, ZipArchive::CM_STORE);
        }

        if (! $zip->close()) {
            @unlink($target);
            throw new RuntimeException('Не удалось записать архив.');
        }
    }
}
