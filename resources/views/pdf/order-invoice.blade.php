<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $order->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; }
        .text-right { text-align: right; }
    </style>
</head>
<body>
    <h1>PageTurner Bookstore</h1>
    <p>Invoice for Order #{{ $order->id }}</p>
    <p>Customer: {{ $order->user->name ?? 'N/A' }} ({{ $order->user->email ?? '' }})</p>
    <p>Placed: {{ $order->placed_at?->format('M d, Y h:i A') ?? $order->created_at->format('M d, Y h:i A') }}</p>
    <p>Status: {{ ucfirst($order->status) }}</p>
    <p>Shipping: {{ $order->shipping_address }}</p>

    <table>
        <thead>
            <tr>
                <th>Book</th>
                <th>Qty</th>
                <th class="text-right">Unit</th>
                <th class="text-right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->book->title ?? 'Deleted' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td class="text-right">₱{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right">₱{{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-right"><strong>Total</strong></td>
                <td class="text-right"><strong>₱{{ number_format($order->total_amount, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
