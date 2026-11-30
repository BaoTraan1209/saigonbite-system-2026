<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
class DeliveryController extends Controller {
    public function index() { return response()->json(Delivery::with('order')->latest()->get()); }
    public function updateStatus(Request $request, Delivery $delivery) {
        $data=$request->validate(['status'=>'required|in:assigned,picked_up,delivered,failed','shipper_name'=>'nullable|string|max:150','shipper_phone'=>'nullable|string|max:30','cod_amount'=>'nullable|numeric|min:0','failure_reason'=>'nullable|string']);
        $allowed=['waiting'=>['assigned'],'assigned'=>['picked_up'],'picked_up'=>['delivered','failed']];
        if (!in_array($data['status'],$allowed[$delivery->status] ?? [],true)) throw ValidationException::withMessages(['status'=>'Invalid delivery status transition.']);
        
        $order = $delivery->order;

        if ($data['status'] === 'delivered'
            && $order->payment_method === 'cash') {

            $payment = $order->payment;

            if (!$payment) {
                throw ValidationException::withMessages([
                    'payment' => 'Payment not found.'
                ]);
            }

            if ($payment->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => 'Payment must be pending.'
                ]);
            }

            if (!isset($data['cod_amount']) ||
                round((float) $data['cod_amount'], 2) !==
                round((float) $payment->amount, 2)) {

                throw ValidationException::withMessages([
                    'cod_amount' => 'Incorrect COD amount.'
                ]);
            }
        }

        if ($data['status'] === 'failed'
            && trim($data['failure_reason'] ?? '') === '') {

            throw ValidationException::withMessages([
                'failure_reason' => 'Failure reason is required.'
            ]);
        }
        DB::transaction(function () use ($delivery, $data, $order) {
            $delivery->fill(
                collect($data)->except('status')->all()
            );

            switch ($data['status']) {

                case 'assigned':
                    $delivery->status = 'assigned';
                    break;

                case 'picked_up':
                    $delivery->confirmPickup();
                    break;

                case 'delivered':
                    $delivery->markDelivered();
                    break;

                case 'failed':
                    $delivery->reportFailure(
                        $data['failure_reason'] ?? ''
                    );
                    break;
            }

            $delivery->save();

        if ($data['status']==='picked_up') $delivery->order()->update(['status'=>'delivering']);
        
        if ($data['status'] === 'delivered') {$order->markDelivered();$order->save();
            if ($order->payment_method === 'cash') {
                $payment = $order->payment;
                $payment->confirmCashCollection();
                $payment->save();
            }
        }

        if ($data['status']==='failed') {
            $order->markDeliveryFailed();
            $order->save();
            }
        });
        return response()->json($delivery->refresh()->load('order'));
    }
}



