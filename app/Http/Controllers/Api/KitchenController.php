<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Services\KitchenService;

class KitchenController extends Controller
{
    public function __construct(private KitchenService $service) {}

    public function index(Request $request)
    {
        return response()->json($this->service->getOrders($request->user()));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $status = $request->validate([
            'status' => 'required|in:accepted,preparing,ready,rejected',
        ])['status'];
        return response()->json($this->service->updateOrderStatus($order, $status, $request->user()));
    }
}
