<?php

namespace App\Console\Commands;

use App\Repositories\BookRepository;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BenchmarkBookQueries extends Command
{
    protected $signature = 'pageturner:benchmark-books
                            {--iterations=5 : Number of timed iterations per query}
                            {--warmup=1 : Warmup passes before measurement}
                            {--fail-ms=0 : Exit with code 1 if any average exceeds this threshold (0=disabled)}';

    protected $description = 'Benchmark catalog, ISBN, category, and search queries';

    public function handle(BookRepository $books): int
    {
        $iterations = max(1, (int) $this->option('iterations'));
        $warmup = max(0, (int) $this->option('warmup'));
        $failMs = (int) $this->option('fail-ms');

        $sampleIsbn = DB::table('books')->whereNotNull('isbn')->value('isbn');
        $sampleCategoryId = DB::table('books')->value('category_id');

        if (! $sampleIsbn || ! $sampleCategoryId) {
            $this->warn('No books found — run seeders before benchmarking.');

            return self::SUCCESS;
        }

        $suites = [
            'catalog_listing' => fn () => $books->catalogCursor(null, 8),
            'isbn_lookup' => fn () => $books->findByIsbn($sampleIsbn),
            'category_filter' => fn () => $books->byCategory((int) $sampleCategoryId, 12),
            'full_text_search' => fn () => $books->search('journey', 12),
        ];

        for ($w = 0; $w < $warmup; $w++) {
            foreach ($suites as $runner) {
                $runner();
            }
        }

        $failed = false;

        foreach ($suites as $name => $runner) {
            $samples = [];

            for ($i = 0; $i < $iterations; $i++) {
                $start = hrtime(true);
                $runner();
                $samples[] = (hrtime(true) - $start) / 1_000_000;
            }

            $avg = array_sum($samples) / count($samples);
            $min = min($samples);
            $max = max($samples);

            $this->line(sprintf(
                '%s: avg=%.2fms min=%.2fms max=%.2fms',
                $name,
                $avg,
                $min,
                $max
            ));

            $thresholds = [
                'catalog_listing' => 100,
                'isbn_lookup' => 50,
                'category_filter' => 150,
                'full_text_search' => 200,
            ];

            if ($failMs > 0 && $avg > $failMs) {
                $failed = true;
            } elseif ($avg > ($thresholds[$name] ?? 500)) {
                $this->warn("  ↳ exceeds soft target of {$thresholds[$name]}ms");
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
