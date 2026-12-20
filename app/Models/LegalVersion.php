<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Values of a legal document version, kept the first time customers accept it. */
class LegalVersion extends Model
{
    protected $fillable = ['document', 'version', 'values'];

    protected function casts(): array
    {
        return ['values' => 'array'];
    }
}
