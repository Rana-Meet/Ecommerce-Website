@php $cls = ['paid'=>'badge-ok','pending'=>'badge-warn','failed'=>'badge-bad','refund_pending'=>'badge-warn','refunded'=>'badge-info','cancelled'=>'badge-bad'][$order->payment_status] ?? ''; @endphp
<span class="badge {{ $cls }}">{{ $order->payment_label }} · {{ $order->payment_status_label }}</span>
