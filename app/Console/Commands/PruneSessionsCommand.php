<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneSessionsCommand extends Command
{
    protected $signature = 'pageturner:session-cleanup';

    protected $description = 'Remove expired database session records';

    public function handle(): int
    {
        if (! Schema::hasTable('sessions')) {
            $this->warn('Sessions table not found; skipping.');

            return self::SUCCESS;
        }

        $lifetime = (int) config('session.lifetime', 120);
        $cutoff = now()->subMinutes($lifetime)->getTimestamp();

        $count = DB::table('sessions')
            ->where('last_activity', '<', $cutoff)
            ->delete();

        $this->info("Removed {$count} expired session(s).");

        return self::SUCCESS;
    }
}
