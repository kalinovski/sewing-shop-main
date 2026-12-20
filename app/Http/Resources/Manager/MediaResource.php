<?php

namespace App\Http\Resources\Manager;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Media */
class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'role' => $this->role,
            'disk' => $this->disk,
            'path' => $this->path,
            'url' => $this->url,
            'alt' => $this->alt,
            'title' => $this->title,
            'sort_order' => $this->sort_order,
        ];
    }
}
