<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class StockService
{
    /** Take the ordered quantities out of stock (once per order). */
    public function deduct(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $variant = $item->product_variant_id
                    ? ProductVariant::lockForUpdate()->find($item->product_variant_id)
                    : null;
                $qty = $item->quantity - $item->refunded_qty;
                if (! $variant || $qty < 1) {
                    continue;
                }
                $variant->decrement('stock', $qty);
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'order_id' => $order->id,
                    'change' => -$qty,
                    'reason' => 'order',
                    'note' => $order->number,
                ]);
            }
            $order->update(['stock_deducted' => true]);
        });
    }

    /** Put the quantities back after a cancel or return. */
    public function restore(Order $order, string $reason = 'cancel'): void
    {
        DB::transaction(function () use ($order, $reason) {
            foreach ($order->items as $item) {
                $variant = $item->product_variant_id
                    ? ProductVariant::lockForUpdate()->find($item->product_variant_id)
                    : null;
                $qty = $item->quantity - $item->refunded_qty;
                if (! $variant || $qty < 1) {
                    continue;
                }
                $variant->increment('stock', $qty);
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'order_id' => $order->id,
                    'change' => $qty,
                    'reason' => $reason,
                    'note' => $order->number,
                ]);
            }
            $order->update(['stock_deducted' => false]);
        });
    }

    /** Manual stock update, e.g. after a sale from the physical shop. */
    public function setStock(ProductVariant $variant, int $newStock, ?string $note = null): void
    {
        DB::transaction(function () use ($variant, $newStock, $note) {
            $change = $newStock - $variant->stock;
            $variant->update(['stock' => $newStock]);
            if ($change !== 0) {
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'change' => $change,
                    'reason' => 'manual',
                    'note' => $note,
                ]);
            }
        });
    }
}
