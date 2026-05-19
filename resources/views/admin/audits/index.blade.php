@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="max-w-6xl mx-auto space-y-6">
    <div class="flex items-end justify-between">
        <div>
            <h1 class="text-xl font-bold text-gray-900">Audit Logs</h1>
            <p class="text-sm text-gray-500">Track changes across the system</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.audits.export', request()->query()) }}" class="btn-primary-sm px-4 py-2 text-sm rounded-md">Export CSV</a>
            <a href="{{ route('admin.dashboard') }}" class="text-sm text-gray-500 hover:text-gray-900">&larr; Dashboard</a>
        </div>
    </div>

    @if(($securityAlerts ?? 0) > 0)
        <div class="bg-red-50 border border-red-200 text-red-800 text-sm rounded-lg px-4 py-3">
            {{ $securityAlerts }} critical security event(s) in the last 24 hours.
        </div>
    @endif

    <form method="GET" class="bg-white border border-gray-200 rounded-lg p-4 grid sm:grid-cols-2 lg:grid-cols-6 gap-3 text-sm">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search URL, IP, event" class="rounded border-gray-300">
        <select name="event" class="rounded border-gray-300">
            <option value="">All events</option>
            @foreach(['created','updated','deleted','login','logout','login_failed','backup_completed','backup_failed','books_export','users_export'] as $event)
                <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
            @endforeach
        </select>
        <select name="user_id" class="rounded border-gray-300">
            <option value="">All users</option>
            @foreach($users as $user)
                <option value="{{ $user->id }}" @selected((string) request('user_id') === (string) $user->id)>{{ $user->name }}</option>
            @endforeach
        </select>
        <input type="text" name="auditable_type" value="{{ request('auditable_type') }}" placeholder="Model (e.g. Book)" class="rounded border-gray-300">
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded border-gray-300">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded border-gray-300">
        <div class="sm:col-span-2 lg:col-span-6">
            <button class="btn-primary-sm px-4 py-2 rounded-md text-sm">Filter</button>
        </div>
    </form>

    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200 text-xs uppercase text-gray-500">
                <tr>
                    <th class="text-left px-4 py-3">When</th>
                    <th class="text-left px-4 py-3">User</th>
                    <th class="text-left px-4 py-3">Event</th>
                    <th class="text-left px-4 py-3">Model</th>
                    <th class="text-left px-4 py-3">IP</th>
                    <th class="text-right px-4 py-3">Details</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($audits as $audit)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $audit->created_at->format('M d, Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $audit->user->name ?? 'System' }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-xs {{ in_array($audit->event, ['login_failed','backup_failed']) ? 'bg-red-100 text-red-700' : 'bg-gray-100 text-gray-700' }}">{{ $audit->event }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs">{{ class_basename($audit->auditable_type) }} #{{ $audit->auditable_id }}</td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $audit->ip_address }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.audits.show', $audit) }}" class="text-xs text-emerald-700 hover:underline">View diff</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No audit records.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $audits->links() }}
</div>
@endsection
