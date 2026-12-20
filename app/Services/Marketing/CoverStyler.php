<?php

namespace App\Services\Marketing;

use App\Models\Media;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\MediaVariantGenerator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * «Промо-фото»: redraws a product photo with Gemini's image model in the shop's uniform style.
 * The style and the format come from one editable prompt (Настройки); square unless the prompt names a format.
 */
class CoverStyler
{
    /** Formats the image model accepts. */
    public const ASPECT_RATIOS = ['1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '21:9'];

    public const DEFAULT_ASPECT_RATIO = '1:1';

    public const DEFAULT_PROMPT = <<<'TXT'
Edit this photo of a handmade sewn product into a clean, minimal product promo photo.

Keep the sewn product exactly as it is: the same shape, proportions, fabrics, colors, prints, stitching, zippers, snaps and other hardware. Do not redesign, simplify or add details to it.
Keep the composition of the original photo exactly: every product and prop stays in the same place, with the same orientation, angle, size and distance to the others. Do not move, rotate, flip, mirror, rearrange, spread apart, enlarge, shrink or re-pose anything, and keep the same camera angle and perspective.
Remove every graphic added on top of the photo, completely and everywhere in the frame: text, titles, captions, small print, badges, stickers, round signs and emblems (for example a crossed-out "AI" sign), icons, logos, watermarks, arrows, frames, collage panels, drawings and other overlays. Remove semi-transparent, faded and partly hidden text too; not a single letter or fragment of an overlay may remain. Before answering, check the whole image again for any leftover text or graphic and remove it. Keep everything that physically exists in the scene, such as a sewn-in brand label or tag on the product, fabric prints and printing on props.
Do not invent or reconstruct objects. A blurred, faded or half-hidden object under an overlay may be removed together with the overlay, but never replace it with a new one.
Background, in this order of preference:
1. If the original photo already has a plain white or light neutral grey background (not beige, cream, peach, wood or any other color) with natural light and shadows (for example soft window light falling across the product), keep that background and all its light and shadows exactly as they are, including the shadows falling on the product and the product's own shadow. Do not relight the scene. Only remove the overlays and continue the same background, light and shadows where the overlays covered the photo.
2. Otherwise (the background is colored, including beige, cream, peach or wood, or it is busy, cluttered or dark), replace it with an empty, seamless, very light neutral white-grey surface (cool off-white, about #ECEDEF; never beige, cream, warm or yellowish), lit by soft daylight, with {shadows} falling across it. These shadows are large, broad and massive, with very soft blurred edges and low contrast; never thin stripes, narrow lines, small rectangles or window-frame bars. The light and shadows must fall naturally on the product too, as in a real photo, not look like a cut-out pasted on a background.
Never move the products into the space freed by removed overlays, and do not add any new objects.
Small props that show how the product is used may stay if they are already in the photo, but keep the scene calm and uncluttered.
Photorealistic studio product photography, soft natural light, realistic soft shadow under the product. The whole product must be visible, with nothing cut off at the edges.
TXT;

    public function __construct(
        private GeminiClient $ai,
        private MediaVariantGenerator $variants,
    ) {}

    /** The shop's own prompt when it has one, otherwise the common prompt. */
    public static function prompt(?int $shopId = null): string
    {
        if ($shopId) {
            $own = trim((string) (((array) SiteSetting::get('cover_style_prompts_by_shop'))[$shopId] ?? ''));
            if ($own !== '') {
                return $own;
            }
        }

        $saved = trim((string) SiteSetting::get('cover_style_prompt'));

        return $saved !== '' ? $saved : self::DEFAULT_PROMPT;
    }

    /**
     * Background shadow styles. The prompt's {shadows} placeholder gets a random one each time,
     * so the photos don't all share the same window-frame shadow.
     */
    public const SHADOW_STYLES = [
        'one wide, soft diagonal band of sunlight from the upper left, covering about a third of the frame',
        'one wide, soft diagonal band of sunlight from the upper right, covering about a third of the frame',
        'two broad, soft diagonal bands of light and shadow from a large window, each band at least a quarter of the frame wide',
        'a large, very blurred shadow of a sheer curtain with wide, gentle folds',
        'a large soft shadow falling from one corner, fading smoothly into light',
        'a smooth gradient of light, brighter in one corner and fading to soft grey, with no shapes',
    ];

    /** The editable prompt plus the fixed technical tail. Centering is done afterwards in code (recenter). */
    public static function fullPrompt(string $prompt, string $ratio): string
    {
        $prompt = str_replace('{shadows}', self::SHADOW_STYLES[array_rand(self::SHADOW_STYLES)], $prompt);

        return $prompt."\n\nOutput exactly one image with aspect ratio {$ratio}. Fit this format only by extending or trimming the empty background at the edges; never move, stretch, crop or rotate the products.";
    }

    /**
     * The format named in the prompt: "9:16", "9 на 16", "9x16", or words like reels/stories/портрет.
     * Square when nothing is said.
     */
    public static function aspectRatioFrom(string $prompt): string
    {
        if (preg_match_all('/\b(\d{1,2})\s*(?::|x|х|×|\/|на|by|to)\s*(\d{1,2})\b/iu', $prompt, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $ratio = (int) $m[1].':'.(int) $m[2];
                if (in_array($ratio, self::ASPECT_RATIOS, true)) {
                    return $ratio;
                }
            }
        }

        $text = mb_strtolower($prompt);
        if (preg_match('/\b(reels?|stories|story|tiktok|shorts)\b|рилс|сторис|вертикал/u', $text)) {
            return '9:16';
        }
        if (preg_match('/\b(landscape|horizontal|widescreen)\b|горизонтал|альбомн/u', $text)) {
            return '16:9';
        }

        return self::DEFAULT_ASPECT_RATIO;
    }

    /** Generates a promo photo from one gallery image; it becomes the product's main photo, first in the gallery. */
    public function generateInto(Product $product, Media $source): Media
    {
        $prompt = self::prompt($product->shop_id);
        $ratio = self::aspectRatioFrom($prompt);

        $model = (string) config('services.gemini.cover_model');
        $imageConfig = ['aspectRatio' => $ratio];
        $size = (string) config('services.gemini.cover_image_size');
        if ($size !== '' && str_starts_with($model, 'gemini-3')) {
            $imageConfig['imageSize'] = $size;
        }

        $input = $this->sourceImage($source);
        $sourceBytes = base64_decode($input['data']);

        // Sometimes the model hands back the photo practically untouched (text and all): try again, firmer.
        for ($attempt = 1; ; $attempt++) {
            $text = self::fullPrompt($prompt, $ratio);
            if ($attempt > 1) {
                $text .= "\n\nIMPORTANT: the previous attempt returned the photo almost unchanged. You must actually edit it: remove all text and graphics and replace the background as described.";
            }

            $result = $this->ai->generateMultimodal(
                $text,
                [$input],
                jsonResponse: false,
                requestImageOutput: true,
                imageConfig: $imageConfig,
                modelOverride: $model ?: null,
            );

            $out = $result['images'][0] ?? null;
            if (! $out) {
                throw new RuntimeException('Gemini не вернул картинку.'.($result['text'] !== '' ? ' Ответ: '.Str::limit($result['text'], 300) : ''));
            }

            $bytes = base64_decode($out['data'], true);
            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('Gemini вернул повреждённую картинку.');
            }

            if (! self::looksUnchanged($sourceBytes, $bytes)) {
                break;
            }
            if ($attempt >= 2) {
                throw new RuntimeException('Gemini дважды вернул фото почти без изменений. Попробуйте ещё раз или другое фото.');
            }
        }

        // The model often ignores "center it": shift the picture so the margins are even.
        $bytes = self::recenter($bytes);

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: $out['mime_type'];
        $extension = ['image/jpeg' => 'jpg', 'image/webp' => 'webp'][$mime] ?? 'png';

        $path = 'products/'.$product->id.'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($path, $bytes);

        // A promo photo always becomes the main photo and goes first in the gallery.
        // sort_order is unsigned: shift everything down one place and take position 0.
        $product->media()->increment('sort_order');
        $product->media()->where('role', 'main')->update(['role' => 'gallery']);
        $first = 0;

        $media = $product->media()->create([
            'type' => 'image',
            'role' => 'main',
            'disk' => 'public',
            'path' => $path,
            'alt' => $source->alt ?: $product->name,
            'sort_order' => $first,
            'original_name' => 'promo-'.$source->id.'.'.$extension,
            'mime_type' => $mime,
            'size' => strlen($bytes),
        ]);

        $this->variants->generate($media);

        return $media->refresh();
    }

    /** True when the result is practically the source picture (compared as small greyscale thumbnails). */
    public static function looksUnchanged(string $source, string $result): bool
    {
        if (! class_exists(\Imagick::class)) {
            return false;
        }

        try {
            $thumb = function (string $bytes): array {
                $i = new \Imagick;
                $i->readImageBlob($bytes);
                $i->setImageColorspace(\Imagick::COLORSPACE_GRAY);
                $i->scaleImage(48, 48); // aspect ratio ignored on purpose: the output may be re-framed

                return $i->exportImagePixels(0, 0, 48, 48, 'I', \Imagick::PIXEL_CHAR);
            };
            $a = $thumb($source);
            $b = $thumb($result);
            // Share of clearly changed spots: an untouched photo ~0.2%, removing just the text ~5%, a new background 20%+.
            $changed = 0;
            foreach ($a as $k => $v) {
                if (abs($v - $b[$k]) > 40) {
                    $changed++;
                }
            }

            return $changed / count($a) < 0.015;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Finds the objects on the light background (saturated or dark pixels; the grey-white
     * window shadows don't count) and moves the picture so the empty margins left/right and
     * top/bottom are equal. The strip that opens up is filled with a mirror of the background
     * next to it. Small offsets (under 4% of the size) are left alone.
     */
    public static function recenter(string $bytes): string
    {
        if (! class_exists(\Imagick::class)) {
            return $bytes;
        }

        try {
            $img = new \Imagick;
            $img->readImageBlob($bytes);
            $format = $img->getImageFormat();
            $w = $img->getImageWidth();
            $h = $img->getImageHeight();

            // Analyse a small copy: fast enough for a 2K image.
            $scale = 200 / max($w, $h);
            $small = clone $img;
            $small->scaleImage(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
            $sw = $small->getImageWidth();
            $sh = $small->getImageHeight();
            $pixels = $small->exportImagePixels(0, 0, $sw, $sh, 'RGB', \Imagick::PIXEL_CHAR);

            $cols = array_fill(0, $sw, 0);
            $rows = array_fill(0, $sh, 0);
            for ($y = 0; $y < $sh; $y++) {
                for ($x = 0; $x < $sw; $x++) {
                    $i = ($y * $sw + $x) * 3;
                    $r = $pixels[$i] / 255;
                    $g = $pixels[$i + 1] / 255;
                    $b = $pixels[$i + 2] / 255;
                    $max = max($r, $g, $b);
                    $min = min($r, $g, $b);
                    $sat = $max > 0 ? ($max - $min) / $max : 0;
                    $lum = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
                    if ($sat > 0.28 || $lum < 0.45) {
                        $cols[$x]++;
                        $rows[$y]++;
                    }
                }
            }

            // Ignore stray specks: a column/row counts when ~1.5% of it is object.
            $bounds = function (array $counts, int $len, int $other): ?array {
                $min = max(1, (int) round($other * 0.015));
                $first = null;
                $last = null;
                foreach ($counts as $k => $n) {
                    if ($n >= $min) {
                        $first ??= $k;
                        $last = $k;
                    }
                }

                return $first === null ? null : [$first, $len - 1 - $last];
            };

            $horizontal = $bounds($cols, $sw, $sh);
            $vertical = $bounds($rows, $sh, $sw);
            if (! $horizontal || ! $vertical) {
                return $bytes;
            }
            // Objects running off an edge (a vase cut by the frame…): the scene is framed on purpose,
            // and the strip we would have to invent would show. Leave it as it is.
            $edge = 2;
            if (min($horizontal) < $edge || min($vertical) < $edge) {
                return $bytes;
            }

            $dx = (int) round((($horizontal[1] - $horizontal[0]) / 2) / $scale);
            $dy = (int) round((($vertical[1] - $vertical[0]) / 2) / $scale);

            // The opened strip is made from the pixels at that edge. If something is there (a vase or
            // pearls the object detection missed), it would show as a smear: don't shift along that axis.
            $busy = self::edgeBusyness($small);
            if (($dx > 0 && $busy['left'] > 2.5) || ($dx < 0 && $busy['right'] > 2.5)) {
                $dx = 0;
            }
            if (($dy > 0 && $busy['top'] > 2.5) || ($dy < 0 && $busy['bottom'] > 2.5)) {
                $dy = 0;
            }
            if (abs($dx) < $w * 0.04) {
                $dx = 0;
            }
            if (abs($dy) < $h * 0.04) {
                $dy = 0;
            }
            if ($dx === 0 && $dy === 0) {
                return $bytes;
            }

            // Margins (in full-size pixels) on the sides that open up: only that empty background may fill them.
            $out = self::shift($img, $dx, $dy, [
                'left' => (int) floor($horizontal[0] / $scale),
                'right' => (int) floor($horizontal[1] / $scale),
                'top' => (int) floor($vertical[0] / $scale),
                'bottom' => (int) floor($vertical[1] / $scale),
            ]);
            $out->setImageFormat($format);
            if (strtoupper($format) === 'JPEG') {
                $out->setImageCompressionQuality(92);
            }

            return $out->getImageBlob();
        } catch (\Throwable) {
            return $bytes;
        }
    }

    /**
     * Average edge strength in the outer 5% band of each side: plain background with soft shadows
     * scores about 1-2, objects reaching the border 3+.
     *
     * @return array{left: float, right: float, top: float, bottom: float}
     */
    private static function edgeBusyness(\Imagick $small): array
    {
        $i = clone $small;
        $i->scaleImage(200, 200);
        $i->setImageColorspace(\Imagick::COLORSPACE_GRAY);
        $i->edgeImage(1);
        $p = $i->exportImagePixels(0, 0, 200, 200, 'I', \Imagick::PIXEL_CHAR);

        $band = 10;
        $sum = ['left' => 0, 'right' => 0, 'top' => 0, 'bottom' => 0];
        for ($y = 0; $y < 200; $y++) {
            for ($x = 0; $x < 200; $x++) {
                $v = $p[$y * 200 + $x];
                if ($x < $band) {
                    $sum['left'] += $v;
                }
                if ($x >= 200 - $band) {
                    $sum['right'] += $v;
                }
                if ($y < $band) {
                    $sum['top'] += $v;
                }
                if ($y >= 200 - $band) {
                    $sum['bottom'] += $v;
                }
            }
        }

        return array_map(fn ($v) => $v / ($band * 200), $sum);
    }

    /**
     * Moves the image by (dx, dy). The strip that opens up is filled with the empty background
     * from the outermost pixels of that side, stretched to fit: a smooth continuation, never part of the product or its shadow.
     *
     * @param  array{left: int, right: int, top: int, bottom: int}  $margins
     */
    private static function shift(\Imagick $img, int $dx, int $dy, array $margins): \Imagick
    {
        $fill = function (\Imagick $src, int $x, int $y, int $cw, int $ch, int $tw, int $th, bool $horizontal): \Imagick {
            $strip = clone $src;
            $strip->cropImage($cw, $ch, $x, $y);
            $strip->setImagePage(0, 0, 0, 0);
            $horizontal ? $strip->flopImage() : $strip->flipImage();
            if ($cw !== $tw || $ch !== $th) {
                $strip->resizeImage($tw, $th, \Imagick::FILTER_LANCZOS, 1);
                // Stretched edge pixels leave streaks; soften them into a plain gradient.
                $strip->blurImage(0, max(4, min($tw, $th) / 6));
            }

            return $strip;
        };

        if ($dx !== 0) {
            $w = $img->getImageWidth();
            $h = $img->getImageHeight();
            $n = abs($dx);
            $canvas = clone $img;
            $canvas->compositeImage($img, \Imagick::COMPOSITE_COPY, $dx, 0);
            // Moving right opens the left edge, and the background there is the left margin.
            $margin = $dx > 0 ? $margins['left'] : $margins['right'];
            $take = max(1, min($n, 12, (int) floor($margin * 0.9)));
            $strip = $fill($img, $dx > 0 ? 0 : $w - $take, 0, $take, $h, $n, $h, true);
            $canvas->compositeImage($strip, \Imagick::COMPOSITE_COPY, $dx > 0 ? 0 : $w - $n, 0);
            $img = $canvas;
        }

        if ($dy !== 0) {
            $w = $img->getImageWidth();
            $h = $img->getImageHeight();
            $n = abs($dy);
            $canvas = clone $img;
            $canvas->compositeImage($img, \Imagick::COMPOSITE_COPY, 0, $dy);
            $margin = $dy > 0 ? $margins['top'] : $margins['bottom'];
            $take = max(1, min($n, 12, (int) floor($margin * 0.9)));
            $strip = $fill($img, 0, $dy > 0 ? 0 : $h - $take, $w, $take, $w, $n, false);
            $canvas->compositeImage($strip, \Imagick::COMPOSITE_COPY, 0, $dy > 0 ? 0 : $h - $n);
            $img = $canvas;
        }

        return $img;
    }

    /** @return array{mime_type: string, data: string} */
    private function sourceImage(Media $source): array
    {
        if ($source->type !== 'image' || ! $source->path) {
            throw new RuntimeException('Промо-фото можно сделать только из картинки.');
        }

        $disk = Storage::disk($source->disk ?: 'public');
        if (! $disk->exists($source->path)) {
            throw new RuntimeException('Файл картинки не найден на диске.');
        }

        $bytes = $disk->get($source->path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg';

        // Very large or unusual originals: a 2048px JPEG is plenty for the model.
        if ((strlen($bytes) > 4 * 1024 * 1024 || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true))
            && class_exists(\Imagick::class)) {
            $img = new \Imagick;
            $img->readImageBlob($bytes);
            $img->thumbnailImage(2048, 2048, true);
            $img->setImageFormat('jpeg');
            $img->setImageCompressionQuality(90);
            $bytes = $img->getImageBlob();
            $mime = 'image/jpeg';
        }

        return ['mime_type' => $mime, 'data' => base64_encode($bytes)];
    }
}
