<?php

namespace App\Services;

use App\Models\Delivery;
use App\Models\LicenseKey;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliveryService
{
    /**
     * Create the download/access record for a paid digital order and
     * hand out one license key from the pool when the product has keys.
     * Safe to call twice: the second call changes nothing.
     */
    public function issueDigital(Order $order): ?Delivery
    {
        $order->loadMissing('items.product');
        $item = $order->items->first(fn ($i) => $i->product?->isDigital());
        if (! $item) {
            return null;
        }
        $product = $item->product;

        return DB::transaction(function () use ($order, $product) {
            $delivery = Delivery::firstOrCreate(
                ['order_id' => $order->id, 'type' => 'digital'],
                [
                    'token' => Str::random(48),
                    'download_limit' => $product->download_limit,
                    'expires_at' => now()->addDays($product->download_expiry_days),
                    'delivered_at' => now(),
                ]
            );

            $hasKey = LicenseKey::where('order_id', $order->id)->exists();
            if (! $hasKey && $product->licenseKeys()->exists()) {
                $key = $product->licenseKeys()->whereNull('order_id')->lockForUpdate()->first();
                $key?->update(['order_id' => $order->id, 'sold_at' => now()]);
            }

            return $delivery;
        });
    }

    /** Admin one-click resend: new token, fresh limit and expiry. */
    public function resend(Order $order): ?Delivery
    {
        $delivery = $this->issueDigital($order);
        $delivery?->update([
            'token' => Str::random(48),
            'downloads' => 0,
            'expires_at' => now()->addDays($order->items->first()->product->download_expiry_days),
        ]);

        return $delivery;
    }
}
