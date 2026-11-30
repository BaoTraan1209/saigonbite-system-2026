<?php

namespace App\Services;

use App\Models\Hub;
use App\Repositories\HubRepository;
use Illuminate\Validation\ValidationException;

class HubService
{
    public function __construct(
        private HubRepository $hubs
    ) {}

    //UC13
    // Lấy danh sách Hub
    public function getAll()
    {
        return $this->hubs->getAllWithWorkload()
            ->map(function (Hub $hub) {
                return $this->calculateWorkload($hub);
            });
    }

    // Xem chi tiết Hub
    public function getDetail(Hub $hub): Hub
    {
        $hub = $this->hubs->getDetail($hub);

        return $this->calculateWorkload($hub);
    }

    // Tạo Hub mới
    public function create(array $data): Hub
    {
        $data['status'] = 'draft';

        $this->validateThresholds(
            $data['quiet_threshold'] ?? 30,
            $data['busy_threshold'] ?? 90
        );

        return $this->hubs->create($data);
    }

    // Cập nhật thông tin và công suất Hub
    public function update(Hub $hub, array $data): Hub
    {
        $this->validateEditable($hub);

        $quiet = $data['quiet_threshold']
            ?? $hub->quiet_threshold;

        $busy = $data['busy_threshold']
            ?? $hub->busy_threshold;

        $this->validateThresholds($quiet, $busy);

        if (isset($data['capacity'])) {
            $currentLoad = $this->hubs->getCurrentLoad($hub);

            if ($data['capacity'] < $currentLoad) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than current workload.'
                ]);
            }
        }

        return $this->hubs->update($hub, $data);
    }

    // Thay đổi trạng thái Hub
    public function changeStatus(Hub $hub, string $status): Hub
    {
        $this->validateEditable($hub);

        if (!in_array($status, [
            'active',
            'suspending',
            'suspended',
            'archived'
        ], true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid hub status.'
            ]);
        }

        // Phải có Brand hoạt động trước khi kích hoạt Hub
        if (
            $status === 'active'
            && !$this->hubs->hasActiveBrand()
        ) {
            throw ValidationException::withMessages([
                'status' => 'Create an active brand before activating a hub.'
            ]);
        }

        // Nếu vẫn còn đơn đang xử lý
        $unfinished = $this->hubs->hasActiveOrders($hub);

        if ($status === 'suspended' && $unfinished) {
            $status = 'suspending';
        }

        return $this->hubs->updateStatus($hub, $status);
    }

    // Tính toán công suất Hub
    public function calculateWorkload(Hub $hub): Hub
    {
        $currentLoad = $hub->workload_count
            ?? $this->hubs->getCurrentLoad($hub);

        $percentage = $hub->capacity > 0
            ? ($currentLoad / $hub->capacity) * 100
            : 0;

        $quiet = $hub->quiet_threshold ?? 30;
        $busy = $hub->busy_threshold ?? 90;

        if ($percentage < $quiet) {
            $level = Hub::WORKLOAD_QUIET;
        } elseif ($percentage < $busy) {
            $level = Hub::WORKLOAD_NORMAL;
        } else {
            $level = Hub::WORKLOAD_BUSY;
        }

        $hub->setAttribute('workload_count', $currentLoad);

        $hub->setAttribute(
            'workload_percentage',
            round($percentage, 2)
        );

        $hub->setAttribute('workload_level', $level);

        $hub->setAttribute(
            'accepting_orders',
            $hub->isActive() && $percentage < $busy
        );

        return $hub;
    }

    // Kiểm tra Hub có được phép chỉnh sửa không
    private function validateEditable(Hub $hub): void
    {
        if ($hub->status === 'archived') {
            throw ValidationException::withMessages([
                'status' => 'Archived hubs cannot be changed.'
            ]);
        }
    }

    // Kiểm tra ngưỡng công suất
    private function validateThresholds(
        int $quiet,
        int $busy
    ): void {
        if (
            $quiet < 0
            || $busy > 100
            || $quiet >= $busy
        ) {
            throw ValidationException::withMessages([
                'quiet_threshold' => 'Thresholds must satisfy 0 <= Quiet < Busy <= 100.'
            ]);
        }
    }
}