<?php

namespace App\Services;

use App\Models\Hub;
use App\Models\User;
use App\Repositories\HubRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HubService
{
    public function __construct(
        private HubRepository $hubs
    ) {}

    //UC13
    // Lấy danh sách Hub
    public function getAll(bool $availableOnly = false)
    {
        $hubs = $this->hubs->getAllWithWorkload()
            ->map(function (Hub $hub) {
                return $this->calculateWorkload($hub);
            });

        return $availableOnly
            ? $hubs->filter(fn (Hub $hub) => $hub->isActive() && $hub->workload_count < $hub->capacity)->values()
            : $hubs;
    }

    // Xem chi tiết Hub
    public function getDetail(Hub $hub): Hub
    {
        $hub = $this->hubs->getDetail($hub);

        return $this->calculateWorkload($hub);
    }

    // Tạo Hub mới
    public function create(array $data, User $actor): Hub
    {
        $brandIds = $data['brand_ids'] ?? [];
        unset($data['brand_ids']);
        $data['status'] = 'draft';

        $this->validateThresholds(
            $data['quiet_threshold'] ?? 30,
            $data['busy_threshold'] ?? 90
        );

        return DB::transaction(function () use ($data, $brandIds, $actor): Hub {
            $hub = $this->hubs->create($data);
            if ($brandIds !== []) {
                $hub = $this->hubs->syncBrands($hub, $brandIds);
            }
            $this->recordHubChange($actor, 'hub.created', $hub, ['attributes' => $data, 'brand_ids' => $brandIds]);

            return $hub->load('brands');
        });
    }

    // Cập nhật thông tin và công suất Hub
    public function update(Hub $hub, array $data, User $actor): Hub
    {
        $brandIds = $data['brand_ids'] ?? null;
        unset($data['brand_ids']);
        return DB::transaction(function () use ($hub, $data, $brandIds, $actor): Hub {
            $hub = $this->hubs->lockForUpdate($hub->id);
            $this->validateEditable($hub);
            $quiet = $data['quiet_threshold'] ?? $hub->quiet_threshold;
            $busy = $data['busy_threshold'] ?? $hub->busy_threshold;
            $this->validateThresholds($quiet, $busy);

            if (isset($data['capacity']) && $data['capacity'] < $this->hubs->getCurrentLoad($hub)) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than current workload.'
                ]);
            }

            $before = $hub->only(array_keys($data));
            $updated = $this->hubs->update($hub, $data);
            if ($brandIds !== null) {
                $updated = $this->hubs->syncBrands($updated, $brandIds);
            }
            $this->recordHubChange($actor, 'hub.updated', $updated, [
                'before' => $before,
                'after' => $data,
                'brand_ids' => $brandIds,
            ]);

            return $updated->load('brands');
        });
    }

    public function syncBrands(Hub $hub, array $brandIds, User $actor): Hub
    {
        return DB::transaction(function () use ($hub, $brandIds, $actor): Hub {
            $hub = $this->hubs->lockForUpdate($hub->id);
            $this->validateEditable($hub);
            $updated = $this->hubs->syncBrands($hub, $brandIds);
            $this->recordHubChange($actor, 'hub.brands_synced', $updated, ['brand_ids' => $brandIds]);

            return $updated;
        });
    }

    public function suspendIfDrained(int $hubId): void
    {
        DB::transaction(function () use ($hubId): void {
            $hub = $this->hubs->lockForUpdate($hubId);
            if ($hub->status === 'suspending' && ! $this->hubs->hasActiveOrders($hub)) {
                $this->hubs->updateStatus($hub, 'suspended');
            }
        });
    }

    // Thay đổi trạng thái Hub
    public function changeStatus(Hub $hub, string $status, User $actor): Hub
    {
        return DB::transaction(function () use ($hub, $status, $actor): Hub {
            $hub = $this->hubs->lockForUpdate($hub->id);
            $this->validateEditable($hub);

            if (! in_array($status, ['active', 'suspending', 'suspended', 'archived'], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid hub status.']);
            }
            if ($status === 'active' && ! $this->hubs->hasActiveBrand($hub)) {
                throw ValidationException::withMessages(['status' => 'Create an active brand before activating a hub.']);
            }

            $unfinished = $this->hubs->hasActiveOrders($hub);
            if ($status === 'archived' && $unfinished) {
                throw ValidationException::withMessages(['status' => 'A hub with active orders cannot be archived.']);
            }
            if ($status === 'suspended' && $unfinished) {
                $status = 'suspending';
            }

            $previousStatus = $hub->status;
            $updated = $this->hubs->updateStatus($hub, $status);
            $this->recordHubChange($actor, 'hub.status_changed', $updated, [
                'from' => $previousStatus,
                'to' => $status,
            ]);

            return $updated;
        });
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
        $hub->setAttribute('current_load', $currentLoad);

        $hub->setAttribute(
            'workload_percentage',
            round($percentage, 2)
        );

        $hub->setAttribute('workload_level', $level);

        $hub->setAttribute(
            'accepting_orders',
            $hub->isActive() && $currentLoad < $hub->capacity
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

    private function recordHubChange(User $actor, string $action, Hub $hub, array $details): void
    {
        DB::table('activity_logs')->insert([
            'actor' => (string) $actor->id,
            'action' => $action,
            'subject_type' => Hub::class,
            'subject_id' => $hub->id,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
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
