<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RefundService
{
    /** $qty is [order_item_id => quantity]. Records the refund; money is sent by the admin. */
    public function refund(Order $order, array $qty, bool $restock): float
    {
        return DB::transaction(function () use ($order, $qty, $restock) {
            $order = Order::lockForUpdate()->with('items')->findOrFail($order->id);
            if (! $order->canRefund()) {
                throw new RuntimeException('Ei order refund kora jabe na.');
            }
            $amount = 0;
            foreach ($order->items as $item) {
                $n = min((int) ($qty[$item->id] ?? 0), $item->quantity - $item->refunded_qty);
                if ($n < 1) {
                    continue;
                }
                $amount += $n * $item->unit_price;
                $item->increment('refunded_qty', $n);
                if (! $restock && $order->stock_deducted) {
                    $item->increment('damaged_qty', $n);
                }

                // stock_deducted=false means the stock already came back (return/cancel).
                $variant = $restock && $order->stock_deducted && $item->product_variant_id
                    ? ProductVariant::lockForUpdate()->find($item->product_variant_id) : null;
                if ($variant) {
                    $variant->increment('stock', $n);
                    StockMovement::create(['product_variant_id' => $variant->id, 'order_id' => $order->id,
                        'change' => $n, 'reason' => 'refund', 'note' => $order->number]);
                }
            }
            if ($amount <= 0) {
                throw new RuntimeException('Refund-er quantity din.');
            }
            $data = ['refunded_amount' => $order->refunded_amount + $amount];
            if ($order->items->every(fn ($i) => $i->refunded_qty >= $i->quantity)) {
                $data += ['status' => 'refunded', 'stock_deducted' => false];
            }
            $order->update($data);

            return $amount;
        });
    }
}
