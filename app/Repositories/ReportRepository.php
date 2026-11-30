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
        return Order::completed()
            ->dateRange($from, $to)
            ->orderBy('created_at')
            ->get()
            ->groupBy(function ($order) {
                return $order->created_at->toDateString();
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
    public function getTotalSales(): float
    {
        return (float) Order::completed()
            ->sum('total_amount');
    }

    // Thống kê đơn hàng theo trạng thái
    public function getOrdersByStatus(): array
    {
        return Order::all()
            ->groupBy('status')
            ->map(function ($orders, $status) {
                return [
                    'status' => $status,
                    'total' => $orders->count()
                ];
            })
            ->values()
            ->toArray();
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
    public function deliveryPerformance(
        string $from,
        string $to
    ): array {
        return Delivery::whereHas(
            'order',
            function ($query) use ($from, $to) {
                $query->dateRange($from, $to);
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
    public function getDeliveryPerformance(): array
    {
        return Delivery::all()
            ->groupBy('status')
            ->map(function ($deliveries, $status) {
                return [
                    'status' => $status,
                    'total' => $deliveries->count()
                ];
            })
            ->values()
            ->toArray();
    }
}