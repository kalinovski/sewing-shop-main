<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Read position of one shop mailbox for the Etsy sales import. */
class EtsyMailImport extends Model
{
    protected $fillable = [
        'account', 'uid_validity', 'last_uid', 'mailbox_total', 'remaining', 'processed_total', 'recent_errors', 'last_run_at',
    ];

    protected function casts(): array
    {
        return [
            'recent_errors' => 'array',
            'last_run_at' => 'datetime',
        ];
    }
}
