<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Marketing\EtsyProductParser;
use App\Services\MediaVariantGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * "Etsy товар": reads an Etsy listing (by URL, or from the page source pasted by hand because
 * Etsy blocks robots) and creates an unpublished product with its photos and videos.
 * Ported from smm-admin (MediaContentController::parseEtsy / parseEtsyHtml / importEtsy).
 */
class ProductEtsyController extends Controller
{
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';

    public function parse(Request $request, EtsyProductParser $parser): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'html' => ['nullable', 'string'],
        ], ['url.required' => 'Укажите ссылку на товар Etsy.']);

        try {
            $url = $parser->normalizeListingUrl($data['url']);
            $result = filled($data['html'] ?? null)
                ? $parser->parseHtml($data['html'], $url)
                : $parser->parse($url);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $listingId = $parser->extractListingId($result['url']);
        $existing = Product::query()->withoutGlobalScopes()->where('etsy_listing_id', $listingId)->first(['id', 'name']);

        return response()->json(['data' => $result + [
            'listing_id' => $listingId,
            'existing' => $existing ? ['id' => $existing->id, 'name' => $existing->name] : null,
        ]]);
    }

    public function import(Request $request, EtsyProductParser $parser, MediaVariantGenerator $variants): JsonResponse
    {
        $data = $request->validate([
            'shop_id' => ['required', 'integer', Rule::exists('shops', 'id')->where('kind', 'store')],
            'url' => ['required', 'string', 'max:2048'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:50000'],
            'images' => ['required', 'array', 'min:1', 'max:20'],
            'images.*' => ['url', 'max:2048'],
            'videos' => ['nullable', 'array', 'max:10'],
            'videos.*' => ['url', 'max:2048'],
        ], [
            'shop_id.required' => 'Выберите магазин.',
            'title.required' => 'Укажите название.',
            'images.required' => 'Нужна хотя бы одна картинка.',
        ]);

        $url = $parser->normalizeListingUrl($data['url']);
        $listingId = $parser->extractListingId($url);

        if (Product::query()->withoutGlobalScopes()->where('etsy_listing_id', $listingId)->exists()) {
            return response()->json(['message' => 'Этот товар Etsy уже есть в каталоге.'], 422);
        }

        $description = trim((string) ($data['description'] ?? ''));

        $product = DB::transaction(function () use ($data, $url, $listingId, $description) {
            $product = new Product;
            $product->forceFill([
                'shop_id' => (int) $data['shop_id'],
                'kind' => Product::KIND_PATTERN,
                'code' => $this->uniqueCode($data['title']),
                'name' => $data['title'],
                'short_description' => Str::limit(preg_replace('/\s+/u', ' ', $description), 300, '…'),
                'description' => $description !== '' ? Product::formatDescription($description) : null,
                'price' => 0,
                'currency' => 'USD',
                'is_published' => false,
                'link' => $url,
                'etsy_listing_id' => $listingId,
            ])->save();

            $product->externalLinks()->create(['type' => 'etsy', 'label' => 'Buy on Etsy', 'url' => $url, 'sort_order' => 1]);

            return $product;
        });

        $errors = [];
        $sort = 0;
        foreach ($data['images'] as $imageUrl) {
            try {
                $media = $this->storeRemote($product, $imageUrl, 'image', $sort === 0 ? 'main' : 'gallery', $sort);
                $variants->generate($media);
                $sort++;
            } catch (Throwable $e) {
                $errors[] = basename(parse_url($imageUrl, PHP_URL_PATH) ?: $imageUrl).': '.$e->getMessage();
            }
        }
        foreach ($data['videos'] ?? [] as $videoUrl) {
            try {
                $this->storeRemote($product, $videoUrl, 'video', 'gallery', $sort++);
            } catch (Throwable $e) {
                $errors[] = basename(parse_url($videoUrl, PHP_URL_PATH) ?: $videoUrl).': '.$e->getMessage();
            }
        }

        if ($sort === 0) {
            $product->externalLinks()->delete();
            $product->forceDelete();

            return response()->json(['message' => 'Не удалось скачать файлы с Etsy.', 'errors' => $errors], 422);
        }

        return response()->json([
            'data' => ['id' => $product->id, 'name' => $product->name],
            'errors' => $errors,
            'message' => 'Товар добавлен черновиком. Укажите цену и опубликуйте.',
        ], 201);
    }

    /**
     * Fills an existing product from its Etsy listing: links it to the listing, fills empty texts
     * and adds the photos and videos it does not have yet. Filled-in texts are never overwritten.
     */
    public function fill(Request $request, int $product, EtsyProductParser $parser, MediaVariantGenerator $variants): JsonResponse
    {
        $product = Product::query()->withoutGlobalScopes()->findOrFail($product);
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:50000'],
            'images' => ['nullable', 'array', 'max:20'],
            'images.*' => ['url', 'max:2048'],
            'videos' => ['nullable', 'array', 'max:10'],
            'videos.*' => ['url', 'max:2048'],
        ], ['url.required' => 'Укажите ссылку на товар Etsy.']);

        $url = $parser->normalizeListingUrl($data['url']);
        $listingId = $parser->extractListingId($url);
        $other = Product::query()->withoutGlobalScopes()->where('etsy_listing_id', $listingId)->where('id', '!=', $product->id)->first(['id', 'name']);
        if ($other) {
            return response()->json(['message' => "Этот листинг Etsy уже привязан к товару №{$other->id} «{$other->name}»."], 422);
        }

        $filled = [];
        $description = trim((string) ($data['description'] ?? ''));
        $updates = ['etsy_listing_id' => $listingId];
        if (blank($product->link)) {
            $updates['link'] = $url;
        }
        if (blank(strip_tags((string) $product->description)) && $description !== '') {
            $updates['description'] = Product::formatDescription($description);
            $filled[] = 'описание';
        }
        if (blank(strip_tags((string) $product->short_description)) && $description !== '') {
            $updates['short_description'] = Str::limit(preg_replace('/\s+/u', ' ', $description), 300, '…');
            $filled[] = 'краткое описание';
        }
        if (blank($product->name) && filled($data['title'] ?? null)) {
            $updates['name'] = $data['title'];
            $filled[] = 'название';
        }
        $product->forceFill($updates)->save();
        if (! $product->externalLinks()->where('type', 'etsy')->exists()) {
            $product->externalLinks()->create(['type' => 'etsy', 'label' => 'Buy on Etsy', 'url' => $url, 'sort_order' => 1]);
        }

        // Photos and videos the product does not have yet (Etsy file names are kept in original_name).
        $have = $product->media()->pluck('original_name')->filter()->flip();
        $hasMain = $product->media()->where('role', 'main')->exists();
        $sort = (int) $product->media()->max('sort_order') + 1;
        $added = 0;
        $errors = [];
        foreach ([['image', $data['images'] ?? []], ['video', $data['videos'] ?? []]] as [$type, $urls]) {
            foreach ($urls as $remote) {
                if (isset($have[$this->remoteName($remote, $type)])) {
                    continue;
                }
                try {
                    $role = $type === 'image' && ! $hasMain ? 'main' : 'gallery';
                    $media = $this->storeRemote($product, $remote, $type, $role, $role === 'main' ? 0 : $sort++);
                    if ($type === 'image') {
                        $variants->generate($media);
                    }
                    $hasMain = $hasMain || $role === 'main';
                    $added++;
                } catch (Throwable $e) {
                    $errors[] = basename(parse_url($remote, PHP_URL_PATH) ?: $remote).': '.$e->getMessage();
                }
            }
        }
        if ($added) {
            $filled[] = "файлов: {$added}";
        }

        return response()->json([
            'message' => 'Карточка связана с листингом Etsy '.$listingId.($filled ? '. Добавлено: '.implode(', ', $filled).'.' : '. Новых данных нет — всё уже заполнено.'),
            'errors' => $errors,
        ]);
    }

    private function storeRemote(Product $product, string $url, string $type, string $role, int $sort)
    {
        $response = Http::withHeaders(['User-Agent' => self::USER_AGENT, 'Accept' => '*/*'])
            ->connectTimeout(30)->timeout(180)->retry(2, 1000, throw: false)->get($url);

        if (! $response->successful() || $response->body() === '') {
            throw new \RuntimeException('HTTP '.$response->status());
        }

        $bytes = $response->body();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: '';
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'video/mp4' => 'mp4',
            default => null,
        };

        if ($extension === null || ($type === 'video') !== ($extension === 'mp4')) {
            throw new \RuntimeException('неподдерживаемый тип '.$mime);
        }

        $path = 'products/'.$product->id.'/'.Str::random(40).'.'.$extension;
        Storage::disk('public')->put($path, $bytes);

        return $product->media()->create([
            'type' => $type,
            'role' => $role,
            'disk' => 'public',
            'path' => $path,
            'alt' => $product->name,
            'sort_order' => $sort,
            'original_name' => $this->remoteName($url, $type) ?: 'etsy.'.$extension,
            'mime_type' => $mime,
            'size' => strlen($bytes),
        ]);
    }

    /** Name kept in media.original_name: the Etsy file name, or for videos (all called vid_v1.mp4) the path. */
    private function remoteName(string $url, string $type): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return $type === 'video' ? mb_substr(ltrim($path, '/'), -191) : basename($path);
    }

    private function uniqueCode(string $title): string
    {
        $base = Str::limit(Str::slug($title), 100, '') ?: 'etsy-product';
        $code = $base;
        for ($i = 2; Product::query()->withoutGlobalScopes()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }

        return $code;
    }
}
