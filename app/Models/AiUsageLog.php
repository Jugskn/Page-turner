<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiUsageLog extends Model
{
    protected $fillable = [
        'user_id',
        'feature',
        'provider',
        'prompt_hash',
        'output_hash',
        'input_tokens',
        'output_tokens',
        'estimated_cost_usd',
        'response_time_ms',
        'used_fallback',
        'success',
        'error_message',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost_usd' => 'decimal:6',
            'used_fallback' => 'boolean',
            'success' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
