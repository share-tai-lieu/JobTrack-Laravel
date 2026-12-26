<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\PaymentOrder;
use App\Services\DemoBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $owner = $request->user()->id;

        return view('billing.index', [
            'orders' => PaymentOrder::where('user_id', $owner)->latest()->orderByDesc('id')->paginate(20),
            'membership' => Membership::find($owner),
        ]);
    }

    public function store(Request $request, DemoBilling $billing)
    {
        $input = $request->validate(['request_key' => 'required|uuid']);

        return to_route('orders.show', $billing->create($request->user(), $input['request_key']));
    }

    public function show(Request $request, string $order)
    {
        return view('billing.show', [
            'order' => PaymentOrder::where('user_id', $request->user()->id)->findOrFail($order),
            'membership' => Membership::find($request->user()->id),
        ]);
    }

    public function cancel(Request $request, string $order)
    {
        DB::transaction(function () use ($request, $order) {
            $record = PaymentOrder::where(['user_id' => $request->user()->id, 'provider' => 'demo'])->lockForUpdate()->findOrFail($order);
            if ($record->effectiveStatus() === 'pending') {
                $record->update(['status' => 'cancelled']);
            }
        });

        return to_route('orders.show', $order);
    }

    public function simulate(Request $request, string $order, DemoBilling $billing)
    {
        $scenario = $request->validate(['scenario' => 'required|in:valid,mismatch'])['scenario'];
        $record = PaymentOrder::where(['user_id' => $request->user()->id, 'provider' => 'demo'])->findOrFail($order);
        $billing->receive($record->transfer_code, 'event-'.$order, 'demo-'.$order,
            $record->amount - ($scenario === 'mismatch' ? 1000 : 0), $record->currency);

        return to_route('orders.show', $order);
    }
}
