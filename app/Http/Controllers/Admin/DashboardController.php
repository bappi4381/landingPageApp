<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Support\Charts;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $today = now()->startOfDay();
        $yesterday = now()->subDay()->startOfDay();

        // Sales = orders that are paid, confirmed, shipped or delivered.
        $salesToday = (float) Order::sales()->where('created_at', '>=', $today)->sum('total');
        $salesYesterday = (float) Order::sales()->whereBetween('created_at', [$yesterday, $today])->sum('total');

        $ordersToday = Order::where('created_at', '>=', $today)->count();
        $ordersYesterday = Order::whereBetween('created_at', [$yesterday, $today])->count();

        $pendingDelivery = Order::whereIn('status', ['confirmed', 'shipped'])->count();
        $failedToday = Order::where('status', 'failed')->where('created_at', '>=', $today)->count();
        $customers = Customer::count();

        // Revenue, last 14 days (grouped in PHP so it runs on SQLite and MySQL alike).
        $from = now()->subDays(13)->startOfDay();
        $byDay = Order::sales()->where('created_at', '>=', $from)->get(['total', 'created_at'])
            ->groupBy(fn ($o) => $o->created_at->format('Y-m-d'))
            ->map(fn ($rows) => (float) $rows->sum('total'));
        $series = collect(range(0, 13))->map(function ($i) use ($from, $byDay) {
            $d = $from->copy()->addDays($i);

            return ['label' => $d->format('d M'), 'total' => $byDay[$d->format('Y-m-d')] ?? 0];
        });

        // Monthly target
        $target = (float) Setting::get('monthly_target', 500000);
        $monthSales = (float) Order::sales()->where('created_at', '>=', now()->startOfMonth())->sum('total');
        $targetPct = $target > 0 ? min(100, round($monthSales / $target * 100)) : 0;

        // Payment methods and order status, last 30 days
        $since = now()->subDays(30);
        $methods = Order::where('created_at', '>=', $since)->select('payment_method', DB::raw('count(*) as c'))
            ->groupBy('payment_method')->orderByDesc('c')->pluck('c', 'payment_method');
        $statuses = Order::where('created_at', '>=', $since)->select('status', DB::raw('count(*) as c'))
            ->groupBy('status')->pluck('c', 'status');

        // Top categories (donut)
        $categoryRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', Order::SALE_STATUSES)
            ->where('orders.created_at', '>=', $since)
            ->select(DB::raw("coalesce(categories.name, 'Uncategorised') as cat_name"), DB::raw('sum(order_items.total) as amount'))
            ->groupBy('cat_name')->orderByDesc('amount')->limit(5)->pluck('amount', 'cat_name')->all();
        $palette = ['#13234A', '#2F6FED', '#93BBFD', '#DBE8FE', '#64748B'];
        $donut = Charts::donut($categoryRows, $palette);

        // Top landing pages
        $topPages = Order::sales()->where('created_at', '>=', $since)->whereNotNull('landing_page_id')
            ->with('landingPage.product')->get()
            ->groupBy('landing_page_id')
            ->map(fn ($rows) => [
                'page' => $rows->first()->landingPage,
                'orders' => $rows->count(),
                'sales' => (float) $rows->sum('total'),
            ])->sortByDesc('sales')->take(5)->values();

        $lowStock = ProductVariant::with('product')->whereColumn('stock', '<=', 'low_stock_limit')
            ->whereHas('product', fn ($q) => $q->where('type', 'physical'))->orderBy('stock')->limit(5)->get();

        $recent = Order::with('landingPage')->latest()->limit(6)->get();

        return view('admin.dashboard', [
            'salesToday' => $salesToday,
            'salesChange' => Charts::change($salesToday, $salesYesterday),
            'ordersToday' => $ordersToday,
            'ordersChange' => Charts::change($ordersToday, $ordersYesterday),
            'pendingDelivery' => $pendingDelivery,
            'failedToday' => $failedToday,
            'customers' => $customers,
            'series' => $series,
            'chart' => Charts::smooth($series->pluck('total')->all()),
            'target' => $target,
            'monthSales' => $monthSales,
            'targetPct' => $targetPct,
            'methods' => $methods,
            'statuses' => $statuses,
            'donut' => $donut,
            'categoryTotal' => array_sum($categoryRows),
            'topPages' => $topPages,
            'lowStock' => $lowStock,
            'recent' => $recent,
            'attention' => [
                ['Orders to confirm', Order::where('status', 'pending')->where('payment_method', '!=', 'manual')->count(), route('admin.orders.index', ['status' => 'pending'])],
                ['Manual payments to verify', Order::where('status', 'pending')->where('payment_method', 'manual')->count(), route('admin.orders.index', ['status' => 'pending', 'payment' => 'manual'])],
                ['Paid, waiting to ship', Order::where('status', 'paid')->count(), route('admin.orders.index', ['status' => 'paid'])],
                ['Low or out of stock', ProductVariant::whereColumn('stock', '<=', 'low_stock_limit')->whereHas('product', fn ($q) => $q->where('type', 'physical'))->count(), route('admin.inventory.index', ['state' => 'low'])],
            ],
        ]);
    }
}
