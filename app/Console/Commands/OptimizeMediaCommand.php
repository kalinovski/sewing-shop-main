<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Services\MediaVariantGenerator;
use Illuminate\Console\Command;

class OptimizeMediaCommand extends Command
{
    protected $signature = 'media:optimize {--force : Regenerate variants even if they already exist}';

    protected $description = 'Generate smooth card/display image variants for storefront media';

    public function handle(MediaVariantGenerator $generator): int
    {
        $force = (bool) $this->option('force');
        $query = Media::query()->where('type', 'image')->orderBy('id');
        $total = $query->count();
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $done = 0;

        $query->chunkById(50, function ($items) use ($generator, $force, $bar, &$done) {
            foreach ($items as $media) {
                $generator->generate($media, $force);
                $done++;
                $bar->advance();
            }
        });

        $bar->finish();
        $this->newLine();
        $this->info("Optimized {$done} images.");

        return self::SUCCESS;
    }
}
