<?php

namespace App\Services;

use App\Support\BackupEnvironment;
use App\Support\BackupTempDirectory;
use App\Support\PhpCliBinary;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Runs Spatie backup:run. Web requests delegate to a CLI subprocess (detached on Windows)
 * so mysqldump is not limited by Apache mod_php Winsock restrictions.
 */
class BackupRunner
{
    public function __construct(
        protected BackupStatusService $status,
    ) {}

    public function run(): string
    {
        BackupEnvironment::bootstrap();

        if (PHP_SAPI !== 'cli') {
            return $this->runViaCliSubprocess();
        }

        return $this->runSpatieBackup();
    }

    protected function runViaCliSubprocess(): string
    {
        $timeout = (int) config('database.connections.mysql.dump.timeout', 300) + 120;
        $php = PhpCliBinary::path();
        $artisan = base_path('artisan');
        $env = BackupTempDirectory::subprocessEnvironment();

        if (PHP_OS_FAMILY === 'Windows') {
            // New console process — avoids inheriting broken TCP Winsock from httpd.exe.
            $command = sprintf(
                'cmd.exe /c start "" /wait %s %s backup:run --no-interaction',
                Process::escapeArgument($php),
                Process::escapeArgument($artisan),
            );

            $process = Process::fromShellCommandline($command, base_path(), null, null, $timeout);
        } else {
            $process = new Process(
                [$php, $artisan, 'backup:run', '--no-interaction'],
                base_path(),
                null,
                null,
                $timeout,
            );
        }

        $process->run(null, $env);

        $output = trim($process->getOutput()."\n".$process->getErrorOutput());

        if (! $process->isSuccessful()) {
            throw new RuntimeException(
                $output ?: 'Backup failed in CLI subprocess. Run `php artisan backup:run` in a terminal for details.'
            );
        }

        return $output ?: $this->status->latestBackupLabel();
    }

    protected function runSpatieBackup(): string
    {
        $exitCode = Artisan::call('backup:run');
        $output = trim(Artisan::output());

        if ($exitCode !== 0) {
            throw new RuntimeException(
                $output ?: 'backup:run failed. Verify MySQL is running, MYSQL_DUMP_PATH is set on Windows, and storage/app/backup-temp is writable.'
            );
        }

        return $output ?: $this->status->latestBackupLabel();
    }
}
