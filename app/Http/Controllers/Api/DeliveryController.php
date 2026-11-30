<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\Request;
use App\Services\DeliveryService;

class DeliveryController extends Controller
{
    public function __construct(private DeliveryService $service) {}

    public function index(Request $request)
    {
        return response()->json($this->service->getDeliveries($request->user()));
    }

    public function show(Request $request, Delivery $delivery)
    {
        return response()->json($this->service->getDelivery($delivery, $request->user()));
    }

    public function updateStatus(Request $request, Delivery $delivery)
    {
        $data = $request->validate([
            'status' => 'required|in:assigned,picked_up,delivered,failed',
            'shipper_name' => 'sometimes|nullable|string|max:150',
            'shipper_phone' => 'sometimes|nullable|string|max:30',
            'cod_amount' => 'sometimes|nullable|numeric|min:0',
            'cash_collected' => 'sometimes|nullable|numeric|min:0',
            'shipper_user_id' => 'sometimes|nullable|integer|exists:users,id',
            'failure_reason' => 'required_if:status,failed|nullable|string',
        ]);

        if (isset($data['shipper_user_id']) && $request->user()->role !== 'admin') {
            abort(403);
        }

        return response()->json($this->service->updateStatus($delivery, $data, $request->user()));
    }
}
