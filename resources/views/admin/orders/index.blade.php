@extends('layouts.app')

@section('title', 'View Orders')

@section('content')

<div class="mb-6">
    <h1 class="text-xl font-bold text-gray-900">All Orders</h1>
    <p class="text-sm text-gray-500">{{ $orders->count() }} order(s) from customers</p>
</div>

<div class="bg-white border border-gray-200 rounded-lg p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-900 mb-3">Export Orders (Admin)</h2>
    <form method="POST" action="{{ route('admin.orders.export') }}" class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        @csrf
        <div>
            <label class="block text-xs text-gray-500 mb-1">Format</label>
            <select name="format" class="w-full rounded border-gray-300 text-sm">
                <option value="xlsx">Excel (.xlsx)</option>
                <option value="csv">CSV</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">Status</label>
            <select name="status" class="w-full rounded border-gray-300 text-sm">
                <option value="">All</option>
                <option value="pending">Pending</option>
                <option value="shipped">Shipped</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">From date</label>
            <input type="date" name="date_from" class="w-full rounded border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs text-gray-500 mb-1">To date</label>
            <input type="date" name="date_to" class="w-full rounded border-gray-300 text-sm">
        </div>
        <div>
            <button type="submit" class="btn-primary-sm w-full text-xs px-3 py-2 rounded-md">Export</button>
        </div>
    </form>
    <p class="text-xs text-gray-400 mt-2">
        <a href="{{ route('admin.reports.daily-sales') }}" class="text-emerald-700 hover:underline">Download today&apos;s sales report</a>
    </p>
</div>

@if($orders->isNotEmpty())
    <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Order</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Customer</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Items</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Total</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Status</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider">Date</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 text-xs uppercase tracking-wider"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($orders as $order)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900">#{{ $order->id }}</td>
                        <td class="px-4 py-3">
                            <p class="text-gray-900">{{ $order->user->name ?? 'Deleted user' }}</p>
                            <p class="text-xs text-gray-400">{{ $order->user->email ?? '' }}</p>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $order->items->count() }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">₱{{ number_format($order->total_amount, 0) }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-block px-2 py-0.5 text-xs rounded-full
                                @if($order->status === 'completed') bg-green-50 text-green-700 border border-green-200
                                @elseif($order->status === 'pending') bg-yellow-50 text-yellow-700 border border-yellow-200
                                @elseif($order->status === 'shipped') bg-emerald-50 text-emerald-800 border border-emerald-200
                                @elseif($order->status === 'paid') bg-emerald-50 text-emerald-700 border border-emerald-200
                                @elseif($order->status === 'cancelled') bg-red-50 text-red-700 border border-red-200
                                @else bg-gray-50 text-gray-600 border border-gray-200
                                @endif
                            ">{{ ucfirst($order->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">{{ $order->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('admin.orders.show', $order) }}" class="text-xs text-gray-500 hover:text-gray-900">View &rarr;</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="border border-dashed border-gray-300 rounded-lg py-10 text-center text-sm text-gray-400">
        No orders yet.
    </div>
@endif

@endsection
