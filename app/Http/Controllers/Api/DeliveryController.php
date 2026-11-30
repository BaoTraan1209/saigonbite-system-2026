<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryController extends Controller
{
    public function index()
    {
        return response()->json(
            Delivery::with('order.hub')
                ->whereIn('status', ['waiting', 'assigned', 'picked_up'])
                ->latest()
                ->get()
        );
    }

    public function updateStatus(Request $request, Delivery $delivery)
    {
        $data = $request->validate([
            'status' => 'required|in:assigned,picked_up,delivered,failed',
            'shipper_name' => 'sometimes|nullable|string|max:150',
            'shipper_phone' => 'sometimes|nullable|string|max:30',
            'cod_amount' => 'sometimes|nullable|numeric|min:0',
            'cash_collected' => 'sometimes|nullable|numeric|min:0',
            'failure_reason' => 'required_if:status,failed|nullable|string',
        ]);

        $updated = DB::transaction(function () use ($delivery, $data) {
            $delivery = Delivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();
            $order = $delivery->order()->lockForUpdate()->firstOrFail();
            $allowed = [
                'waiting' => ['assigned', 'picked_up'],
                'assigned' => ['picked_up'],
                'picked_up' => ['delivered', 'failed'],
            ];

            if (! in_array($data['status'], $allowed[$delivery->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Invalid delivery status transition.',
                ]);
            }

            $isCash = in_array(strtolower((string) $order->payment_method), ['cash', 'cod'], true);
            if ($data['status'] === 'delivered' && $isCash) {
                $payment = $order->payment;
                $collected = $data['cash_collected'] ?? $data['cod_amount'] ?? null;
                if ($payment && $collected === null) {
                    throw ValidationException::withMessages([
                        'cash_collected' => 'The collected COD amount is required.',
                    ]);
                }
                $expected = (float) ($payment?->amount ?? $order->total_amount);
                if ($collected !== null && round((float) $collected, 2) !== round($expected, 2)) {
                    throw ValidationException::withMessages([
                        'cash_collected' => 'The collected COD amount must match the order total.',
                    ]);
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
                    if ($isCash && $order->payment) {
                        $order->payment->confirmCashCollection();
                        $order->payment->save();
                        $order->update(['payment_status' => 'paid']);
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

            return $delivery;
        });

        return response()->json($updated->refresh()->load('order'));
    }
}
