<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        protected ?int $userId = null,
        protected ?string $status = null,
        protected ?string $dateFrom = null,
        protected ?string $dateTo = null,
    ) {}

    public function query(): Builder
    {
        return Order::query()
            ->with('user')
            ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('placed_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('placed_at', '<=', $this->dateTo))
            ->latest('placed_at');
    }

    public function headings(): array
    {
        return ['Order ID', 'Customer', 'Email', 'Status', 'Total', 'Shipping Address', 'Placed At'];
    }

    public function map($order): array
    {
        return [
            $order->id,
            $order->user?->name,
            $order->user?->email,
            $order->status,
            $order->total_amount,
            $order->shipping_address,
            $order->placed_at?->format('Y-m-d H:i'),
        ];
    }
}
