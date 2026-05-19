<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use OwenIt\Auditing\Models\Audit;

class ArchiveAuditsCommand extends Command
{
    protected $signature = 'pageturner:archive-audits';

    protected $description = 'Delete audit records older than 365 days';

    public function handle(): int
    {
        $count = Audit::where('created_at', '<', now()->subDays(365))->delete();

        $this->info("Archived (deleted) {$count} audit record(s).");

        return self::SUCCESS;
    }
}
