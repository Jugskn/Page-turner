<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use OwenIt\Auditing\Models\Audit;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    use AuthorizesRequests;

    protected function filteredQuery(Request $request)
    {
        $query = Audit::query()->with('user')->latest();

        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', 'like', '%'.$request->auditable_type.'%');
        }

        if ($request->filled('tags')) {
            $query->where('tags', $request->tags);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('url', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAudits', User::class);

        $audits = $this->filteredQuery($request)->paginate(25)->withQueryString();
        $users = User::orderBy('name')->get(['id', 'name', 'email']);
        $securityAlerts = Audit::query()
            ->where('tags', 'security')
            ->whereIn('event', ['login_failed', 'backup_failed'])
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return view('admin.audits.index', compact('audits', 'users', 'securityAlerts'));
    }

    public function show(Audit $audit)
    {
        $this->authorize('viewAudits', User::class);

        $audit->load('user');

        return view('admin.audits.show', compact('audit'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAudits', User::class);

        $query = $this->filteredQuery($request);

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'When', 'User', 'Event', 'Model', 'IP', 'URL', 'Checksum']);

            $query->chunk(200, function ($audits) use ($handle) {
                foreach ($audits as $audit) {
                    fputcsv($handle, [
                        $audit->id,
                        $audit->created_at?->toDateTimeString(),
                        $audit->user?->email ?? 'System',
                        $audit->event,
                        class_basename($audit->auditable_type).' #'.$audit->auditable_id,
                        $audit->ip_address,
                        $audit->url,
                        $audit->checksum,
                    ]);
                }
            });

            fclose($handle);
        }, 'audit-logs-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
