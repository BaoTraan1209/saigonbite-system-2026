<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    public function __construct(private HubService $hubs) {}

    public function getDeliveries(User $user): Collection
    {
        $query = Delivery::with('order.hub');

        if ($user->role === 'delivery') {
            $query->where(function ($deliveries) use ($user): void {
                $deliveries->where('shipper_user_id', $user->id)
                    ->orWhere(function ($available): void {
                        $available->where('status', 'waiting')
                            ->whereHas('order', fn ($orders) => $orders->where('status', 'ready'));
                    });
            });
        }

        $deliveries = $query->latest()->get();

        if ($user->role === 'delivery') {
            $deliveries->each(function (Delivery $delivery): void {
                if ($delivery->status === 'waiting' && $delivery->shipper_user_id === null) {
                    $delivery->order?->makeHidden([
                        'customer_name',
                        'customer_phone',
                        'delivery_address',
                        'customer_id',
                        'customer_address_id',
                        'notes',
                    ]);
                }
            });
        }

        return $deliveries;
    }

    public function getDelivery(Delivery $delivery, User $user): Delivery
    {
        $delivery->load('order.hub');

        if (
            $user->role === 'delivery'
            && (int) $delivery->shipper_user_id !== (int) $user->id
            && ($delivery->status !== 'waiting' || $delivery->order?->status !== 'ready')
        ) {
            abort(404);
        }

        if ($user->role === 'delivery' && (int) $delivery->shipper_user_id !== (int) $user->id) {
            $delivery->order?->makeHidden([
                'customer_name',
                'customer_phone',
                'delivery_address',
                'customer_id',
                'customer_address_id',
                'notes',
            ]);
        }

        return $delivery;
    }

    public function updateStatus(Delivery $delivery, array $data, User $user): Delivery
    {
        return DB::transaction(function () use ($delivery, $data, $user): Delivery {
            $delivery = Delivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            $order = $delivery->order()->lockForUpdate()->firstOrFail();
            abort_if(
                $user->role === 'delivery'
                && (int) $delivery->shipper_user_id !== (int) $user->id
                && ($data['status'] !== 'assigned' || $delivery->status !== 'waiting'),
                404
            );
            $allowed = [
                'waiting' => ['assigned'],
                'assigned' => ['picked_up'],
                'picked_up' => ['delivered', 'failed'],
            ];

            if (! in_array($data['status'], $allowed[$delivery->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid delivery status transition.']);
            }

            if ($data['status'] === 'assigned' && $order->status !== 'ready') {
                throw ValidationException::withMessages(['status' => 'Only ready orders can be assigned for delivery.']);
            }
            if ($data['status'] === 'picked_up' && $order->status !== 'ready') {
                throw ValidationException::withMessages(['status' => 'Only ready orders can be picked up.']);
            }

            if ($data['status'] === 'assigned' && $user->role === 'delivery') {
                $delivery->shipper_user_id = $user->id;
            }
            if (array_key_exists('shipper_user_id', $data) && $user->role === 'admin') {
                $delivery->shipper_user_id = $data['shipper_user_id'] === null
                    ? null
                    : (int) $data['shipper_user_id'];
            }

            $isCash = in_array(strtolower((string) $order->payment_method), ['cash', 'cod', 'cash_on_delivery'], true);
            $collected = $data['cash_collected'] ?? $data['cod_amount'] ?? null;
            if ($data['status'] === 'delivered' && $isCash) {
                if ($collected === null) {
                    throw ValidationException::withMessages(['cash_collected' => 'The collected COD amount is required.']);
                }
                $payment = $order->payment;
                if (! $payment || $payment->payment_method !== 'cash' || $payment->payment_status === 'paid') {
                    throw ValidationException::withMessages(['cash_collected' => 'A pending cash payment record is required.']);
                }
                $expected = (float) $payment->amount;
                if (round((float) $collected, 2) !== round($expected, 2)) {
                    throw ValidationException::withMessages(['cash_collected' => 'The collected COD amount must match the order total.']);
                }
            }

            $delivery->fill(array_intersect_key($data, array_flip([
                'shipper_name', 'shipper_phone', 'cod_amount', 'cash_collected', 'failure_reason',
            ])));

            switch ($data['status']) {
                case 'assigned':
                    $delivery->status = 'assigned';
                    break;
                case 'picked_up':
                    $delivery->confirmPickup();
                    $order->update(['status' => 'delivering']);
                    break;
                case 'delivered':
                    $delivery->markDelivered();
                    $order->markDelivered();
                    if ($isCash) {
                        $payment = $order->payment;
                        $payment->confirmCashCollection();
                        $payment->save();
                        $order->update(['payment_status' => 'paid']);
                        $delivery->cash_collected = $collected;
                    }
                    $order->save();
                    break;
                case 'failed':
                    $delivery->reportFailure($data['failure_reason'] ?? '');
                    $order->markDeliveryFailed();
                    $order->save();
                    break;
            }

            $delivery->save();
            if (in_array($data['status'], ['delivered', 'failed'], true)) {
                $this->hubs->suspendIfDrained((int) $order->hub_id);
            }
            return $delivery->refresh()->load('order');
        });
    }
}
