<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\BackupDestination\BackupDestination;

class BackupStatusService
{
    public function backupName(): string
    {
        return config('backup.backup.name');
    }

    public function disk(): string
    {
        return config('backup.backup.destination.disks.0', 'local');
    }

    /**
     * @return Collection<int, string>
     */
    public function backupFiles(): Collection
    {
        $destination = BackupDestination::create($this->disk(), $this->backupName());

        if (! $destination->isReachable()) {
            return collect();
        }

        return collect($destination->backups())
            ->map(fn ($backup) => $backup->path())
            ->values();
    }

    public function latestBackupLabel(): string
    {
        $destination = BackupDestination::create($this->disk(), $this->backupName());

        if (! $destination->isReachable()) {
            return 'Backup disk is not reachable.';
        }

        $newest = $destination->newestBackup();

        if ($newest === null) {
            return 'No backups found yet.';
        }

        $sizeMb = round($newest->sizeInBytes() / 1024 / 1024, 2);
        $date = $newest->date()->format('M d, Y H:i');

        return "Last backup: {$newest->path()} ({$sizeMb} MB, {$date})";
    }

    public function isHealthy(): ?bool
    {
        $destination = BackupDestination::create($this->disk(), $this->backupName());

        if (! $destination->isReachable()) {
            return null;
        }

        return $destination->backups()->isNotEmpty();
    }
}
