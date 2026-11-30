<?php

namespace App\Services;

use App\Repositories\ReportRepository;

class ReportService
{
    public function __construct(
        private ReportRepository $reports
    ) {}

    // UC16
    // Báo cáo tổng quan
    public function getSummary(array $filters = []): array
    {
        $from = $filters['from'] ?? null;
        $to = $filters['to'] ?? null;
        return [
            'sales' => $this->reports->getTotalSales($from, $to),

            'orders_by_status' =>
                $this->reports->getOrdersByStatus($from, $to),

            'hub_workload' =>
                $this->getHubWorkload(),

            'delivery_performance' =>
                $this->reports->getDeliveryPerformance($from, $to)
        ];
    }

    // Báo cáo doanh thu theo thời gian
    public function getSalesReport(
        string $from,
        string $to
    ): array {
        return $this->reports->sales($from, $to);
    }

    // Báo cáo công suất Hub
    public function getHubWorkload(): array
    {
        return collect($this->reports->hubWorkload())
            ->map(function ($hub) {

                $capacity = $hub['capacity'];
                $currentLoad = $hub['workload_count'];

                $percentage = $capacity > 0
                    ? ($currentLoad / $capacity) * 100
                    : 0;

                $quiet = $hub['quiet_threshold'] ?? 30;
                $busy = $hub['busy_threshold'] ?? 90;

                if ($percentage < $quiet) {
                    $level = 'quiet';
                } elseif ($percentage < $busy) {
                    $level = 'normal';
                } else {
                    $level = 'busy';
                }

                return [
                    'id' => $hub['id'],
                    'name' => $hub['name'],
                    'capacity' => $capacity,
                    'status' => $hub['status'],
                    'current_load' => $currentLoad,
                    'workload_percentage' => round($percentage, 2),
                    'workload_level' => $level
                ];
            })
            ->values()
            ->toArray();
    }

    // Báo cáo hiệu suất giao hàng
    public function getDeliveryReport(
        string $from,
        string $to
    ): array {
        $deliveries = collect(
            $this->reports->deliveryPerformance($from, $to)
        );

        $total = $deliveries->sum('total');

        $delivered = $deliveries
            ->where('status', 'delivered')
            ->sum('total');

        $failed = $deliveries
            ->where('status', 'failed')
            ->sum('total');

        $finished = $delivered + $failed;

        $successRate = $finished > 0
            ? ($delivered / $finished) * 100
            : 0;

        return [
            'total_deliveries' => $total,
            'delivered' => $delivered,
            'failed' => $failed,
            'pending' => $total - $finished,
            'success_rate' => round($successRate, 2),
            'details' => $deliveries->toArray()
        ];
    }
}
