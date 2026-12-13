<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SteadfastService
{
    private function http()
    {
        if (! config('steadfast.key') || ! config('steadfast.secret')) {
            throw new RuntimeException('.env file-e Steadfast API key din.');
        }

        return Http::baseUrl('https://portal.packzy.com/api/v1')->timeout(20)->acceptJson()
            ->withHeaders(['Api-Key' => config('steadfast.key'), 'Secret-Key' => config('steadfast.secret')]);
    }

    public function book(Order $order): string
    {
        // Lock: a double click must not create two parcels.
        return Cache::lock('courier-'.$order->id, 60)->block(5, function () use ($order) {
            if ($order->delivery()->where('type', 'courier')->whereNotNull('tracking_code')->exists()) {
                throw new RuntimeException('Courier-e age-i pathano hoyeche.');
            }
            if (! in_array($order->status, ['confirmed', 'paid'], true) || $order->load('items.product')->isDigital()) {
                throw new RuntimeException('Shudhu confirmed/paid physical order pathano jay.');
            }

            $res = $this->http()->post('/create_order', [
                'invoice' => $order->number,
                'recipient_name' => $order->name,
                'recipient_phone' => $order->phone,
                'recipient_address' => trim($order->address.', '.$order->area, ', '),
                'cod_amount' => $order->payment_status === 'paid' ? 0 : (float) $order->total,
            ]);
            $code = $res->json('consignment.tracking_code');
            if (! $res->successful() || ! $code) {
                throw new RuntimeException('Steadfast error: '.($res->json('message') ?? $res->body()));
            }
            $order->delivery()->updateOrCreate(['order_id' => $order->id, 'type' => 'courier'], ['courier_name' => 'Steadfast', 'tracking_code' => $code]);
            $order->transitionTo('shipped');

            return $code;
        });
    }

    public function sync(Order $order): string
    {
        $res = $this->http()->get('/status_by_invoice/'.$order->number)->throw();
        $status = (string) $res->json('delivery_status', 'unknown');
        $map = ['delivered' => 'delivered', 'cancelled' => 'returned'];
        if ($order->status === 'shipped' && isset($map[$status])) {
            $order->load('items.product')->transitionTo($map[$status]);
        }

        return $status;
    }
}
