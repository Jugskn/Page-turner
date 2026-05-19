<?php

namespace App\Console\Commands;

use App\Exports\OrdersExport;
use App\Models\ExportLog;
use App\Models\User;
use App\Notifications\BackupStatusNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class DailySalesReportCommand extends Command
{
    protected $signature = 'pageturner:daily-sales-report';

    protected $description = 'Generate daily sales report for admins';

    public function handle(): int
    {
        $date = now()->subDay()->toDateString();
        $path = 'reports/daily-sales-'.$date.'.xlsx';

        Excel::store(new OrdersExport(null, null, $date, $date), $path, 'local');

        ExportLog::create([
            'type' => 'daily_sales',
            'format' => 'xlsx',
            'status' => 'completed',
            'file_path' => $path,
            'filters' => ['date' => $date],
            'completed_at' => now(),
            'message' => 'Scheduled daily sales report.',
        ]);

        User::where('role', 'admin')->each(function (User $admin) use ($date, $path) {
            $admin->notify(new BackupStatusNotification(true, "Daily sales report for {$date} is ready at storage/app/{$path}."));
        });

        $this->info("Daily sales report generated for {$date}.");

        return self::SUCCESS;
    }
}
