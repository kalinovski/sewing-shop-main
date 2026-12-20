<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class NewsletterSubscriber extends Model
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const UNSUBSCRIBED = 'unsubscribed';

    protected $fillable = ['email', 'user_id', 'status', 'token', 'source', 'ip_address', 'locale'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'confirmation_sent_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $subscriber) {
            $subscriber->token ??= Str::random(48);
            $subscriber->email = Str::lower(trim($subscriber->email));
        });
    }

    public static function findByEmail(string $email): ?self
    {
        return static::query()->where('email', Str::lower(trim($email)))->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::ACTIVE);
    }

    public function isActive(): bool
    {
        return $this->status === self::ACTIVE;
    }

    public function activate(): void
    {
        $this->forceFill([
            'status' => self::ACTIVE,
            'confirmed_at' => $this->confirmed_at ?? now(),
            'unsubscribed_at' => null,
        ])->save();
    }

    public function unsubscribe(): void
    {
        $this->forceFill(['status' => self::UNSUBSCRIBED, 'unsubscribed_at' => now()])->save();
    }

    public function unsubscribeUrl(): string
    {
        return route('newsletter.unsubscribe', $this->token);
    }
}
