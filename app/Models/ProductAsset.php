<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A working file of a pattern: a CorelDRAW source, the PDF sold on Etsy or any other file.
 * Private: lives on the "product_assets" disk and is served by the manager only.
 * Not to be confused with ProductFile, whose non-video files buyers can download.
 */
class ProductAsset extends Model
{
    public const DISK = 'product_assets';

    public const KINDS = ['source', 'pdf', 'other'];

    protected $fillable = [
        'product_id',
        'kind',
        'original_name',
        'path',
        'size_bytes',
        'mime',
        'file_created_at',
        'file_modified_at',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'file_created_at' => 'datetime',
            'file_modified_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
