<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaqItem extends Model
{
    use HasTranslations;

    protected $fillable = ['section_id', 'code', 'question', 'answer', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return [
            'section_id' => 'integer',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(FaqSection::class, 'section_id');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public static function translationType(): string
    {
        return 'faq_item';
    }

    public function translatableSources(): array
    {
        return [
            'question' => ($this->attributes['question'] ?? null),
            'answer' => ($this->attributes['answer'] ?? null),
        ];
    }
}
