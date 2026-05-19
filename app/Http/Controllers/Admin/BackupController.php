<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BackupRun;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\BackupRunner;
use App\Services\BackupStatusService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;

class BackupController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected BackupStatusService $backups,
        protected BackupRunner $backupRunner,
        protected AuditLogger $auditLogger,
    ) {}

    public function run()
    {
        $this->authorize('manageDataTransfer', User::class);

        $run = BackupRun::create([
            'user_id' => Auth::id(),
            'status' => 'running',
        ]);

        try {
            $message = $this->backupRunner->run();
            $label = $message ?: $this->backups->latestBackupLabel();

            $run->update([
                'status' => 'completed',
                'backup_path' => $this->backups->backupFiles()->last(),
                'message' => $label,
            ]);

            $this->auditLogger->record('backup_completed', null, [], [
                'trigger' => 'manual',
                'status' => $label,
            ]);

            return back()->with('status', $label);
        } catch (\Throwable $e) {
            $run->update([
                'status' => 'failed',
                'message' => $e->getMessage(),
            ]);

            $this->auditLogger->record('backup_failed', null, [], [
                'trigger' => 'manual',
                'error' => $e->getMessage(),
            ]);

            return back()->withErrors([
                'backup' => $e->getMessage(),
            ]);
        }
    }
}
