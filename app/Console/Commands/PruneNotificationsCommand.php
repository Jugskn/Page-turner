<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'pageturner:prune-notifications';

    protected $description = 'Delete read notifications older than 90 days';

    public function handle(): int
    {
        $count = DB::table('notifications')
            ->whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays(90))
            ->delete();

        $this->info("Pruned {$count} notification(s).");

        return self::SUCCESS;
    }
}
