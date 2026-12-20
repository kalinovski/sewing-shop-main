<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FaqSection extends Model
{
    use HasTranslations;

    protected $fillable = ['code', 'title', 'is_published', 'sort_order'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (FaqSection $section) {
            $section->code = $section->code ?: static::uniqueCode($section->title);
        });
    }

    public static function uniqueCode(string $title): string
    {
        $base = Str::limit(Str::slug($title), 50, '') ?: 'section';
        $code = $base;
        for ($i = 2; static::query()->where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }

        return $code;
    }

    public function items(): HasMany
    {
        return $this->hasMany(FaqItem::class, 'section_id');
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
        return 'faq_section';
    }

    public function translatableSources(): array
    {
        return ['title' => ($this->attributes['title'] ?? null)];
    }
}
