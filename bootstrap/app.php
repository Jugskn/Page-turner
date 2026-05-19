<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
            '2fa' => \App\Http\Middleware\EnsureTwoFactorVerified::class,
            'transform.json' => \App\Http\Middleware\TransformJsonResponse::class,
            'api.rate' => \App\Http\Middleware\ApiRateLimitByRole::class,
            'api.etag' => \App\Http\Middleware\ApiEtagMiddleware::class,
            'api.fields' => \App\Http\Middleware\ApiFieldFilterMiddleware::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $logSuccess = fn (string $command) => fn () => \App\Support\ScheduleLogger::success($command);
        $logFailure = fn (string $command) => fn () => \App\Support\ScheduleLogger::failure($command);

        $schedule->command('backup:run')
            ->dailyAt('02:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('backup:run'))
            ->onFailure($logFailure('backup:run'));

        $schedule->command('backup:run')
            ->weeklyOn(0, '02:30')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('backup:run (weekly full)'))
            ->onFailure($logFailure('backup:run (weekly full)'));

        $schedule->command('backup:clean')
            ->dailyAt('03:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('backup:clean'))
            ->onFailure($logFailure('backup:clean'));

        $schedule->command('backup:monitor')
            ->weeklyOn(0, '03:30')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('backup:monitor'))
            ->onFailure($logFailure('backup:monitor'));

        $schedule->command('pageturner:cleanup-stale-orders')
            ->hourly()
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:cleanup-stale-orders'))
            ->onFailure($logFailure('pageturner:cleanup-stale-orders'));

        $schedule->command('pageturner:session-cleanup')
            ->dailyAt('04:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:session-cleanup'))
            ->onFailure($logFailure('pageturner:session-cleanup'));

        $schedule->command('pageturner:rotate-logs')
            ->weeklyOn(1, '05:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:rotate-logs'))
            ->onFailure($logFailure('pageturner:rotate-logs'));

        $schedule->command('pageturner:daily-sales-report')
            ->dailyAt('06:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:daily-sales-report'))
            ->onFailure($logFailure('pageturner:daily-sales-report'));

        $schedule->command('pageturner:prune-notifications')
            ->weeklyOn(0, '06:30')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:prune-notifications'))
            ->onFailure($logFailure('pageturner:prune-notifications'));

        $schedule->command('pageturner:archive-audits')
            ->monthlyOn(1, '07:00')
            ->withoutOverlapping()
            ->onSuccess($logSuccess('pageturner:archive-audits'))
            ->onFailure($logFailure('pageturner:archive-audits'));

        $schedule->command('pageturner:refresh-book-inventory-summary')
            ->hourly()
            ->withoutOverlapping();

        $schedule->job(new \App\Jobs\WarmBookCacheJob)
            ->dailyAt('01:30')
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
