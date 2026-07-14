<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\EsewaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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

        Log::info('Initiating eSewa payment', [
            'order_id' => $order->id,
            'transaction_uuid' => $transactionUuid,
            'amount' => $data['amount'],
            'total_amount' => $data['total_amount'],
        ]);

        $order->update([
            'transaction_uuid' => $transactionUuid,
            'payment_method' => 'esewa',
        ]);

        session(['pending_order_id' => $order->id]);

        return view('payment.esewa-redirect', [
            'formUrl' => config('services.esewa.form_url'),
            'fields' => $data,
        ]);
    }

    public function success(Request $request)
    {
        // Fix: base64 + gets URL-decoded to space, corrupting the data
        $rawData = strtr((string) $request->query('data'), ' ', '+');
        $decoded = json_decode(base64_decode($rawData, true), true);

        if (! $decoded || ($decoded['status'] ?? null) !== 'COMPLETE') {
            return redirect('/')->with('error', 'Payment not completed.');
        }

        // Fix: use the response's signed_field_names to determine field order
        $fieldNames = explode(',', $decoded['signed_field_names']);
        $messageParts = [];
        foreach ($fieldNames as $fieldName) {
            $value = $decoded[$fieldName] ?? '';
            $messageParts[] = "{$fieldName}={$value}";
        }
        $message = implode(',', $messageParts);

        $expected = base64_encode(
            hash_hmac('sha256', $message, config('services.esewa.secret'), true)
        );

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

    public function failure()
    {
        $orderId = session('pending_order_id');

        if ($orderId) {
            $order = Order::find($orderId);

            Log::warning('eSewa payment failed', [
                'order_id' => $orderId,
                'reason' => 'User cancelled or payment declined by eSewa',
            ]);

            $order->update(['payment_status' => 'failed']);
            session()->forget('pending_order_id');

            dd([
                'order_id' => $order->id,
                'product_name' => $order->product_name,
                'subtotal' => $order->subtotal,
                'total' => $order->total,
                'payment_method' => $order->payment_method,
                'payment_status' => $order->payment_status,
                'transaction_uuid' => $order->transaction_uuid,
                'transaction_code' => $order->transaction_code,
                'session_pending_order_id' => $orderId,
            ]);
            // return redirect('/')->with('error', 'Payment failed or cancelled. Order #');
        }

        dd('No pending order found in session.');
    }
}
