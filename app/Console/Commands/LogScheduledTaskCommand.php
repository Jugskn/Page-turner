<?php

namespace App\Console\Commands;

use App\Models\ScheduledTaskLog;
use Illuminate\Console\Command;

class LogScheduledTaskCommand extends Command
{
    protected $signature = 'pageturner:log-scheduled-task {command} {status} {duration_ms=0} {output?}';

    protected $description = 'Record a scheduled task execution result';

    public function handle(): int
    {
        ScheduledTaskLog::create([
            'command' => $this->argument('command'),
            'status' => $this->argument('status'),
            'duration_ms' => (int) $this->argument('duration_ms'),
            'output' => $this->argument('output'),
        ]);

        return self::SUCCESS;
    }
}
