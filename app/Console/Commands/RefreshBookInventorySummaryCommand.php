<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RefreshBookInventorySummaryCommand extends Command
{
    protected $signature = 'pageturner:refresh-book-inventory-summary';

    protected $description = 'Refresh cached per-category inventory summary aggregates';

    public function handle(): int
    {
        $now = now();

        $aggregates = DB::table('books')
            ->select([
                'category_id',
                DB::raw('COUNT(*) as book_count'),
                DB::raw('SUM(CASE WHEN is_active = 1 AND status = \'available\' THEN 1 ELSE 0 END) as active_available_count'),
                DB::raw('SUM(CASE WHEN is_bestseller = 1 THEN 1 ELSE 0 END) as bestseller_count'),
                DB::raw('COALESCE(SUM(stock), 0) as total_stock'),
                DB::raw('COALESCE(AVG(price), 0) as avg_price'),
            ])
            ->groupBy('category_id')
            ->get();

        foreach ($aggregates as $row) {
            DB::table('book_inventory_summaries')->updateOrInsert(
                ['category_id' => $row->category_id],
                [
                    'book_count' => $row->book_count,
                    'active_available_count' => $row->active_available_count,
                    'bestseller_count' => $row->bestseller_count,
                    'total_stock' => $row->total_stock,
                    'avg_price' => $row->avg_price,
                    'refreshed_at' => $now,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        $this->info('Refreshed '.$aggregates->count().' category inventory summaries.');

        return self::SUCCESS;
    }
}
