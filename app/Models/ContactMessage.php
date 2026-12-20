<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message sent through the contact form block. */
class ContactMessage extends Model
{
    protected $fillable = ['name', 'email', 'topic', 'message', 'page_code', 'locale', 'ip', 'read_at'];

    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
