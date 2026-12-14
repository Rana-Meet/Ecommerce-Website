<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Cart storage:
 *  - guests      -> session key "cart"  [product_id => quantity]
 *  - customers   -> `carts` table (one row per user + product)
 * After login/registration the guest cart is merged into the database cart.
 */
class CartService
{
    public const SESSION_KEY = 'cart';

    protected function user(): ?User
    {
        return Auth::guard('web')->user();
    }

    /** @return array<int|string,int> product_id => quantity */
    public function raw(): array
    {
        if ($user = $this->user()) {
            return Cart::where('user_id', $user->id)->pluck('quantity', 'product_id')->all();
        }

        return (array) session(self::SESSION_KEY, []);
    }

    protected function store(int $productId, int $quantity): void
    {
        if ($user = $this->user()) {
            if ($quantity <= 0) {
                Cart::where('user_id', $user->id)->where('product_id', $productId)->delete();
            } else {
                Cart::updateOrCreate(
                    ['user_id' => $user->id, 'product_id' => $productId],
                    ['quantity' => $quantity]
                );
            }

            return;
        }

        $cart = (array) session(self::SESSION_KEY, []);
        if ($quantity <= 0) {
            unset($cart[$productId]);
        } else {
            $cart[$productId] = $quantity;
        }
        session([self::SESSION_KEY => $cart]);
    }

    /**
     * Turn raw [id => qty] into priced lines. Prices ALWAYS come from the database.
     * Inactive / deleted products are skipped.
     */
    public function buildLines(array $raw, Collection $products): Collection
    {
        $lines = collect();

        foreach ($raw as $productId => $qty) {
            $product = $products->get((int) $productId);
            if (! $product || ! $product->is_active) {
                continue;
            }

            $qty = max(1, (int) $qty);
            $unit = $product->final_price;
            $mrp = round((float) $product->price, 2);

            $lines->push((object) [
                'product' => $product,
                'quantity' => $qty,
                'unit_price' => $unit,
                'mrp' => $mrp,
                'line_total' => round($unit * $qty, 2),
                'line_mrp' => round($mrp * $qty, 2),
                'available' => (int) $product->stock,
                'is_available' => $product->stock >= $qty && $product->stock > 0,
            ]);
        }

        return $lines;
    }

    public function lines(): Collection
    {
        $raw = $this->raw();
        if (! $raw) {
            return collect();
        }

        $products = Product::with('category')->whereIn('id', array_keys($raw))->get()->keyBy('id');

        return $this->buildLines($raw, $products);
    }

    public function totals(Collection $lines): array
    {
        $subtotal = round($lines->sum('line_mrp'), 2);
        $payable = round($lines->sum('line_total'), 2);
        $discount = round($subtotal - $payable, 2);

        $shipping = 0.0;
        if ($payable > 0 && $payable < config('shop.free_shipping_threshold')) {
            $shipping = round((float) config('shop.shipping_fee'), 2);
        }

        return [
            'items' => (int) $lines->sum('quantity'),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => round($payable + $shipping, 2),
            'free_shipping_left' => ($payable > 0 && $shipping > 0)
                ? round(config('shop.free_shipping_threshold') - $payable, 2)
                : 0,
        ];
    }

    public function count(): int
    {
        return (int) $this->lines()->sum('quantity');
    }

    /** Remove entries for products that were deleted or deactivated. */
    public function prune(): void
    {
        $raw = $this->raw();
        if (! $raw) {
            return;
        }

        $valid = Product::whereIn('id', array_keys($raw))->where('is_active', true)->pluck('id')->all();

        foreach (array_keys($raw) as $id) {
            if (! in_array((int) $id, $valid, true)) {
                $this->store((int) $id, 0);
            }
        }
    }

    // ----------------------------------------------------------------- actions

    /** @return array{ok:bool,message:string,quantity:int} */
    public function add(int $productId, int $quantity = 1): array
    {
        $product = Product::active()->find($productId);
        if (! $product) {
            return ['ok' => false, 'message' => 'This product is not available.', 'quantity' => 0];
        }

        if ($product->stock < 1) {
            return ['ok' => false, 'message' => $product->name.' is out of stock.', 'quantity' => 0];
        }

        $current = (int) ($this->raw()[$productId] ?? 0);
        $max = min((int) $product->stock, (int) config('shop.max_qty_per_item'));
        $wanted = $current + max(1, $quantity);

        if ($wanted > $max) {
            $this->store($productId, $max);

            return [
                'ok' => false,
                'message' => 'Only '.$max.' unit(s) of '.$product->name.' can be purchased. Quantity set to '.$max.'.',
                'quantity' => $max,
            ];
        }

        $this->store($productId, $wanted);

        return ['ok' => true, 'message' => $product->name.' added to your cart.', 'quantity' => $wanted];
    }

    /** @return array{ok:bool,message:string,quantity:int} */
    public function setQuantity(int $productId, int $quantity): array
    {
        if (! array_key_exists($productId, $this->raw())) {
            return ['ok' => false, 'message' => 'Item is not in your cart.', 'quantity' => 0];
        }

        if ($quantity <= 0) {
            $this->store($productId, 0);

            return ['ok' => true, 'message' => 'Item removed.', 'quantity' => 0];
        }

        $product = Product::active()->find($productId);
        if (! $product || $product->stock < 1) {
            $this->store($productId, 0);

            return ['ok' => false, 'message' => 'This item is no longer available and was removed.', 'quantity' => 0];
        }

        $max = min((int) $product->stock, (int) config('shop.max_qty_per_item'));
        if ($quantity > $max) {
            $this->store($productId, $max);

            return ['ok' => false, 'message' => 'Only '.$max.' unit(s) available.', 'quantity' => $max];
        }

        $this->store($productId, $quantity);

        return ['ok' => true, 'message' => 'Cart updated.', 'quantity' => $quantity];
    }

    public function remove(int $productId): void
    {
        $this->store($productId, 0);
    }

    public function clear(): void
    {
        if ($user = $this->user()) {
            Cart::where('user_id', $user->id)->delete();
        }

        session()->forget(self::SESSION_KEY);
    }

    /** Move the guest (session) cart into the customer's database cart after login. */
    public function mergeGuestCart(User $user): void
    {
        $guest = (array) session(self::SESSION_KEY, []);
        if (! $guest) {
            return;
        }

        $products = Product::active()->whereIn('id', array_keys($guest))->get()->keyBy('id');

        foreach ($guest as $productId => $qty) {
            $product = $products->get((int) $productId);
            if (! $product || $product->stock < 1) {
                continue;
            }

            $existing = Cart::where('user_id', $user->id)->where('product_id', $product->id)->value('quantity') ?? 0;
            $max = min((int) $product->stock, (int) config('shop.max_qty_per_item'));
            $merged = min($max, (int) $existing + max(1, (int) $qty));

            Cart::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $product->id],
                ['quantity' => $merged]
            );
        }

        session()->forget(self::SESSION_KEY);
    }
}
