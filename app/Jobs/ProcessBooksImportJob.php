<?php

namespace App\Jobs;

use App\Imports\BooksImport;
use App\Models\ImportLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessBooksImportJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $importLogId,
        public string $storedPath,
    ) {}

    public function handle(): void
    {
        $log = ImportLog::findOrFail($this->importLogId);
        $log->update(['status' => 'processing']);

        try {
            $import = new BooksImport;
            Excel::import($import, Storage::path($this->storedPath));

            $failures = collect($import->failures())->map(fn ($f) => [
                'row' => $f->row(),
                'errors' => $f->errors(),
            ])->values()->all();

            $log->update([
                'status' => 'completed',
                'success_rows' => $import->successCount,
                'failed_rows' => count($failures),
                'failures' => $failures,
                'message' => 'Import completed.',
                'completed_at' => now(),
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        } finally {
            Storage::delete($this->storedPath);
        }
    }
}
