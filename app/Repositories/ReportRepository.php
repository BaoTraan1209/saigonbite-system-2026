<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\Delivery;

class ReportRepository
{
    public function __construct(
        private HubRepository $hubs
    ) {}

    // Báo cáo doanh thu theo khoảng thời gian
    public function sales(string $from, string $to): array
    {
        return Order::query()
            ->where('orders.status', 'completed')
            ->join('deliveries', 'deliveries.order_id', '=', 'orders.id')
            ->whereRaw('DATE(COALESCE(deliveries.delivered_at, orders.created_at)) >= ?', [$from])
            ->whereRaw('DATE(COALESCE(deliveries.delivered_at, orders.created_at)) <= ?', [$to])
            ->select('orders.*')
            ->with('delivery')
            ->orderBy('orders.created_at')
            ->get()
            ->groupBy(function ($order) {
                return ($order->delivery?->delivered_at ?? $order->created_at)->toDateString();
            })
            ->map(function ($orders, $date) {
                return [
                    'report_date' => $date,
                    'orders_count' => $orders->count(),
                    'revenue' => $orders->sum('total_amount')
                ];
            })
            ->values()
            ->toArray();
    }

    // Tổng doanh thu
    public function getTotalSales(?string $from = null, ?string $to = null): float
    {
        return (float) Order::query()
            ->where('orders.status', 'completed')
            ->join('deliveries', 'deliveries.order_id', '=', 'orders.id')
            ->when($from, fn ($query) => $query->whereRaw(
                'DATE(COALESCE(deliveries.delivered_at, orders.created_at)) >= ?',
                [$from]
            ))
            ->when($to, fn ($query) => $query->whereRaw(
                'DATE(COALESCE(deliveries.delivered_at, orders.created_at)) <= ?',
                [$to]
            ))
            ->sum('orders.total_amount');
    }

    // Thống kê đơn hàng theo trạng thái
    public function getOrdersByStatus(?string $from = null, ?string $to = null): array
    {
        return Order::query()->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->selectRaw('status, COUNT(*) as total')->groupBy('status')->orderBy('status')->get()->toArray();
    }

    // ==================== WORKLOAD REPORT ====================

    // Báo cáo công suất Hub
    public function hubWorkload(): array
    {
        return $this->hubs
            ->getHubWorkload()
            ->toArray();
    }

    // Báo cáo giao hàng theo khoảng thời gian
    public function deliveryPerformance(?string $from = null, ?string $to = null): array {
        return Delivery::whereHas(
            'order',
            function ($query) use ($from, $to) {
                $query->when($from, fn ($orders) => $orders->whereDate('created_at', '>=', $from))
                    ->when($to, fn ($orders) => $orders->whereDate('created_at', '<=', $to));
            }
        )
            ->get()
            ->groupBy('status')
            ->map(function ($deliveries, $status) {
                return [
                    'status' => $status,
                    'total' => $deliveries->count(),
                    'delivered_cod_amount' => $status === 'delivered'
                        ? $deliveries->sum('cod_amount')
                        : 0
                ];
            })
            ->values()
            ->toArray();
    }

    // Thống kê tổng quan giao hàng
    public function getDeliveryPerformance(?string $from = null, ?string $to = null): array
    {
        return $this->deliveryPerformance($from, $to);
    }
}
