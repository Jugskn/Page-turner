<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RotateLogsCommand extends Command
{
    protected $signature = 'pageturner:rotate-logs';

    protected $description = 'Remove Laravel log files older than 14 days';

    public function handle(): int
    {
        $logPath = storage_path('logs');
        $count = 0;

        foreach (File::glob($logPath.'/*.log') as $file) {
            if (filemtime($file) < now()->subDays(14)->timestamp) {
                File::delete($file);
                $count++;
            }
        }

        $this->info("Rotated {$count} log file(s).");

        return self::SUCCESS;
    }
}
