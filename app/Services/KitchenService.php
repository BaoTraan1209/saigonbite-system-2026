<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Hub;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KitchenService
{
    public function __construct(private HubService $hubs) {}

    public function getOrders(User $user)
    {
        $hubId = $this->assignedHubId($user);

        return Order::with(['hub', 'items.menuItem'])
            ->whereIn('status', ['submitted', 'accepted', 'preparing', 'ready'])
            ->when($user->role === 'kitchen', fn ($query) => $query->where('hub_id', $hubId ?? 0))
            ->latest()
            ->get();
    }

    public function updateOrderStatus(Order $order, string $status, User $user): Order
    {
        return DB::transaction(function () use ($order, $status, $user): Order {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_if(
                $user->role === 'kitchen'
                && (int) $order->hub_id !== (int) ($this->assignedHubId($user) ?? 0),
                404
            );
            $allowed = [
                'submitted' => ['accepted', 'rejected'],
                'accepted' => ['preparing'],
                'preparing' => ['ready'],
            ];

            if (! in_array($status, $allowed[$order->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid order status transition.']);
            }

            if ($status === 'preparing') {
                $order->startPreparation();
            } elseif ($status === 'ready') {
                $order->markReady();
            } else {
                $order->status = $status;
            }

            $order->save();

            if ($status === 'ready') {
                $order->delivery()->firstOrCreate([], [
                    'status' => 'waiting',
                    'cod_amount' => in_array(strtolower($order->payment_method), ['cod', 'cash', 'cash_on_delivery'], true)
                        ? $order->total_amount
                        : 0,
                ]);
            } elseif ($status === 'rejected') {
                $this->hubs->suspendIfDrained((int) $order->hub_id);
            }

            return $order->refresh()->load('delivery');
        });
    }

    private function assignedHubId(User $user): ?int
    {
        if ($user->hub_id !== null) {
            return (int) $user->hub_id;
        }

        $activeHubIds = Hub::query()->where('status', 'active')->orderBy('id')->limit(2)->pluck('id');

        return $activeHubIds->count() === 1 ? (int) $activeHubIds->first() : null;
    }
}
