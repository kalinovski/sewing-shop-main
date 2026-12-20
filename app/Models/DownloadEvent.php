<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One transfer of a purchased PDF (range requests and retries of one download share download_key). */
class DownloadEvent extends Model
{
    protected $fillable = [
        'order_id', 'order_item_id', 'product_asset_id', 'user_id', 'download_key', 'started_at',
        'bytes_sent', 'file_size', 'completed_at', 'range', 'ip', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime', 'bytes_sent' => 'integer', 'file_size' => 'integer'];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(ProductAsset::class, 'product_asset_id');
    }
}
