<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\AssetShare;
use App\Models\ProductAsset;
use App\Services\Assets\AssetShares;
use Illuminate\Http\JsonResponse;
use App\Services\Assets\FileDates;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Private working files of a pattern: CorelDRAW sources ("source", .cdr only), the PDFs sold on Etsy ("pdf")
 * and anything else ("other").
 *
 * Files are uploaded in chunks, so 50–70 MB sources pass PHP's and the web server's request limits;
 * they are kept on the private "product_assets" disk and can be downloaded only here, behind the
 * manager's auth + admin middleware.
 */
class ProductAssetController extends Controller
{
    /** Upper limits for one file. */
    private const MAX_BYTES = [
        'source' => 1024 * 1024 * 1024, // 1 GB
        'pdf' => 300 * 1024 * 1024,     // 300 MB
        'other' => 1024 * 1024 * 1024,  // 1 GB
    ];

    /** Largest chunk the client may send (it sends 2 MB). */
    private const MAX_CHUNK_BYTES = 8 * 1024 * 1024;

    private const UPLOAD_DIR = '_uploads';

    public function index(int $product): JsonResponse
    {
        $product = $this->product($product);
        $assets = $product->assets()->get();

        return response()->json([
            'data' => [
                'source' => $assets->where('kind', 'source')->values()->map(fn (ProductAsset $asset) => $this->present($product, $asset)),
                'pdf' => $assets->where('kind', 'pdf')->values()->map(fn (ProductAsset $asset) => $this->present($product, $asset)),
                'other' => $assets->where('kind', 'other')->values()->map(fn (ProductAsset $asset) => $this->present($product, $asset)),
            ],
            // Bundles take products of their own shop only (as saved, not as chosen in the form).
            'shop_id' => $product->shop_id,
            // For a bundle: its products with their own PDFs and sources (read-only there, managed in each product).
            'bundle_items' => $product->bundleItems()->with(['assets', 'media'])->get()->map(fn (Product $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'short_name' => $item->displayName(true),
                'price' => (float) $item->price,
                'is_free' => (bool) $item->is_free,
                'thumb' => ($image = $item->mainImageMedia()) ? ($image->card_url ?? $image->thumb_url) : null,
                'pdf' => $item->assets->where('kind', 'pdf')->values()->map(fn (ProductAsset $asset) => $this->present($item, $asset)),
                'source' => $item->assets->where('kind', 'source')->values()->map(fn (ProductAsset $asset) => $this->present($item, $asset)),
            ])->values(),
            // Terms of the temporary download links, shown in the share popup.
            'share' => [
                'days' => (int) config('shop.file_links.days'),
                'downloads' => (int) config('shop.file_links.downloads'),
            ],
        ]);
    }

    /**
     * One chunk of a file. Chunks must arrive in order; the last one turns the upload into an asset.
     */
    public function chunk(Request $request, int $product): JsonResponse
    {
        $product = $this->product($product);
        $data = $request->validate([
            'kind' => ['required', 'in:'.implode(',', ProductAsset::KINDS)],
            'upload_id' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'size' => ['required', 'integer', 'min:1'],
            'chunk_size' => ['required', 'integer', 'min:1024', 'max:'.self::MAX_CHUNK_BYTES],
            'index' => ['required', 'integer', 'min:0'],
            'total' => ['required', 'integer', 'min:1', 'max:100000'],
            'chunk' => ['required', 'file'],
            // The file's date on the uploader's disk (ms), used when the file has no dates inside.
            'last_modified' => ['nullable', 'integer', 'min:0'],
        ]);

        $kind = $data['kind'];
        $name = $this->cleanName($data['name']);
        $size = (int) $data['size'];
        $index = (int) $data['index'];
        $total = (int) $data['total'];
        $chunkSize = (int) $data['chunk_size'];

        if ($size > self::MAX_BYTES[$kind]) {
            throw ValidationException::withMessages(['chunk' => 'Файл слишком большой: максимум '.$this->humanSize(self::MAX_BYTES[$kind]).'.']);
        }
        if ($total !== (int) ceil($size / $chunkSize) || $index >= $total) {
            throw ValidationException::withMessages(['chunk' => 'Неверная нумерация частей файла.']);
        }
        if ($kind === 'source' && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'cdr') {
            throw ValidationException::withMessages(['chunk' => 'В «Исходники» можно загружать только файлы CorelDRAW (.cdr). Остальное — в «Другие файлы».']);
        }
        if ($kind === 'pdf' && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'pdf') {
            throw ValidationException::withMessages(['chunk' => 'В блок PDF можно загружать только файлы .pdf.']);
        }

        $disk = Storage::disk(ProductAsset::DISK);
        $partPath = self::UPLOAD_DIR.'/'.$data['upload_id'].'.part';

        if ($index === 0) {
            $this->removeStaleUploads();
            $disk->makeDirectory(self::UPLOAD_DIR);
            $disk->put($partPath, '');
        }

        $bytes = $request->file('chunk')->getSize();
        $expected = $index === $total - 1 ? $size - $index * $chunkSize : $chunkSize;
        if ($bytes !== $expected) {
            throw ValidationException::withMessages(['chunk' => 'Часть файла пришла не целиком, попробуйте ещё раз.']);
        }

        $have = $disk->exists($partPath) ? $disk->size($partPath) : -1;
        if ($have === $index * $chunkSize) {
            $this->append($disk->path($partPath), $request->file('chunk')->getRealPath());
        } elseif ($have !== $index * $chunkSize + $expected) {
            // Neither "before this piece" nor "this piece already written" (a retry after a lost reply).
            throw ValidationException::withMessages(['chunk' => 'Загрузка прервалась, начните заново.']);
        }

        if ($index < $total - 1) {
            return response()->json(['done' => false]);
        }

        return response()->json([
            'done' => true,
            'data' => $this->present($product, $this->finish($request, $product, $kind, $name, $size, $partPath)),
        ], 201);
    }

