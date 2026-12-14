<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** A customer can only see / act on their own orders. */
    public function view(User $user, Order $order): bool
    {
        return $order->user_id !== null && (int) $order->user_id === (int) $user->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }

    public function pay(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }
}
