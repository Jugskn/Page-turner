{{-- Admin-only import/export (Lab 6) --}}
<div class="bg-white border border-gray-200 rounded-lg p-6">
    <h2 class="text-lg font-semibold text-gray-900 mb-4">Import &amp; Export</h2>
    <p class="text-sm text-gray-500 mb-4">Bulk data operations are restricted to administrators.</p>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="border border-gray-100 rounded-lg p-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Books</h3>
            <p class="text-xs text-gray-500 mb-3">Templates, bulk upload, catalog export, import logs.</p>
            <a href="{{ route('admin.books.index') }}" class="btn-primary-sm text-xs px-3 py-1.5 rounded-md inline-block">Manage Books I/O</a>
        </div>

        <div class="border border-gray-100 rounded-lg p-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Orders &amp; Reports</h3>
            <p class="text-xs text-gray-500 mb-3">Export all orders, filters, daily sales report.</p>
            <a href="{{ route('admin.orders.index') }}" class="btn-primary-sm text-xs px-3 py-1.5 rounded-md inline-block">Orders Export</a>
            <a href="{{ route('admin.reports.daily-sales') }}" class="ml-2 text-xs text-emerald-700 hover:underline">Daily sales</a>
        </div>

        <div class="border border-gray-100 rounded-lg p-4">
            <h3 class="text-sm font-semibold text-gray-900 mb-2">Users (PII)</h3>
            <form method="POST" action="{{ route('admin.users.import') }}" enctype="multipart/form-data" class="space-y-2 mb-3">
                @csrf
                <label class="block text-xs text-gray-500">Bulk user import</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="text-xs w-full">
                <button type="submit" class="btn-primary-sm text-xs px-3 py-1.5 rounded-md">Import Users</button>
            </form>
            <form method="GET" action="{{ route('admin.users.export') }}" class="space-y-2">
                <label class="flex items-center gap-2 text-xs text-gray-600">
                    <input type="checkbox" name="redact_pii" value="1" checked class="rounded border-gray-300">
                    Redact PII in export
                </label>
                <button type="submit" class="btn-primary-sm text-xs px-3 py-1.5 rounded-md">Export Users</button>
            </form>
        </div>
    </div>
</div>
