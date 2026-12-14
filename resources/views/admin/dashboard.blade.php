@extends('layouts.admin')
@section('title', 'Dashboard')
@section('content')
<div class="admin-top"><h1>Dashboard</h1><span class="muted">{{ now()->format('l, d M Y') }}</span></div>

<div class="stats">
    <div class="card stat"><span class="ic">📦</span><div class="lbl">Total products</div><div class="val">{{ number_format($stats['products']) }}</div></div>
    <div class="card stat"><span class="ic">👥</span><div class="lbl">Customers</div><div class="val">{{ number_format($stats['customers']) }}</div></div>
    <div class="card stat"><span class="ic">🧾</span><div class="lbl">Total orders</div><div class="val">{{ number_format($stats['orders']) }}</div></div>
    <div class="card stat good"><span class="ic">💰</span><div class="lbl">Revenue (paid)</div><div class="val">₹{{ number_format($stats['revenue'], 0) }}</div></div>
    <div class="card stat warn"><span class="ic">⏳</span><div class="lbl">Pending orders</div><div class="val">{{ $stats['pending'] }}</div></div>
    <div class="card stat good"><span class="ic">✅</span><div class="lbl">Delivered</div><div class="val">{{ $stats['delivered'] }}</div></div>
    <div class="card stat {{ $stats['low_stock'] ? 'warn' : '' }}"><span class="ic">⚠️</span><div class="lbl">Low stock (≤{{ \App\Http\Controllers\Admin\DashboardController::LOW_STOCK }})</div><div class="val">{{ $stats['low_stock'] }}</div></div>
</div>

<div class="panels">
    <div class="card chart-box"><div class="flex between items-center mb-2"><h3>Sales overview</h3><span class="muted" style="font-size:12px">Last 14 days · booked sales, cancelled orders excluded</span></div>
        <canvas id="salesChart" height="280"></canvas></div>
    <div class="card"><h3 class="mb-2">Low-stock products</h3>
        @forelse($lowStock as $p)
            <div class="flex between items-center" style="padding:8px 0;border-bottom:1px solid var(--line)"><a class="link" href="{{ route('admin.products.edit', $p) }}">{{ \Illuminate\Support\Str::limit($p->name, 26) }}</a>
                <span class="badge {{ $p->stock == 0 ? 'badge-bad' : 'badge-warn' }}">{{ $p->stock }} left</span></div>
        @empty<p class="muted">All products are well stocked 🎉</p>@endforelse
    </div>
</div>

<div class="card"><div class="flex between items-center mb-2"><h3>Recent orders</h3><a class="link-more" href="{{ route('admin.orders.index') }}">View all →</a></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th class="num">Total</th><th>Status</th><th>Payment</th></tr></thead><tbody>
    @forelse($recentOrders as $o)
        <tr><td><a class="link" href="{{ route('admin.orders.show', $o) }}">{{ $o->order_number }}</a></td><td>{{ $o->display_name }}</td><td>{{ $o->created_at->format('d M, h:i A') }}</td>
            <td class="num">₹{{ number_format($o->total, 2) }}</td><td>@include('partials.status-badge', ['status' => $o->status])</td><td>@include('partials.pay-badge', ['order' => $o])</td></tr>
    @empty<tr><td colspan="6" class="muted text-center">No orders yet.</td></tr>@endforelse
    </tbody></table></div></div>
@endsection

@push('scripts')
<script>
(function () {
    var data = @json($chart), cv = document.getElementById('salesChart'); if (!cv) return;
    function draw() {
        var dpr = window.devicePixelRatio || 1, w = cv.clientWidth, h = 280; cv.width = w * dpr; cv.height = h * dpr;
        var c = cv.getContext('2d'); c.scale(dpr, dpr); c.clearRect(0, 0, w, h);
        var pad = { l: 56, r: 14, t: 14, b: 34 }, iw = w - pad.l - pad.r, ih = h - pad.t - pad.b;
        var max = Math.max.apply(null, data.map(function (d) { return d.total; })) || 1;
        var step = Math.pow(10, Math.floor(Math.log10(max))); max = Math.ceil(max / step) * step;
        c.font = '11px DM Sans, sans-serif'; c.fillStyle = '#9baac1'; c.strokeStyle = '#ffffff14'; c.textAlign = 'right';
        for (var i = 0; i <= 4; i++) { var y = pad.t + ih - (ih * i / 4); c.beginPath(); c.moveTo(pad.l, y); c.lineTo(w - pad.r, y); c.stroke(); c.fillText('₹' + Math.round(max * i / 4).toLocaleString('en-IN'), pad.l - 8, y + 4); }
        var bw = iw / data.length, pts = [];
        var g = c.createLinearGradient(0, pad.t, 0, pad.t + ih); g.addColorStop(0, '#8065ff'); g.addColorStop(1, '#458cff55');
        data.forEach(function (d, i) {
            var bh = ih * d.total / max, x = pad.l + i * bw + bw * .18, y = pad.t + ih - bh;
            c.fillStyle = g; c.beginPath(); if (c.roundRect) c.roundRect(x, y, bw * .64, bh, 5); else c.rect(x, y, bw * .64, bh); c.fill();
            if (i % 2 === 0) { c.fillStyle = '#9baac1'; c.textAlign = 'center'; c.fillText(d.label, x + bw * .32, h - 12); }
            pts.push({ x: x, y: y, w: bw * .64, d: d });
        });
        cv._pts = pts;
    }
    draw(); window.addEventListener('resize', draw);
    var tip = document.createElement('div'); tip.className = 'toast'; tip.style.cssText = 'position:fixed;display:none;pointer-events:none;z-index:9';
    document.body.appendChild(tip);
    cv.addEventListener('mousemove', function (e) {
        var r = cv.getBoundingClientRect(), x = e.clientX - r.left, hit = (cv._pts || []).filter(function (p) { return x >= p.x && x <= p.x + p.w; })[0];
        if (hit) { tip.style.display = 'block'; tip.style.left = e.clientX + 14 + 'px'; tip.style.top = e.clientY + 14 + 'px'; tip.textContent = hit.d.label + ': ₹' + hit.d.total.toLocaleString('en-IN') + ' (' + hit.d.orders + ' orders)'; } else tip.style.display = 'none';
    });
    cv.addEventListener('mouseleave', function () { tip.style.display = 'none'; });
})();
</script>
@endpush
