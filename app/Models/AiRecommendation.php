<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiRecommendation extends Model
{
    protected $fillable = [
        'user_id',
        'book_ids',
        'summary',
        'provider',
        'confidence',
        'status',
        'generated_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'book_ids' => 'array',
            'confidence' => 'decimal:2',
            'generated_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFresh(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }
}
