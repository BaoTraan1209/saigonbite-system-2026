<?php

namespace App\Repositories;

use App\Models\Hub;
use App\Models\MenuItem;
use App\Repositories\Contracts\HubRepositoryInterface;
use Illuminate\Support\Facades\DB;

class HubRepository implements HubRepositoryInterface
{
    public function all(bool $availableOnly = false)
    {
        return Hub::withCount('orders')
            ->when($availableOnly, fn ($query) => $query->where('status', 'active'))
            ->latest()
            ->get();
    }

    public function create(array $data): Hub
    {
        return Hub::create($data);
    }

    public function update(Hub $hub, array $data): Hub
    {
        $hub->update($data);

        return $hub->refresh();
    }

    //UC13
    // Lấy danh sách Hub kèm công suất
    public function getAllWithWorkload()
    {
        return Hub::withCount([
            'orders',
            'brands',
            'activeOrders as workload_count'
        ])->latest()->get();
    }

    // Lấy thông tin chi tiết Hub
    public function getDetail(Hub $hub): Hub
    {
        return $hub->load('brands')
            ->loadCount([
                'orders',
                'brands',
                'activeOrders as workload_count'
            ]);
    }

    // Tìm Hub theo ID
    public function findById(int $id): Hub
    {
        return Hub::findOrFail($id);
    }

    // Lấy số đơn hàng đang chiếm công suất
    public function getCurrentLoad(Hub $hub): int
    {
        return $hub->activeOrders()->count();
    }

    // Lấy danh sách Hub đang hoạt động
    public function getActiveHubs()
    {
        return Hub::active()
            ->withCount([
                'activeOrders as workload_count'
            ])
            ->get();
    }

    // Kiểm tra hệ thống có Brand đang hoạt động
    public function hasActiveBrand(Hub $hub): bool
    {
        return $hub->brands()->where('brands.status', 'active')->exists();
    }

    public function syncBrands(Hub $hub, array $brandIds): Hub
    {
        return DB::transaction(function () use ($hub, $brandIds): Hub {
            $hub->brands()->sync($brandIds);
            $menuItemIds = MenuItem::whereIn('brand_id', $brandIds)->pluck('id')->all();

            $pivot = MenuItem::whereIn('id', $menuItemIds)->get(['id', 'is_available'])
                ->mapWithKeys(fn (MenuItem $item) => [
                    $item->id => ['is_available' => (bool) $item->is_available],
                ])->all();

            if ($menuItemIds === []) {
                DB::table('hub_menu_items')->where('hub_id', $hub->id)->delete();
            } else {
                DB::table('hub_menu_items')->where('hub_id', $hub->id)
                    ->whereNotIn('menu_item_id', $menuItemIds)->delete();
                $hub->menuItems()->syncWithoutDetaching($pivot);
            }

            return $hub->refresh()->load('brands');
        });
    }

    // Kiểm tra Hub có đơn hàng đang xử lý
    public function hasActiveOrders(Hub $hub): bool
    {
        return $hub->activeOrders()->exists();
    }

    // Cập nhật trạng thái Hub
    public function updateStatus(
        Hub $hub,
        string $status
    ): Hub {
        return $this->update($hub, [
            'status' => $status
        ]);
    }

    public function lockForUpdate(int $hubId): Hub
    {
        return Hub::whereKey($hubId)->lockForUpdate()->firstOrFail();
    }

    public function lockForOrder(int $hubId): Hub
    {
        return Hub::whereKey($hubId)->lockForUpdate()->firstOrFail();
    }

    public function currentLoadForOrder(int $hubId): int
    {
        return DB::table('orders')->where('hub_id', $hubId)
            ->whereIn('status', ['submitted', 'accepted', 'preparing', 'ready', 'delivering'])
            ->lockForUpdate()->get(['id'])->count();
    }

    public function initializeMenuAvailability(Hub $hub, array $brandIds): void
    {
        $pivot = MenuItem::whereIn('brand_id', $brandIds)->get(['id', 'is_available'])
            ->mapWithKeys(fn (MenuItem $item) => [$item->id => ['is_available' => (bool) $item->is_available]])
            ->all();
        if ($pivot !== []) {
            $hub->menuItems()->syncWithoutDetaching($pivot);
        }
    }

    //  UC16
    // Lấy dữ liệu báo cáo công suất Hub
    public function getHubWorkload()
    {
        return Hub::withCount([
            'activeOrders as workload_count'
        ])->orderBy('name')->get();
    }
}
