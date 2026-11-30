<?php

namespace App\Repositories;

use App\Models\Hub;
use App\Models\Brand;

class HubRepository
{
    public function all()
    {
        return Hub::withCount('orders')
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
    public function hasActiveBrand(): bool
    {
        return Brand::active()->exists();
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

    //  UC16
    // Lấy dữ liệu báo cáo công suất Hub
    public function getHubWorkload()
    {
        return Hub::withCount([
            'activeOrders as workload_count'
        ])->orderBy('name')->get();
    }
}