<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    /** @var CartService */
    protected $cart;

    public function __construct(CartService $cart)
    {
        $this->cart = $cart;
    }

    public function index()
    {
        $this->cart->prune();

        $lines = $this->cart->lines();
        $totals = $this->cart->totals($lines);

        return view('cart.index', compact('lines', 'totals'));
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:'.config('shop.max_qty_per_item')]]);

        $result = $this->cart->add($product->id, (int) ($data['quantity'] ?? 1));

        return $this->respond($request, $result, redirect()->back());
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:999']]);

        $result = $this->cart->setQuantity($product->id, (int) $data['quantity']);

        return $this->respond($request, $result, redirect()->route('cart.index'));
    }

    public function remove(Request $request, Product $product)
    {
        $this->cart->remove($product->id);

        return $this->respond($request, ['ok' => true, 'message' => 'Item removed from your cart.', 'quantity' => 0], redirect()->route('cart.index'));
    }

    protected function respond(Request $request, array $result, $redirect)
    {
        if ($request->expectsJson()) {
            $lines = $this->cart->lines();
            $totals = $this->cart->totals($lines);

            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
                'quantity' => $result['quantity'],
                'count' => $totals['items'],
                'totals' => $totals,
                'lines' => $lines->map(function ($l) {
                    return [
                        'id' => $l->product->id,
                        'quantity' => $l->quantity,
                        'line_total' => $l->line_total,
                        'line_mrp' => $l->line_mrp,
                    ];
                })->values(),
            ]);
        }

        return $redirect->with($result['ok'] ? 'success' : 'warning', $result['message']);
    }
}
