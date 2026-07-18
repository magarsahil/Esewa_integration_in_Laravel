<!DOCTYPE html>
<html>
<head><title>Checkout</title></head>
<body>
    @if (session('success')) <p style="color:green">{{ session('success') }}</p> @endif
    @if (session('error')) <p style="color:red">{{ session('error') }}</p> @endif

    <h2>{{ $order->product_name }} — Rs. {{ $order->total }}</h2>

    <form method="POST" action="{{ route('esewa.initiate') }}">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">
        <button type="submit">Pay with eSewa</button>
    </form>
     <form method="POST" action="{{ route('khalti.initiate') }}">
        @csrf
        <input type="hidden" name="order_id" value="{{ $order->id }}">
        <button type="submit">Pay with Khalti</button>
    </form>
</body>
</html>