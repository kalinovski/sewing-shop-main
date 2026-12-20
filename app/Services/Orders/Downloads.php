<?php

namespace App\Services\Orders;

use App\Models\DownloadEvent;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hands out the PDFs of a paid order line and records every transfer.
 *
 * A download counts as started only when file bytes actually leave the server after the
 * customer's click: opening the email or the order, HEAD requests, link previews of mail robots
 * (they never get bytes here: HEAD is answered without content), 403/404 and empty answers do not.
 * Range requests and retries of one download share a key (same line, file, IP and browser within
 * 30 minutes), so the number of downloads is the number of keys.
 */
class Downloads
{
    private const CHUNK = 262144;

    /** Lines whose files may be handed out: paid, consents given, not being withdrawn or refunded. */
    public function allowed(OrderItem $item): bool
    {
        $order = $item->order;

        return $order->isPaid() && $order->hasDeliveryConsent() && $item->isActive();
    }

    public function serve(Request $request, Order $order, OrderItem $item, ProductAsset $asset): Response
    {
        abort_unless($item->order_id === $order->id && $asset->product_id === $item->product_id && $asset->kind === 'pdf', 404);

        $disk = Storage::disk(ProductAsset::DISK);
        abort_unless($disk->exists($asset->path), 404);
        $size = (int) $disk->size($asset->path);
        $name = $asset->original_name ?: basename($asset->path);
        $headers = [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.addcslashes($name, '"\\').'"; filename*=UTF-8\'\''.rawurlencode($name),
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
        ];

        // Checked again under a lock, so a download cannot start while a withdrawal is being processed.
        $event = DB::transaction(function () use ($request, $order, $item, $asset, $size) {
            $locked = OrderItem::query()->lockForUpdate()->findOrFail($item->id);
            $locked->setRelation('order', $order);
            abort_unless($this->allowed($locked), 403);

            if ($request->isMethod('HEAD')) {
                return null;
            }

            // Same line, file, IP and browser within 30 minutes: the same download (retry or next range).
            $key = DownloadEvent::query()
                ->where('order_item_id', $item->id)->where('product_asset_id', $asset->id)
                ->where('ip', $request->ip())->where('user_agent', mb_substr((string) $request->userAgent(), 0, 255))
                ->where('started_at', '>', now()->subMinutes(30))
                ->latest('id')->value('download_key')
                ?? sha1(implode('|', [$item->id, $asset->id, $request->ip(), (string) $request->userAgent(), microtime(true)]));

            return DownloadEvent::query()->create([
                'order_id' => $order->id,
                'order_item_id' => $item->id,
                'product_asset_id' => $asset->id,
                'user_id' => $request->user()?->id,
                'download_key' => $key,
                'started_at' => now(),
                'bytes_sent' => 0,
                'file_size' => $size,
                'range' => $request->header('Range') ? mb_substr((string) $request->header('Range'), 0, 100) : null,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
        });

        [$start, $end] = $this->range($request->header('Range'), $size);
        if ($start === null) {
            $event?->delete();

            return response('', 416, ['Content-Range' => 'bytes */'.$size]);
        }
        $length = $end - $start + 1;
        $status = $request->header('Range') ? 206 : 200;
        $headers['Content-Length'] = (string) $length;
        if ($status === 206) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        if (! $event) {
            return response('', $status, $headers);
        }

        return new StreamedResponse(function () use ($disk, $asset, $start, $length, $event, $size, $end) {
            $stream = $disk->readStream($asset->path);
            if ($start > 0) {
                fseek($stream, $start);
            }
            $sent = 0;
            $lastSaved = 0;
            while ($sent < $length && ! feof($stream)) {
                $chunk = fread($stream, min(self::CHUNK, $length - $sent));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                echo $chunk;
                flush();
                $sent += strlen($chunk);
                if (connection_aborted()) {
                    break;
                }
                // Recorded as soon as content leaves, then about every 2 MB.
                if ($lastSaved === 0 || $sent - $lastSaved >= 2097152) {
                    $event->forceFill(['bytes_sent' => $sent])->saveQuietly();
                    $lastSaved = $sent;
                }
            }
            fclose($stream);
            $event->forceFill([
                'bytes_sent' => $sent,
                'completed_at' => ($sent === $length && $end === $size - 1) ? now() : null,
            ])->saveQuietly();
        }, $status, $headers);
    }

    /** @return array{0: ?int, 1: ?int} first and last byte; [null, null] when the range cannot be served */
    private function range(?string $header, int $size): array
    {
        if (! $header || ! preg_match('/^bytes=(\d*)-(\d*)$/', trim($header), $m) || $size === 0) {
            return [0, max(0, $size - 1)];
        }
        if ($m[1] === '' && $m[2] === '') {
            return [null, null];
        }
        if ($m[1] === '') {
            $start = max(0, $size - (int) $m[2]);
            $end = $size - 1;
        } else {
            $start = (int) $m[1];
            $end = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
        }

        return $start > $end || $start >= $size ? [null, null] : [$start, $end];
    }
}
