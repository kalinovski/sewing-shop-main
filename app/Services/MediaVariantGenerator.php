<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickException;
use Throwable;

class MediaVariantGenerator
{
    /** @return array<string, string> variant => relative path */
    public function generate(Media $media, bool $force = false): array
    {
        if ($media->type !== 'image' || $media->disk !== 'public') {
            return [];
        }

        if (str_starts_with($media->path, 'http://') || str_starts_with($media->path, 'https://')) {
            return [];
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($media->path)) {
            return [];
        }

        $existing = $media->metadata['variants'] ?? [];
        $variants = is_array($existing) ? $existing : [];
        $sizes = config('media.variants', []);
        $quality = (int) config('media.jpeg_quality', 88);
        $sourceAbsolute = $disk->path($media->path);
        $directory = trim(dirname($media->path), '.\\/');
        $baseName = pathinfo($media->path, PATHINFO_FILENAME);

        foreach ($sizes as $name => $maxEdge) {
            $relative = ($directory !== '' ? $directory.'/' : '').'variants/'.$name.'_'.$baseName.'.jpg';

            if (! $force && isset($variants[$name]) && $disk->exists($variants[$name])) {
                continue;
            }

            try {
                $this->writeVariant($sourceAbsolute, $disk->path($relative), (int) $maxEdge, $quality);
                $variants[$name] = $relative;
            } catch (Throwable) {
                // Keep original URL as fallback when Imagick cannot process a file.
            }
        }

        $metadata = $media->metadata ?? [];
        $metadata['variants'] = $variants;
        $media->metadata = $metadata;
        $media->save();

        return $variants;
    }

    private function writeVariant(string $sourceAbsolute, string $targetAbsolute, int $maxEdge, int $quality): void
    {
        $directory = dirname($targetAbsolute);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $image = new Imagick($sourceAbsolute);

        try {
            if (method_exists($image, 'autoOrient')) {
                $image->autoOrient();
            } elseif (method_exists($image, 'autoOrientImage')) {
                $image->autoOrientImage();
            }

            $image->setImageColorspace(Imagick::COLORSPACE_SRGB);
            $image->stripImage();

            $width = $image->getImageWidth();
            $height = $image->getImageHeight();

            if ($width > $maxEdge || $height > $maxEdge) {
                $image->resizeImage($maxEdge, $maxEdge, Imagick::FILTER_LANCZOS, 1, true);
                // Slight sharpening helps text stay crisp after downscale.
                $image->unsharpMaskImage(0, 0.6, 1.0, 0.02);
            }

            $image->setImageFormat('jpeg');
            $image->setImageCompression(Imagick::COMPRESSION_JPEG);
            $image->setImageCompressionQuality($quality);
            $image->setInterlaceScheme(Imagick::INTERLACE_JPEG);
            $image->writeImage($targetAbsolute);
        } finally {
            $image->clear();
            $image->destroy();
        }
    }
}
