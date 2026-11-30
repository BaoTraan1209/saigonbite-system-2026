<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderRepositoryInterface
{
    public function list(): LengthAwarePaginator
    {
        return Order::with([
            'hub',
            'items.menuItem',
            'delivery'
        ])
            ->latest()
            ->paginate(15);
    }

    public function findByIdempotencyKey(int $customerId, string $key): ?Order
    {
        return Order::with(['hub', 'items.menuItem', 'delivery'])
            ->where('customer_id', $customerId)
            ->where('idempotency_key', $key)
            ->first();
    }

    public function lockCustomer(int $customerId): void
    {
        User::whereKey($customerId)->lockForUpdate()->firstOrFail();
    }


     public function findAcceptedOrders(): Collection
    {
        return Order::with(['hub', 'items', 'delivery'])
            ->where('status', 'accepted')
            ->orderBy('created_at')
            ->get();
    }

     public function findReadyOrders(): Collection
    {
        return Order::with(['hub', 'items', 'delivery'])
            ->where('status', 'ready')
            ->orderBy('created_at')
            ->get();
    }
    public function findById(int $orderId): Order
    {
        return Order::with(['hub', 'items', 'delivery'])
            ->findOrFail($orderId);
    }

    public function updateStatus(
        int $orderId,
        string $status
    ): bool {
        $allowedStatuses = ['submitted','accepted','rejected','preparing','ready','delivering','completed','delivery_failed',];

        if (!in_array($status, $allowedStatuses, true)) {
            return false;
        }

        $order = Order::find($orderId);

        if (!$order) {
            return false;
        }

        $order->status = $status;

        return $order->save();
    }


    public function save(Order $order): bool
    {
        return $order->save();
    }
    public function create(array $data): Order
    {
        return Order::create($data);
    }

    public function update(Order $order, array $data): Order
    {
        $order->update($data);

        return $order->refresh();
    }
}
