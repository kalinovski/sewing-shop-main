<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    protected $fillable = ['translatable_type', 'translatable_id', 'locale', 'field', 'value', 'source_hash', 'is_machine'];

    protected $casts = ['is_machine' => 'boolean'];

    public static function hash(?string $source): string
    {
        return sha1((string) $source);
    }
}
