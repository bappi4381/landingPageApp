<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryArea;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Setting;
use App\Payments\GatewayManager;
use App\Payments\NotImplementedYet;
use App\Services\DeliveryService;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CheckoutController extends Controller
{
    public function store(Request $request, LandingPage $page, GatewayManager $gateways)
    {
        abort_unless($page->status === 'published', 404);
        $page->load('product.variants');
        $product = $page->product;
        $digital = $product->isDigital();

        $methods = $page->gateways()->enabled()->get()->filter->isUsable();
        if ($digital) {
            $methods = $methods->reject(fn ($g) => $g->type === 'cod');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'email' => [$digital ? 'required' : 'nullable', 'email', 'max:150'],
            'address' => [$digital ? 'nullable' : 'required', 'string', 'max:300'],
            'area' => [$digital ? 'nullable' : 'required', 'string', 'max:80'],
            'variant_id' => [$digital ? 'nullable' : 'required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['required', 'in:'.$methods->pluck('type')->implode(',')],
            'trx_id' => ['nullable', 'string', 'max:60', 'unique:payments,trx_id'],
        ], ['phone.regex' => 'Sothik mobile number din (01XXXXXXXXX).', 'trx_id.unique' => 'Ei TrxID age use kora hoyeche.']);

        if ($data['payment_method'] === 'manual' && blank($data['trx_id'] ?? null)) {
            return back()->withErrors(['trx_id' => 'TrxID din.'])->withInput();
        }

        // Price is always calculated on the server.
        $qty = $digital ? 1 : (int) ($data['quantity'] ?? 1);
        $variant = null;
        if (! $digital) {
            $variant = $product->variants->firstWhere('id', (int) $data['variant_id']);
            if (! $variant) {
                return back()->withErrors(['variant_id' => 'Option select korun.'])->withInput();
            }
            if ($variant->stock < $qty) {
                return back()->withErrors(['variant_id' => 'Out of stock: eta ekhon nei.'])->withInput();
            }
            $unit = $variant->price();
        } else {
            if ($product->isOutOfStock()) {
                return back()->withErrors(['payment_method' => 'Out of stock.'])->withInput();
            }
            $unit = $product->sellingPrice();
        }

        $delivery = 0.0;
        if (! $digital) {
            $delivery = (float) (DeliveryArea::where('name', $data['area'])->value('charge') ?? 0);
        }

        // Block a duplicate click: same phone + same page within 10 minutes.
        $dup = Order::where('phone', $data['phone'])->where('landing_page_id', $page->id)
            ->where('created_at', '>=', now()->subMinutes(10))->whereNotIn('status', ['cancelled', 'failed'])->exists();
        if ($dup) {
            return back()->withErrors(['phone' => 'Ei number theke ekhoni ekta order hoyeche. Amra apnake call korbo.'])->withInput();
        }

        try {
        $order = DB::transaction(function () use ($data, $page, $product, $variant, $qty, $unit, $delivery, $digital) {
            $customer = Customer::updateOrCreate(
                ['phone' => $data['phone']],
                ['name' => $data['name'], 'email' => $data['email'] ?? null, 'address' => $data['address'] ?? null]
            );

            $subtotal = $unit * $qty;
            $order = Order::create([
                'number' => Order::nextNumber(),
                'customer_id' => $customer->id,
                'landing_page_id' => $page->id,
                'status' => 'pending',
                'payment_method' => $data['payment_method'],
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'area' => $data['area'] ?? null,
                'subtotal' => $subtotal,
                'delivery_charge' => $delivery,
                'total' => $subtotal + $delivery,
            ]);

            $order->items()->create([
                'product_id' => $product->id,
                'product_variant_id' => $variant?->id,
                'name' => $product->name.($variant ? ' - '.$variant->name : ''),
                'quantity' => $qty,
                'unit_price' => $unit,
                'total' => $subtotal,
            ]);

            $order->payments()->create([
                'gateway' => $data['payment_method'],
                'trx_id' => ($data['trx_id'] ?? null) ?: null,
                'amount' => $order->total,
                'status' => 'pending',
            ]);

            // Reserve the stock right now (row-locked, never below zero). It goes back if the order is cancelled or fails.
            if (! $digital) {
                app(StockService::class)->deduct($order->load('items'), strict: true);
            }

            return $order;
        });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() !== 'out_of_stock') {
                throw $e;
            }

            return back()->withErrors(['variant_id' => 'Out of stock: ekhon ei quantity nei.'])->withInput();
        }

        // Online gateways: hand over to the gateway driver.
        if ($gateways->isOnline($data['payment_method'])) {
            try {
                return redirect()->away($gateways->driver($data['payment_method'])->initiate($order));
            } catch (NotImplementedYet $e) {
                $order->transitionTo('failed');

                return back()->withErrors(['payment_method' => 'Ei payment method ekhono chalu hoyni. Onno method select korun.'])->withInput();
            }
        }

        return redirect()->route('thankyou', $order);
    }

    public function thankYou(Order $order)
    {
        $order->load(['items.product', 'delivery', 'landingPage']);
        $key = \App\Models\LicenseKey::where('order_id', $order->id)->value('key');

        return view('front.thankyou', [
            'order' => $order,
            'licenseKey' => $key,
            'pixelId' => $order->landingPage?->effectivePixelId(),
        ]);
    }

    /** Signed-token download: respects expiry and download limit. */
    public function download(string $token, DeliveryService $service)
    {
        $delivery = \App\Models\Delivery::where('token', $token)->where('type', 'digital')->firstOrFail();
        abort_unless($delivery->isUsable(), 410, 'Link-er meyad ba download limit shesh. Support-e jogajog korun.');

        $product = $delivery->order->load('items.product')->items->first()?->product;
        $delivery->increment('downloads');

        $file = $product?->files()->first();
        if ($file && Storage::disk('local')->exists($file->path)) {
            return Storage::disk('local')->download($file->path, $file->original_name);
        }
        if ($product?->access_url) {
            return redirect()->away($product->access_url);
        }

        abort(404, 'File ekhono upload kora hoyni.');
    }
}
