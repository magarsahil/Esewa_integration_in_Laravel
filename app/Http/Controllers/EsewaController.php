<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\EsewaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EsewaController extends Controller
{
    public function initiate(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $transactionUuid = $order->id.'-'.now()->format('YmdHis');

        $data = [
            'amount' => $order->subtotal,
            'tax_amount' => 0,
            'product_service_charge' => 0,
            'product_delivery_charge' => 0,
            'total_amount' => $order->total,
            'transaction_uuid' => $transactionUuid,
            'product_code' => config('services.esewa.merchant_code'),
            'success_url' => route('esewa.success'),
            'failure_url' => route('esewa.failure'),
            'signed_field_names' => 'total_amount,transaction_uuid,product_code',
        ];

        $data['signature'] = EsewaService::generateSignature([
            'total_amount' => $data['total_amount'],
            'transaction_uuid' => $data['transaction_uuid'],
            'product_code' => $data['product_code'],
        ], config('services.esewa.secret'));

        $order->update([
            'transaction_uuid' => $transactionUuid,
            'payment_method' => 'esewa',
        ]);

        return view('payment.esewa-redirect', [
            'formUrl' => config('services.esewa.form_url'),
            'fields' => $data,
        ]);
    }

    public function success(Request $request)
    {
        $decoded = json_decode(base64_decode($request->query('data')), true);

        if (! $decoded || $decoded['status'] !== 'COMPLETE') {
            return redirect('/')->with('error', 'Payment not completed.');
        }

        $signatureFields = collect($decoded)->only([
            'transaction_code', 'status', 'total_amount',
            'transaction_uuid', 'product_code', 'signed_field_names',
        ])->toArray();

        $expected = EsewaService::generateSignature($signatureFields, config('services.esewa.secret'));

        if (! hash_equals($expected, $decoded['signature'])) {
            abort(403, 'Signature mismatch.');
        }

        $order = Order::where('transaction_uuid', $decoded['transaction_uuid'])->firstOrFail();

        $statusCheck = Http::get(config('services.esewa.status_url'), [
            'product_code' => config('services.esewa.merchant_code'),
            'total_amount' => $decoded['total_amount'],
            'transaction_uuid' => $decoded['transaction_uuid'],
        ]);

        if ($statusCheck->json('status') !== 'COMPLETE') {
            abort(403, 'Could not verify payment with eSewa.');
        }

        $order->update([
            'payment_status' => 'paid',
            'transaction_code' => $decoded['transaction_code'],
        ]);

        return redirect('/')->with('success', 'Payment successful! Order #'.$order->id);
    }

    public function failure(Request $request)
    {
        if ($orderId = session('pending_order_id')) {
            Order::where('id', $orderId)->update(['payment_status' => 'failed']);
        }

        return redirect('/')->with('error', 'Payment was cancelled or failed.');
    }
}
