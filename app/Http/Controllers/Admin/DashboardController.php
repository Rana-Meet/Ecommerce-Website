<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public const LOW_STOCK = 5;

    public function index()
    {
        $stats = [
            'products' => Product::count(),
            'customers' => User::count(),
            'orders' => Order::count(),
            // Revenue = money actually received (online paid, or COD delivered)
            'revenue' => (float) Order::where('payment_status', 'paid')->where('status', '!=', 'cancelled')->sum('total'),
            'pending' => Order::where('status', 'pending')->count(),
            'delivered' => Order::where('status', 'delivered')->count(),
            'low_stock' => Product::where('stock', '<=', self::LOW_STOCK)->count(),
        ];

        $lowStock = Product::where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->take(6)->get();
        $recentOrders = Order::with('user')->latest()->take(8)->get();

        // Sales overview: booked sales (non-cancelled orders) for the last 14 days
        $days = 14;
        $from = Carbon::today()->subDays($days - 1);
        $rows = Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', $from)
            ->get(['total', 'created_at'])
            ->groupBy(function ($o) {
                return $o->created_at->format('Y-m-d');
            });

        $chart = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $from->copy()->addDays($i);
            $key = $d->format('Y-m-d');
            $chart[] = [
                'label' => $d->format('d M'),
                'total' => round((float) optional($rows->get($key))->sum('total'), 2),
                'orders' => optional($rows->get($key))->count() ?? 0,
            ];
        }

        return view('admin.dashboard', compact('stats', 'lowStock', 'recentOrders', 'chart'));
    }
}
