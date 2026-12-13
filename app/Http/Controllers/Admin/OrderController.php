<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryArea;
use App\Models\LandingPage;
use App\Models\Order;
use App\Services\DeliveryService;
use App\Services\RefundService;
use App\Services\SteadfastService;
use App\Support\Csv;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public const SORTS = ['newest' => 'Newest first', 'oldest' => 'Oldest first', 'high' => 'Amount: high to low', 'low' => 'Amount: low to high'];

    public function index(Request $request)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $term = ltrim(trim((string) $request->query('q')), '#');

        // Everything except status, so the tab counts follow the other filters.
        $base = Order::query()
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                Search::like($w, ['number', 'name', 'phone', 'email', 'address'], $term);
                if ($phone = Search::phone($term)) {
                    Search::like($w, ['phone'], $phone);
                }
                $w->orWhereHas('payments', fn ($p) => $p->where(fn ($x) => Search::like($x, ['trx_id'], $term)))
                    ->orWhereHas('delivery', fn ($d) => $d->where(fn ($x) => Search::like($x, ['tracking_code'], $term)))
                    ->orWhereHas('items', fn ($i) => $i->where(fn ($x) => Search::like($x, ['name'], $term)));
            }))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('page_id'), fn ($q) => $q->where('landing_page_id', $request->page_id))
            ->when($request->filled('payment'), fn ($q) => $q->where('payment_method', $request->payment))
            ->when($request->filled('area'), fn ($q) => $q->where('area', $request->area));

        $list = (clone $base)->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));
        [$column, $direction] = match ($request->query('sort')) {
            'oldest' => ['created_at', 'asc'], 'high' => ['total', 'desc'], 'low' => ['total', 'asc'], default => ['created_at', 'desc'],
        };
        $ordered = (clone $list)->with(['landingPage', 'items.product', 'delivery', 'payments'])->orderBy($column, $direction)->orderByDesc('id');

        if ($request->boolean('export')) {
            abort_unless($request->user()->role === 'admin', 403);

            return Csv::download('orders-'.now()->format('Y-m-d').'.csv',
                ['Order', 'Date', 'Customer', 'Phone', 'Address', 'Area', 'Items', 'Total', 'Payment', 'TrxID', 'Status', 'Tracking'],
                $ordered->get()->map(fn ($o) => [$o->number, $o->created_at->format('Y-m-d H:i'), $o->name, $o->phone, $o->address, $o->area,
                    $o->items->map(fn ($i) => $i->name.' x'.$i->quantity)->implode('; '), $o->total, $o->payment_method,
                    $o->payments->pluck('trx_id')->filter()->implode(' '), $o->status, $o->delivery?->tracking_code]));
        }

        return view('admin.orders.index', [
            'sales' => (clone $list)->sales()->sum('total'),
            'orders' => $ordered->paginate(20)->withQueryString(),
            'counts' => $base->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'pages' => LandingPage::orderBy('slug')->get(['id', 'slug']),
            'areas' => DeliveryArea::orderBy('name')->pluck('name'),
        ]);
    }

    public function bulk(Request $request, SteadfastService $courier)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:20'], 'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['confirmed', 'shipped', 'delivered', 'cancelled', 'courier'])],
        ]);
        $done = 0;
        $failed = [];
        foreach (Order::with('items.product')->findMany($data['ids']) as $order) {
            try {
                if ($data['action'] === 'courier') {
                    $courier->book($order);
                } elseif (in_array($data['action'], Order::NEXT[$order->status] ?? [], true)) {
                    $order->transitionTo($data['action']);
                } else {
                    throw new \RuntimeException("not allowed from {$order->status}");
                }
                $done++;
            } catch (\Throwable $e) {
                $failed[] = $order->number.' ('.$e->getMessage().')';
            }
        }
        $back = back()->with('success', "{$done} order(s) updated.");

        return $failed ? $back->with('error', 'Not updated: '.implode(', ', $failed)) : $back;
    }

    public function invoices(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:20'], 'ids.*' => ['integer']]);

        return view('admin.orders.invoices', ['orders' => Order::with('items')->findMany($data['ids'])]);
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'items.variant', 'landingPage', 'payments', 'delivery']);

        $history = Order::where('phone', $order->phone)->where('id', '!=', $order->id)->pluck('status');

        return view('admin.orders.show', compact('order', 'history'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        $order->load('items.product');
        if (! in_array($data['status'], Order::NEXT[$order->status] ?? [], true)) {
            return back()->with('error', "An order cannot move from {$order->status} to {$data['status']}.");
        }
        $order->transitionTo($data['status']);

        return back()->with('success', "Order {$order->number} status: {$data['status']}");
    }

    public function updateCourier(Request $request, Order $order)
    {
        $data = $request->validate([
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_code' => ['nullable', 'string', 'max:100'],
        ]);
        $order->delivery()->updateOrCreate(['order_id' => $order->id, 'type' => 'courier'], $data);

        return back()->with('success', 'Courier info saved.');
    }

    public function resend(Order $order, DeliveryService $delivery)
    {
        abort_unless($order->load('items.product')->isDigital(), 404);
        $delivery->resend($order);

        return back()->with('success', 'New download link created. Email/SMS sending is added with the notification step.');
    }

    public function book(Order $order, SteadfastService $courier)
    {
        return $this->attempt(fn () => 'Courier booked. Tracking: '.$courier->book($order));
    }

    public function sync(Order $order, SteadfastService $courier)
    {
        return $this->attempt(fn () => 'Courier status: '.$courier->sync($order));
    }

    public function refund(Request $request, Order $order, RefundService $refunds)
    {
        $data = $request->validate(['qty' => ['required', 'array'], 'qty.*' => ['nullable', 'integer', 'min:0']]);

        return $this->attempt(fn () => 'Refund recorded: ৳'.number_format(
            $refunds->refund($order, $data['qty'], $request->boolean('restock'))));
    }

    private function attempt(callable $action)
    {
        try {
            return back()->with('success', $action());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', $e->getMessage());
        }
    }
}
