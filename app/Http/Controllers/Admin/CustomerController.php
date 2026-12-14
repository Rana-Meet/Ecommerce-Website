<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $term = trim((string) $request->query('q'));

        $customers = User::withCount('orders')
            ->withSum(['orders as spent' => function ($q) {
                $q->where('payment_status', 'paid')->where('status', '!=', 'cancelled');
            }], 'total')
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($q) use ($term) {
                    $q->where('name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhere('phone', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(User $customer)
    {
        $orders = $customer->orders()->withCount('items')->latest()->paginate(10);
        $address = $customer->addresses()->where('is_default', true)->latest('id')->first();

        return view('admin.customers.show', compact('customer', 'orders', 'address'));
    }

    public function toggle(User $customer)
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        return back()->with('success', $customer->name.' is now '.($customer->is_active ? 'active' : 'deactivated').'.');
    }
}
