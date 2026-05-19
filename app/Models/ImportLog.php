<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'file_name',
        'status',
        'total_rows',
        'success_rows',
        'failed_rows',
        'failures',
        'message',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'failures' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
