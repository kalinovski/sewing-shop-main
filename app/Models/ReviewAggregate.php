<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReviewAggregate extends Model
{
    protected $fillable = [
        'source',
        'average_rating',
        'total_count',
    ];

    protected function casts(): array
    {
        return [
            'average_rating' => 'decimal:2',
        ];
    }
}
