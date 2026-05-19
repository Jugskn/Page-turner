@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Admin Dashboard</h1>
        <p class="text-sm text-gray-500 mt-1">Overview of your bookstore</p>
    </div>

    {{-- Stats Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Users</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalUsers) }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Books</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalBooks) }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Categories</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalCategories) }}</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-5">
            <p class="text-xs font-medium text-gray-500 uppercase tracking-wider">Orders</p>
            <p class="text-2xl font-bold text-gray-900 mt-1">{{ number_format($totalOrders) }}</p>
        </div>
    </div>

    {{-- Order Status Summary --}}
    <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Order Status Summary</h2>
        <div class="flex flex-wrap gap-3">
            @foreach (['pending', 'paid', 'shipped', 'completed', 'cancelled'] as $status)
                @php
                    $count = $orderStatuses[$status] ?? 0;
                    $colors = [
                        'pending' => 'bg-yellow-100 text-yellow-800',
                        'paid' => 'bg-blue-100 text-blue-800',
                        'shipped' => 'bg-indigo-100 text-indigo-800',
                        'completed' => 'bg-green-100 text-green-800',
                        'cancelled' => 'bg-red-100 text-red-800',
                    ];
                @endphp
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-sm font-medium {{ $colors[$status] }}">
                    {{ ucfirst($status) }}: {{ $count }}
                </span>
            @endforeach
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        {{-- Recent Orders --}}
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-900">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-gray-500 hover:text-gray-700">View all</a>
            </div>
            @if ($recentOrders->isEmpty())
                <p class="text-sm text-gray-400">No orders yet.</p>
            @else
                <div class="space-y-3">
                    @foreach ($recentOrders as $order)
                        <a href="{{ route('admin.orders.show', $order) }}" class="block border border-gray-100 rounded-md p-3 hover:bg-gray-50 transition">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">Order #{{ $order->id }}</p>
                                    <p class="text-xs text-gray-500">{{ $order->user->name ?? 'Unknown' }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-medium text-gray-900">₱{{ number_format($order->total_amount, 2) }}</p>
                                    @php
                                        $badge = [
                                            'pending' => 'bg-yellow-100 text-yellow-700',
                                            'paid' => 'bg-blue-100 text-emerald-800',
                                            'shipped' => 'bg-indigo-100 text-indigo-700',
                                            'completed' => 'bg-green-100 text-green-700',
                                            'cancelled' => 'bg-red-100 text-red-700',
                                        ][$order->status] ?? 'bg-gray-100 text-gray-700';
                                    @endphp
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded text-xs font-medium {{ $badge }}">{{ ucfirst($order->status) }}</span>
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Recent Reviews --}}
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Recent Reviews</h2>
            @if ($recentReviews->isEmpty())
                <p class="text-sm text-gray-400">No reviews yet.</p>
            @else
                <div class="space-y-3">
                    @foreach ($recentReviews as $review)
                        <div class="border border-gray-100 rounded-md p-3">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">{{ $review->book->title ?? 'Deleted Book' }}</p>
                                    <p class="text-xs text-gray-500">by {{ $review->user->name ?? 'Unknown' }}</p>
                                </div>
                                <div class="flex items-center gap-0.5">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <span class="text-xs {{ $i <= $review->rating ? 'text-yellow-400' : 'text-gray-300' }}">&#9733;</span>
                                    @endfor
                                </div>
                            </div>
                            @if ($review->comment)
                                <p class="mt-1 text-xs text-gray-600 line-clamp-2">{{ $review->comment }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- AI Usage --}}
    <div class="bg-white border border-emerald-200 rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-2">AI Usage Today</h2>
        @if ($aiCostAlert ?? false)
            <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-md px-3 py-2 mb-3">
                Daily AI cost estimate reached the alert threshold (${{ number_format(config('ai.free_tier.daily_cost_alert_usd', 1), 2) }}).
            </p>
        @endif
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <p class="text-xs text-gray-500 uppercase">Requests</p>
                <p class="text-xl font-bold text-gray-900">{{ $aiStats['requests_today'] ?? 0 }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">Est. cost (USD)</p>
                <p class="text-xl font-bold text-gray-900">${{ number_format($aiStats['cost_today'] ?? 0, 4) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">Failures</p>
                <p class="text-xl font-bold text-gray-900">{{ $aiStats['failures_today'] ?? 0 }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase">Fallbacks</p>
                <p class="text-xl font-bold text-gray-900">{{ $aiStats['fallbacks_today'] ?? 0 }}</p>
            </div>
        </div>
        <p class="text-xs text-gray-400 mt-3">Providers: OpenAI → Gemini → Ollama. Prompts stored as hashes only.</p>
    </div>

    @include('admin.partials.data-transfer')

    @if ($errors->has('backup'))
        <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg px-4 py-3">{{ $errors->first('backup') }}</div>
    @endif

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Backup Status</h2>
            <p class="text-sm text-gray-600 mb-1">{{ $backupStatus ?? 'No backup info' }}</p>
            <p class="text-xs mb-3 {{ ($backupHealthy ?? false) ? 'text-emerald-700' : 'text-amber-700' }}">
                Health: {{ ($backupHealthy ?? false) ? 'Backups present' : 'No backups or disk unreachable' }}
            </p>
            @if($lastBackupRun ?? null)
                <p class="text-xs text-gray-500 mb-3">Last manual run: {{ $lastBackupRun->status }} ({{ $lastBackupRun->created_at->diffForHumans() }})</p>
            @endif
            <form method="POST" action="{{ route('admin.backup.run') }}" class="inline">
                @csrf
                <button type="submit" class="btn-primary-sm px-4 py-2 text-sm rounded-md">Run Backup Now</button>
            </form>
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Audit Summary</h2>
            @if(($securityAlerts ?? 0) > 0)
                <p class="text-sm text-red-700 mb-2">{{ $securityAlerts }} security alert(s) in 24h</p>
            @else
                <p class="text-sm text-gray-500 mb-2">No critical security alerts in 24h</p>
            @endif
            <ul class="text-xs text-gray-600 space-y-1 max-h-24 overflow-y-auto mb-3">
                @foreach($recentAudits ?? [] as $audit)
                    <li>{{ $audit->event }} — {{ $audit->user->name ?? 'System' }}</li>
                @endforeach
            </ul>
            <a href="{{ route('admin.audits.index') }}" class="text-sm text-emerald-700 hover:underline">View all audit logs</a>
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Queue &amp; API</h2>
            <p class="text-sm text-gray-600">Pending jobs: {{ $pendingJobs ?? 0 }}</p>
            <p class="text-sm text-gray-600">Failed jobs: {{ $failedJobs ?? 0 }}</p>
            <p class="text-sm text-gray-600 mt-2">API rate-limit hits today: {{ $apiViolationsToday ?? 0 }}</p>
            <p class="text-xs text-gray-400 mt-3">Tiers: public 30/min · standard 60/min · admin 1000/min</p>
        </div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Import / Export Activity</h2>
            @if(($recentImports ?? collect())->isEmpty() && ($recentExports ?? collect())->isEmpty())
                <p class="text-sm text-gray-400">No recent import/export activity.</p>
            @else
                <ul class="text-xs text-gray-600 space-y-1 max-h-32 overflow-y-auto">
                    @foreach($recentImports ?? [] as $log)
                        <li>Import {{ $log->type }}: {{ $log->status }} ({{ $log->success_rows }} rows)</li>
                    @endforeach
                    @foreach($recentExports ?? [] as $log)
                        <li>Export {{ $log->type }}: {{ $log->format }} — {{ $log->status }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-2">Scheduled Tasks</h2>
            @if(($recentScheduledTasks ?? collect())->isEmpty())
                <p class="text-sm text-gray-400">No scheduled task logs yet.</p>
            @else
                <ul class="text-xs text-gray-600 space-y-1">
                    @foreach($recentScheduledTasks as $task)
                        <li>{{ $task->command }} — {{ $task->status }} ({{ $task->created_at->diffForHumans() }})</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- Quick Links --}}
    <div class="bg-white border border-gray-200 rounded-lg p-6">
        <h2 class="text-lg font-semibold text-gray-900 mb-4">Quick Links</h2>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('admin.books.index') }}" class="px-4 py-2 btn-primary-sm px-4 py-2 rounded-md">Manage Books</a>
            <a href="{{ route('categories.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md text-sm hover:bg-gray-200 transition">Manage Categories</a>
            <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-md text-sm hover:bg-gray-200 transition">Manage Orders</a>
        </div>
    </div>
</div>
@endsection
