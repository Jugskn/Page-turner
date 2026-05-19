<?php

namespace App\Http\Controllers;

use App\Models\AiUsageLog;
use App\Models\ApiRateLimitViolation;
use App\Models\BackupRun;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\Review;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Services\BackupStatusService;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use OwenIt\Auditing\Models\Audit;

class DashboardController extends Controller
{
    public function __construct(
        protected RecommendationService $recommendations,
        protected BackupStatusService $backups,
    ) {}

    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $orders = $user->orders()->with('items.book')->latest('placed_at')->get();
        $reviews = $user->reviews()->with('book')->latest()->limit(5)->get();

        $recentBooks = Book::whereHas('orderItems', function ($q) use ($user) {
            $q->whereHas('order', fn ($o) => $o->where('user_id', $user->id));
        })->latest()->limit(5)->get();

        $this->recommendations->ensureForUser($user);
        $resolved = $this->recommendations->resolveForDashboard($user);

        return view('dashboard.customer', [
            'user' => $user,
            'totalOrders' => $orders->count(),
            'recentOrders' => $orders->take(5),
            'orderStatuses' => $orders->groupBy('status')->map->count(),
            'recentBooks' => $recentBooks,
            'reviews' => $reviews,
            'aiRecommendation' => $resolved['record'],
            'recommendedBooks' => $resolved['books'],
            'recommendationPreviewSummary' => $resolved['preview_summary'] ?? null,
        ]);
    }

    public function admin()
    {
        $totalUsers = User::where('role', 'customer')->count();
        $totalBooks = Book::count();
        $totalCategories = Category::count();
        $totalOrders = Order::count();

        $recentOrders = Order::with('user')
            ->latest('placed_at')
            ->limit(10)
            ->get();

        $orderStatuses = Order::selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $recentReviews = Review::with(['user', 'book'])
            ->latest()
            ->limit(10)
            ->get();

        $recentImports = ImportLog::with('user')->latest()->limit(5)->get();
        $recentExports = ExportLog::with('user')->latest()->limit(5)->get();
        $recentAudits = Audit::with('user')->latest()->limit(5)->get();
        $backupStatus = $this->backups->latestBackupLabel();
        $backupHealthy = $this->backups->isHealthy();

        $lastBackupRun = Schema::hasTable('backup_runs')
            ? BackupRun::latest()->first()
            : null;

        $aiUsageToday = AiUsageLog::query()->whereDate('created_at', today());
        $aiStats = [
            'requests_today' => (clone $aiUsageToday)->count(),
            'cost_today' => (clone $aiUsageToday)->sum('estimated_cost_usd'),
            'failures_today' => (clone $aiUsageToday)->where('success', false)->count(),
            'fallbacks_today' => (clone $aiUsageToday)->where('used_fallback', true)->count(),
        ];
        $aiCostAlert = $aiStats['cost_today'] >= config('ai.free_tier.daily_cost_alert_usd', 1.0);

        $securityAlerts = Audit::query()
            ->where('tags', 'security')
            ->whereIn('event', ['login_failed', 'backup_failed'])
            ->where('created_at', '>=', now()->subDay())
            ->count();

        $failedJobs = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->count()
            : 0;

        $pendingJobs = Schema::hasTable('jobs')
            ? (int) DB::table('jobs')->count()
            : 0;

        $apiViolationsToday = Schema::hasTable('api_rate_limit_violations')
            ? ApiRateLimitViolation::whereDate('created_at', today())->count()
            : 0;

        $recentScheduledTasks = Schema::hasTable('scheduled_task_logs')
            ? ScheduledTaskLog::latest()->limit(5)->get()
            : collect();

        return view('dashboard.admin', compact(
            'totalUsers',
            'totalBooks',
            'totalCategories',
            'totalOrders',
            'recentOrders',
            'orderStatuses',
            'recentReviews',
            'recentImports',
            'recentExports',
            'recentAudits',
            'backupStatus',
            'backupHealthy',
            'lastBackupRun',
            'aiStats',
            'aiCostAlert',
            'securityAlerts',
            'failedJobs',
            'pendingJobs',
            'apiViolationsToday',
            'recentScheduledTasks',
        ));
    }
}
