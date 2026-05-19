<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduledTaskLog extends Model
{
    protected $fillable = [
        'command',
        'status',
        'output',
        'duration_ms',
    ];
}
