<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ReleaseUnpaidOrders extends Command
{
    protected $signature = 'orders:release-unpaid';

    protected $description = 'Cancel abandoned online-payment orders and put their stock back';

    public function handle(OrderService $orders)
    {
        $minutes = (int) config('shop.unpaid_order_minutes');
        $count = $orders->releaseStaleUnpaidOrders($minutes);

        $this->info("Released {$count} unpaid order(s) older than {$minutes} minutes.");

        return 0;
    }
}
