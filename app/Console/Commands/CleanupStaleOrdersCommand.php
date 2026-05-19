<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class CleanupStaleOrdersCommand extends Command
{
    protected $signature = 'pageturner:cleanup-stale-orders';

    protected $description = 'Cancel pending orders older than 30 days';

    public function handle(): int
    {
        $count = Order::where('status', 'pending')
            ->where('created_at', '<', now()->subDays(30))
            ->update(['status' => 'cancelled']);

        $this->info("Cancelled {$count} stale pending order(s).");

        return self::SUCCESS;
    }
}