    public function download(int $product, ProductAsset $asset): StreamedResponse
    {
        $product = $this->product($product);
        abort_unless($asset->product_id === $product->id, 404);

        $disk = Storage::disk(ProductAsset::DISK);
        abort_unless($disk->exists($asset->path), 404, 'Файл не найден в хранилище.');

        return $disk->download($asset->path, $asset->original_name, [
            'Content-Type' => $asset->mime ?: 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * A temporary link for a buyer: one PDF as it is, several as a zip.
     * Valid for config('shop.file_links.days') days and ...downloads downloads.
     */
    public function share(Request $request, int $product, AssetShares $shares): JsonResponse
    {
        $product = $this->product($product);
        $data = $request->validate([
            'asset_ids' => ['required', 'array', 'min:1', 'max:50'],
            'asset_ids.*' => ['integer', 'distinct'],
        ], [
            'asset_ids.required' => 'Выберите хотя бы один PDF.',
        ]);

        try {
            $share = $shares->create($product, array_map('intval', $data['asset_ids']), $request->user()?->id);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'url' => $share->url(),
            'file_name' => $share->file_name,
            'files' => count($share->asset_ids),
            'expires_at' => $share->expires_at->toIso8601String(),
            'max_downloads' => $share->max_downloads,
        ], 201);
    }

    /** Every download link made for this product, newest first, with how it was used. */
    public function shares(int $product): JsonResponse
    {
        $product = $this->product($product);
        $shares = AssetShare::query()->where('product_id', $product->id)->latest('id')->get();
        $names = ProductAsset::query()->whereKey($shares->pluck('asset_ids')->flatten()->unique()->all())->pluck('original_name', 'id');
        $authors = \App\Models\User::query()->whereKey($shares->pluck('created_by')->filter()->unique()->all())->pluck('name', 'id');

        return response()->json([
            'data' => $shares->map(fn (AssetShare $share) => [
                'id' => $share->id,
                'url' => $share->url(),
                'file_name' => $share->file_name,
                // Files as they were sent; a deleted file shows as such.
                'files' => collect($share->asset_ids)->map(fn ($id) => $names[$id] ?? 'файл удалён')->values(),
                'downloads' => $share->downloads,
                'max_downloads' => $share->max_downloads,
                'status' => $share->isExpired() ? 'expired' : ($share->isUsedUp() ? 'used' : 'active'),
                'created_at' => $share->created_at?->toIso8601String(),
                'expires_at' => $share->expires_at->toIso8601String(),
                'last_downloaded_at' => $share->last_downloaded_at?->toIso8601String(),
                'created_by' => $authors[$share->created_by] ?? null,
            ])->values(),
        ]);
    }

    /** A PDF opened in place (the browser's own viewer in the product form), not downloaded. */
    public function view(int $product, ProductAsset $asset): StreamedResponse
    {
        $product = $this->product($product);
        abort_unless($asset->product_id === $product->id && $asset->kind === 'pdf', 404);

        $disk = Storage::disk(ProductAsset::DISK);
        abort_unless($disk->exists($asset->path), 404, 'Файл не найден в хранилище.');

        return $disk->response($asset->path, $asset->original_name, [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ], 'inline');
    }

    public function destroy(int $product, ProductAsset $asset): JsonResponse
    {
        $product = $this->product($product);
        abort_unless($asset->product_id === $product->id, 404);

        $disk = Storage::disk(ProductAsset::DISK);
        if ($disk->exists($asset->path)) {
            $disk->delete($asset->path);
        }
        $asset->delete();

        return response()->json(['ok' => true]);
    }

    /** Products bind by their URL code on the storefront; the manager addresses them by id. */
    private function product(int $id): Product
    {
        return Product::query()->findOrFail($id);
    }

    private function finish(Request $request, Product $product, string $kind, string $name, int $size, string $partPath): ProductAsset
    {
        $disk = Storage::disk(ProductAsset::DISK);

        if ($disk->size($partPath) !== $size) {
            $disk->delete($partPath);
            throw ValidationException::withMessages(['chunk' => 'Размер собранного файла не совпал, загрузите его ещё раз.']);
        }

        if ($kind === 'pdf') {
            $head = (string) file_get_contents($disk->path($partPath), false, null, 0, 1024);
            if (! str_contains($head, '%PDF-')) {
                $disk->delete($partPath);
                throw ValidationException::withMessages(['chunk' => 'Это не PDF: файл не начинается как PDF-документ.']);
            }
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $extension = preg_match('/^[a-z0-9]{1,10}$/', $extension) ? $extension : 'bin';
        $path = $product->id.'/'.$kind.'/'.Str::uuid().'.'.$extension;

        $disk->makeDirectory(dirname($path));
        $disk->move($partPath, $path);

        $dates = app(FileDates::class)->read($disk->path($path), $extension);
        $diskDate = $request->integer('last_modified') > 0
            ? CarbonImmutable::createFromTimestampMs($request->integer('last_modified'))
            : null;
        if ($diskDate && ($diskDate->year < 1990 || $diskDate->isFuture())) {
            $diskDate = null;
        }

        return ProductAsset::create([
            'product_id' => $product->id,
            'kind' => $kind,
            'original_name' => $name,
            'path' => $path,
            'size_bytes' => $size,
            'file_created_at' => $dates['created'],
            'file_modified_at' => $dates['modified'] ?? $diskDate,
            'mime' => $kind === 'pdf' ? 'application/pdf' : (mime_content_type($disk->path($path)) ?: 'application/octet-stream'),
            'uploaded_by' => $request->user()?->id,
        ]);
    }

    private function append(string $target, string $source): void
    {
        $out = fopen($target, 'ab');
        $in = fopen($source, 'rb');
        abort_unless($out && $in, 500, 'Не удалось записать файл.');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
    }

    /** Leftovers of uploads that were interrupted more than a day ago. */
    private function removeStaleUploads(): void
    {
        $disk = Storage::disk(ProductAsset::DISK);
        if (! $disk->exists(self::UPLOAD_DIR)) {
            return;
        }

        foreach ($disk->files(self::UPLOAD_DIR) as $file) {
            if ($disk->lastModified($file) < now()->subDay()->getTimestamp()) {
                $disk->delete($file);
            }
        }
    }

    private function cleanName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim(preg_replace('/[\x00-\x1F\x7F"]+/u', '', $name) ?? '');

        return $name !== '' ? Str::limit($name, 200, '') : 'file';
    }

    private function present(Product $product, ProductAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'kind' => $asset->kind,
            'name' => $asset->original_name,
            'size' => $asset->size_bytes,
            'size_label' => $this->humanSize($asset->size_bytes),
            'uploaded_at' => $asset->created_at?->toIso8601String(),
            'file_created_at' => $asset->file_created_at?->toIso8601String(),
            'file_modified_at' => $asset->file_modified_at?->toIso8601String(),
            'download_url' => url("/manager/api/products/{$product->id}/assets/{$asset->id}/download"),
            'view_url' => $asset->kind === 'pdf' ? url("/manager/api/products/{$product->id}/assets/{$asset->id}/view") : null,
        ];
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return number_format($bytes / 1024 / 1024, 1, ',', ' ').' МБ';
        }

        return max(1, (int) round($bytes / 1024)).' КБ';
    }
}
