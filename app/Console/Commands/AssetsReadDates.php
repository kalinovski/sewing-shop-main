<?php

namespace App\Console\Commands;

use App\Models\ProductAsset;
use App\Services\Assets\FileDates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Fills file_created_at / file_modified_at of uploaded files from their own metadata. Safe to run again. */
class AssetsReadDates extends Command
{
    protected $signature = 'assets:read-dates {--all : also files that already have dates}';

    protected $description = 'Read creation dates from the metadata of uploaded PDF and CorelDRAW files';

    public function handle(FileDates $dates): int
    {
        $disk = Storage::disk(ProductAsset::DISK);
        $query = ProductAsset::query()->whereIn('kind', ['pdf', 'source']);
        if (! $this->option('all')) {
            $query->whereNull('file_created_at');
        }

        $found = 0;
        $total = 0;
        $query->orderBy('id')->each(function (ProductAsset $asset) use ($disk, $dates, &$found, &$total) {
            $total++;
            $read = $dates->read($disk->path($asset->path), pathinfo($asset->original_name, PATHINFO_EXTENSION));
            if ($read['created'] || $read['modified']) {
                $found++;
                $asset->timestamps = false;
                $asset->forceFill([
                    'file_created_at' => $read['created'] ?? $asset->file_created_at,
                    'file_modified_at' => $read['modified'] ?? $asset->file_modified_at,
                ])->save();
            }
        });

        $this->info("Dates found in {$found} of {$total} files.");

        return self::SUCCESS;
    }
}
