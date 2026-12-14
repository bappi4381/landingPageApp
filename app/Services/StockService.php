<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StockService
{
    /**
     * Take the ordered quantities out of stock (once per order).
     * $strict (used at checkout) refuses to go below zero, so two customers can never buy the last unit.
     */
    public function deduct(Order $order, bool $strict = false): void
    {
        DB::transaction(function () use ($order, $strict) {
            foreach ($order->items as $item) {
                $variant = $item->product_variant_id
                    ? ProductVariant::lockForUpdate()->find($item->product_variant_id)
                    : null;
                $qty = $item->quantity - $item->refunded_qty;
                if (! $variant || $qty < 1) {
                    continue;
                }
                if ($strict && $variant->stock < $qty) {
                    throw new RuntimeException('out_of_stock');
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
    public function setStock(ProductVariant $variant, int $newStock, ?string $note = null, ?string $supplier = null): void
    {
        DB::transaction(function () use ($variant, $newStock, $note, $supplier) {
            $change = $newStock - $variant->stock;
            $variant->update(['stock' => $newStock]);
            if ($change !== 0) {
                StockMovement::create([
                    'product_variant_id' => $variant->id,
                    'change' => $change,
                    'reason' => 'manual',
                    'note' => $note,
                    'supplier' => $supplier,
                ]);
            }
        });
    }
}
