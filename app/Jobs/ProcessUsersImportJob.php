<?php

namespace App\Jobs;

use App\Imports\UsersImport;
use App\Models\ImportLog;
use App\Services\AuditLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ProcessUsersImportJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public function __construct(
        public int $importLogId,
        public string $storedPath,
    ) {}

    public function handle(AuditLogger $auditLogger): void
    {
        set_time_limit(0);

        $log = ImportLog::findOrFail($this->importLogId);
        $log->update(['status' => 'processing']);

        try {
            $import = new UsersImport;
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

            $auditLogger->record('users_import_completed', null, [], [
                'import_log_id' => $log->id,
                'success_rows' => $import->successCount,
            ], 'import_export');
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
