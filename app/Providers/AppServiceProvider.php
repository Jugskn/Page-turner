<?php

namespace App\Providers;

use App\Listeners\RecordSecurityAudit;
use App\Models\Book;
use App\Models\User;
use App\Notifications\BackupStatusNotification;
use App\Observers\BookObserver;
use App\Support\BackupEnvironment;
use App\Support\DatabaseEnvironment;
use App\Support\MysqlDumpConnection;
use Spatie\Backup\Events\DumpingDatabase;
use Spatie\DbDumper\Databases\MySql;
use Illuminate\Auth\Events\Failed;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\BackupWasSuccessful;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Book::observe(BookObserver::class);
        $this->configureBackupEnvironment();
        $this->configureRateLimiting();
        $this->configureBackupNotifications();
        $this->configureSecurityAuditing();
    }

    protected function configureBackupEnvironment(): void
    {
        BackupEnvironment::bootstrap();

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if (! is_string($event->command) || ! str_starts_with($event->command, 'backup:')) {
                return;
            }

            BackupEnvironment::prepareConnectionForDump();
        });

        Event::listen(DumpingDatabase::class, function (DumpingDatabase $event): void {
            if (! $event->dbDumper instanceof MySql) {
                return;
            }

            $connection = config('database.connections.'.config('database.default'), []);
            $socket = MysqlDumpConnection::windowsSocketPath()
                ?? MysqlDumpConnection::socketPath($connection);

            if ($socket !== null) {
                $event->dbDumper
                    ->setSocket($socket)
                    ->setHost(MysqlDumpConnection::dumpHost($connection));

                return;
            }

            $event->dbDumper->setHost(MysqlDumpConnection::dumpHost($connection));
        });
    }

    protected function configureSecurityAuditing(): void
    {
        Event::listen(Login::class, [RecordSecurityAudit::class, 'handleLogin']);
        Event::listen(Logout::class, [RecordSecurityAudit::class, 'handleLogout']);
        Event::listen(Failed::class, [RecordSecurityAudit::class, 'handleFailed']);
        Event::listen(PasswordReset::class, [RecordSecurityAudit::class, 'handlePasswordReset']);
    }

    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api-public', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->ip())
                ->response(fn () => response()->json([
                    'message' => 'Too many requests.',
                    'retryAfter' => RateLimiter::availableIn('api-public:'.$request->ip()),
                ], 429, [
                    'Retry-After' => RateLimiter::availableIn('api-public:'.$request->ip()),
                    'X-RateLimit-Limit' => '30',
                    'X-RateLimit-Remaining' => '0',
                ]));
        });

        RateLimiter::for('api-standard', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(60)->by($key);
        });

        RateLimiter::for('api-premium', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(300)->by($key);
        });

        RateLimiter::for('api-admin', function (Request $request) {
            return Limit::perMinute(1000)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('ai-features', function (Request $request) {
            return Limit::perHour(10)->by($request->user()?->id ?: $request->ip());
        });
    }

    protected function configureBackupNotifications(): void
    {
        Event::listen(BackupWasSuccessful::class, function () {
            $message = now()->isSunday()
                ? 'Weekly backup summary: backup completed successfully.'
                : 'Backup completed successfully.';

            User::where('role', 'admin')->each(function (User $admin) use ($message) {
                $admin->notify(new BackupStatusNotification(true, $message));
            });
        });

        Event::listen(BackupHasFailed::class, function (BackupHasFailed $event) {
            User::where('role', 'admin')->each(function (User $admin) use ($event) {
                $admin->notify(new BackupStatusNotification(false, $event->exception?->getMessage() ?? 'Backup failed.'));
            });
        });
    }
}
