<?php

namespace Database\Seeders;

use Database\Factories\BookFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class MassBookSeeder extends Seeder
{
    public function run(): void
    {
        $total = (int) config('pageturner.seeding.mass_book_count', 1_000_000);
        $chunkSize = (int) config('pageturner.seeding.chunk_size', 5000);
        $checkpointPath = config('pageturner.seeding.checkpoint_path');
        $startSequence = 1;

        if (File::exists($checkpointPath)) {
            $startSequence = max(1, (int) trim(File::get($checkpointPath)) + 1);
            $this->command?->info("Resuming mass seed from sequence {$startSequence}.");
        }

        BookFactory::resetSequence($startSequence);
        $inserted = $startSequence - 1;
        $now = now();

        $this->command?->info("Seeding up to {$total} books in chunks of {$chunkSize}.");

        while ($inserted < $total) {
            if (function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }

            $remaining = $total - $inserted;
            $batchCount = min($chunkSize, $remaining);
            $rows = [];

            for ($i = 0; $i < $batchCount; $i++) {
                $sequence = $inserted + $i + 1;
                $rows[] = BookFactory::new()->makeRow($sequence);
            }

            DB::table('books')->insert($rows);

            $inserted += $batchCount;
            File::put($checkpointPath, (string) $inserted);

            if ($inserted % 50000 === 0 || $inserted === $total) {
                $memoryMb = round(memory_get_usage(true) / 1024 / 1024, 2);
                $this->command?->info("[{$now}] Inserted {$inserted}/{$total} books (memory: {$memoryMb} MB).");
            }

            unset($rows);
            gc_collect_cycles();
        }

        File::delete($checkpointPath);
        $this->command?->info("Mass book seeding complete: {$inserted} records.");
    }
}
