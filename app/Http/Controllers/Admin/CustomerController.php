<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Csv;
use App\Support\Search;
use Illuminate\Http\Request;

/** Customers are grouped by phone number, taken from their orders. */
class CustomerController extends Controller
{
    public const SORTS = ['recent' => 'Latest order', 'spent' => 'Highest spend', 'orders' => 'Most orders'];

    public const SEGMENTS = ['' => 'All', 'repeat' => 'Repeat buyers', 'new' => 'One order', 'risk' => 'Delivery risk'];

    public function index(Request $request)
    {
        $segment = (string) $request->query('segment');
        $sales = "'".implode("','", Order::SALE_STATUSES)."'";

        $query = $this->grouped($request)
            ->when($segment === 'repeat', fn ($q) => $q->havingRaw('count(*) > 1'))
            ->when($segment === 'new', fn ($q) => $q->havingRaw('count(*) = 1'))
            ->when($segment === 'risk', fn ($q) => $q->havingRaw("sum(case when status in ('cancelled','returned','failed') then 1 else 0 end) >= 2"))
            ->orderByDesc(match ($request->query('sort')) { 'spent' => 'spent', 'orders' => 'orders_count', default => 'last_order' })
            ->orderBy('phone');

        if ($request->boolean('export')) {
            abort_unless($request->user()->role === 'admin', 403);

            return Csv::download('customers.csv', ['Name', 'Phone', 'Orders', 'Delivered', 'Cancelled/Returned/Failed', 'Total spent', 'Last order'],
                $query->get()->map(fn ($c) => [$c->name, $c->phone, $c->orders_count, $c->delivered_count, $c->bad_count, $c->spent, $c->last_order]));
        }

        return view('admin.customers.index', [
            'customers' => $query->paginate(20)->withQueryString(),
            'segment' => $segment,
        ]);
    }

    public function show(string $phone)
    {
        $orders = Order::with(['landingPage', 'items'])->where('phone', $phone)->latest()->get();
        abort_if($orders->isEmpty(), 404);

        return view('admin.customers.show', compact('orders', 'phone'));
    }

    private function grouped(Request $request)
    {
        $sales = "'".implode("','", Order::SALE_STATUSES)."'";

        return Order::query()->toBase()
            ->selectRaw("phone, max(name) as name, count(*) as orders_count,
                sum(case when status in ($sales) then total else 0 end) as spent,
                sum(case when status = 'delivered' then 1 else 0 end) as delivered_count,
                sum(case when status in ('cancelled','returned','failed') then 1 else 0 end) as bad_count,
                max(created_at) as last_order")
            ->when(trim((string) $request->query('q')), function ($q, $term) {
                $q->where(function ($w) use ($term) {
                    Search::like($w, ['name', 'phone', 'email', 'address'], $term);
                    if ($phone = Search::phone($term)) {
                        Search::like($w, ['phone'], $phone);
                    }
                });
            })
            ->groupBy('phone');
    }
}
