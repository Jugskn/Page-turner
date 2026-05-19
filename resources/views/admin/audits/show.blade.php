@extends('layouts.app')

@section('title', 'Audit Detail')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <a href="{{ route('admin.audits.index') }}" class="text-sm text-gray-500 hover:text-gray-900">&larr; Audit Logs</a>

    <div class="bg-white border border-gray-200 rounded-lg p-6 space-y-4 text-sm">
        <h1 class="text-lg font-bold text-gray-900">Audit #{{ $audit->id }}</h1>
        <p><span class="text-gray-500">Event:</span> {{ $audit->event }}</p>
        <p><span class="text-gray-500">Model:</span> {{ $audit->auditable_type }} #{{ $audit->auditable_id }}</p>
        <p><span class="text-gray-500">User:</span> {{ $audit->user->name ?? 'System' }}</p>
        <p><span class="text-gray-500">IP:</span> {{ $audit->ip_address }}</p>
        <p><span class="text-gray-500">URL:</span> {{ $audit->url }}</p>
        <p><span class="text-gray-500">User Agent:</span> {{ $audit->user_agent }}</p>
        <p><span class="text-gray-500">When:</span> {{ $audit->created_at->format('M d, Y H:i:s') }}</p>

        <div class="grid md:grid-cols-2 gap-4 pt-4 border-t border-gray-100">
            <div>
                <h2 class="font-semibold text-gray-900 mb-2">Old values</h2>
                <pre class="bg-gray-50 p-3 rounded text-xs overflow-auto">{{ json_encode($audit->old_values, JSON_PRETTY_PRINT) }}</pre>
            </div>
            <div>
                <h2 class="font-semibold text-gray-900 mb-2">New values</h2>
                <pre class="bg-gray-50 p-3 rounded text-xs overflow-auto">{{ json_encode($audit->new_values, JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>
    </div>
</div>
@endsection
