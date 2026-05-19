<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('order:cleanup-pending', function () {
    return Artisan::call('pageturner:cleanup-stale-orders');
})->purpose('Cancel stale pending orders (Lab 6 alias)');

Artisan::command('session:cleanup', function () {
    return Artisan::call('pageturner:session-cleanup');
})->purpose('Prune expired sessions (Lab 6 alias)');

Artisan::command('log:rotate', function () {
    return Artisan::call('pageturner:rotate-logs');
})->purpose('Rotate application logs (Lab 6 alias)');

Artisan::command('report:generate-daily', function () {
    return Artisan::call('pageturner:daily-sales-report');
})->purpose('Generate daily sales report (Lab 6 alias)');

Artisan::command('notification:prune', function () {
    return Artisan::call('pageturner:prune-notifications');
})->purpose('Prune old notifications (Lab 6 alias)');

Artisan::command('audit:archive', function () {
    return Artisan::call('pageturner:archive-audits');
})->purpose('Archive old audit logs (Lab 6 alias)');
