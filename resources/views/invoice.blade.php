<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Invoice {{ $order->order_number }}</title>
<style>
body{font-family:DejaVu Sans,Arial,sans-serif;color:#222;font-size:12px}
.head{border-bottom:2px solid #8065ff;padding-bottom:10px;margin-bottom:16px}
.shop{font-size:22px;font-weight:bold;color:#5b43e0}.right{text-align:right}
table{width:100%;border-collapse:collapse}th{background:#f1f1f8;text-align:left;padding:8px}td{padding:8px;border-bottom:1px solid #eee}
.num{text-align:right}.tot td{border:0;padding:4px 8px}.grand td{font-size:14px;font-weight:bold;border-top:2px solid #333}
.foot{margin-top:30px;text-align:center;color:#777}
</style></head><body>
<table class="head"><tr><td><div class="shop">{{ config('shop.name') }}</div>Tax Invoice</td>
<td class="right"><b>{{ $order->order_number }}</b><br>{{ $order->created_at->format('d M Y') }}<br>Payment: {{ $order->payment_label }} ({{ $order->payment_status_label }})</td></tr></table>
<p><b>Billed / shipped to</b><br>{{ $order->customer_name ?: optional($order->user)->name }}<br>{{ $order->shipping_address }}<br>{{ $order->city }} {{ $order->state }} {{ $order->postal_code }}<br>{{ $order->customer_phone }} {{ $order->customer_email }}</p>
<table><thead><tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr></thead><tbody>
@forelse($order->items as $i)
<tr><td>{{ $i->product_name }}</td><td class="num">Rs. {{ number_format($i->unit_price, 2) }}</td><td class="num">{{ $i->quantity }}</td><td class="num">Rs. {{ number_format($i->line_total, 2) }}</td></tr>
@empty
<tr><td colspan="4">Order placed before itemised invoices were introduced.</td></tr>
@endforelse</tbody></table>
<table class="tot" style="width:50%;margin-left:50%;margin-top:12px">
<tr><td>Subtotal</td><td class="num">Rs. {{ number_format($order->subtotal, 2) }}</td></tr>
<tr><td>Discount</td><td class="num">- Rs. {{ number_format($order->discount_total, 2) }}</td></tr>
<tr><td>Shipping</td><td class="num">Rs. {{ number_format($order->shipping_amount, 2) }}</td></tr>
<tr class="grand"><td>Total</td><td class="num">Rs. {{ number_format($order->total, 2) }}</td></tr></table>
<div class="foot">Thank you for shopping with {{ config('shop.name') }}!</div>
</body></html>
