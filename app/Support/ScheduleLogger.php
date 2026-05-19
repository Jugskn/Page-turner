<?php

namespace App\Support;

use App\Models\ScheduledTaskLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ScheduleLogger
{
    public static function success(string $command, ?string $output = null): void
    {
        Log::info("Scheduled task completed: {$command}");

        if (! Schema::hasTable('scheduled_task_logs')) {
            return;
        }

        ScheduledTaskLog::query()->create([
            'command' => $command,
            'status' => 'success',
            'output' => $output,
        ]);
    }

    public static function failure(string $command, ?string $output = null): void
    {
        Log::error("Scheduled task failed: {$command}");

        if (! Schema::hasTable('scheduled_task_logs')) {
            return;
        }

        ScheduledTaskLog::query()->create([
            'command' => $command,
            'status' => 'failed',
            'output' => $output,
        ]);
    }
}
