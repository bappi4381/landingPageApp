<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;

class ReleaseStaleOrders extends Command
{
    protected $signature = 'orders:release-stale {--hours=48 : Cancel unpaid online-payment orders older than this}';

    protected $description = 'Cancel unpaid bKash/Nagad/SSL/Rocket orders so their reserved stock goes back on sale';

    public function handle(): int
    {
        $count = 0;
        Order::where('status', 'pending')
            ->where('stock_deducted', true)
            ->whereNotIn('payment_method', ['cod', 'manual'])
            ->where('created_at', '<', now()->subHours((int) $this->option('hours')))
            ->each(function (Order $order) use (&$count) {
                $order->transitionTo('cancelled');
                $count++;
            });

        $this->info("{$count} stale order(s) cancelled, stock released.");

        return self::SUCCESS;
    }
}
