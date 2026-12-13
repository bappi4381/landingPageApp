<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function __invoke(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        $days = in_array((int) $request->days, [7, 30, 90], true) ? (int) $request->days : 30;
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : $to->copy()->subDays($days - 1)->startOfDay();
        $length = (int) $from->diffInDays($to) + 1;

        $all = Order::with(['items.product.category', 'landingPage'])->whereBetween('created_at', [$from, $to])->latest()->get();
        $sales = $all->whereIn('status', Order::SALE_STATUSES);

        $lines = $sales->flatMap->items->map(function ($i) {
            $qty = $i->quantity - $i->refunded_qty;
            $cost = $i->unit_cost ?? $i->product?->cost_price;

            return ['product' => $i->name, 'category' => $i->product?->category?->name ?? 'Uncategorised',
                'qty' => $qty, 'sales' => $qty * $i->unit_price, 'cost' => $qty * (float) $cost, 'missing' => $cost === null];
        });
        $group = fn (string $key) => $lines->groupBy($key)->map(fn ($r, $name) => [
            $name, $r->sum('qty'), $r->sum('sales'), $r->sum('cost'),
            $r->contains('missing', true) ? 'Cost baki' : $r->sum('sales') - $r->sum('cost'),
        ])->sortByDesc(2)->values();

        $productSales = $lines->sum('sales');
        $delivery = (float) $sales->sum('delivery_charge');
        $cost = $lines->sum('cost');
        $expenses = Expense::whereBetween('spent_on', [$from->toDateString(), $to->toDateString()])->latest('spent_on')->get();
        $returnCharge = (float) Setting::get('return_charge', 0);
        $returnLoss = $all->where('status', 'returned')->count() * $returnCharge;
        $damage = $this->damage($all);
        $profit = $productSales + $delivery - $cost - $expenses->sum('amount') - $returnLoss - $damage;

        // Same figures for the period just before, for the % comparison.
        $before = [$from->copy()->subDays($length), $from->copy()->subSecond()];
        $old = Order::with('items.product')->whereBetween('created_at', $before)->get();
        $oldSales = $old->whereIn('status', Order::SALE_STATUSES);
        $previous = (float) ($this->net($oldSales) + $oldSales->sum('delivery_charge'));
        $oldCost = $this->cost($oldSales);
        $oldProfit = $previous - $oldCost - $this->damage($old) - $old->where('status', 'returned')->count() * $returnCharge
            - Expense::whereBetween('spent_on', [$before[0]->toDateString(), $before[1]->toDateString()])->sum('amount');

        $daily = collect(range(0, $length - 1))->map(function ($n) use ($from, $all, $expenses, $returnCharge) {
            $date = $from->copy()->addDays($n)->toDateString();
            $day = $all->filter(fn ($o) => $o->created_at->toDateString() === $date);
            $sold = $day->whereIn('status', Order::SALE_STATUSES);
            $amount = $this->net($sold) + $sold->sum('delivery_charge');

            return ['date' => $date, 'sales' => $amount, 'profit' => $amount - $this->cost($sold) - $this->damage($day)
                - $day->where('status', 'returned')->count() * $returnCharge
                - $expenses->filter(fn ($e) => $e->spent_on->toDateString() === $date)->sum('amount')];
        });
        $missing = $lines->where('missing', true)->pluck('product')->unique();
        $lost = $all->whereIn('status', ['cancelled', 'returned', 'failed', 'refunded']);
        $low = ProductVariant::with('product')->whereColumn('stock', '<=', 'low_stock_limit')
            ->whereHas('product', fn ($q) => $q->where('type', 'physical'))->get();
        $products = $group('product');

        $tips = [];
        if ($missing->isNotEmpty()) {
            $tips[] = $missing->count().' ta product er cost deya nei, tai lav beshi dekhacche. Product edit e cost boshan.';
        }
        if ($previous > 0) {
            $change = round(($productSales + $delivery - $previous) / $previous * 100);
            $tips[] = 'Ager same somoyer tulonay sales '.abs($change).'% '.($change < 0 ? 'komeche. Ad ar landing page check korun.' : 'bereche.');
        }
        if ($all->count() && $lost->count() / $all->count() > 0.1) {
            $tips[] = round($lost->count() / $all->count() * 100).'% order cancel, return, failed ba refund. Confirm korar age call korun.';
        }
        if ($n = $all->where('status', 'pending')->count()) {
            $tips[] = $n.' ta order pending, taratari confirm korun.';
        }
        foreach ($products as [$name, , $sold, $spent, $gain]) {
            if ($gain !== 'Cost baki' && $sold > 0 && $gain / $sold < 0.15) {
                $tips[] = $name.': margin 15% er niche. Dam ba kena cost dekhun.';
            }
        }
        if ($low->count()) {
            $tips[] = $low->count().' ta variant er stock kom ba shesh. Restock korun.';
        }

        // Every section is [headings, rows], shared by the page and the CSV.
        $breakdown = fn ($rows, $key) => $rows->groupBy($key)->map(fn ($r, $name) => [$name ?: '(none)', $r->count(), (float) $r->sum('total')])->values();
        $head = ['Name', 'Qty', 'Sales', 'Cost', 'Profit'];
        $count = ['Name', 'Orders', 'Amount'];
        $sections = [
            'Lav / Loss' => [['Khat', 'Taka'], collect([
                ['Product sales (refund bade)', $productSales], ['Delivery charge', $delivery], ['Product cost', -$cost],
                ...collect(Expense::TYPES)->map(fn ($label, $type) => [$label.' khoroch', -$expenses->where('type', $type)->sum('amount')])->values()->all(),
                ['Return parcel loss', -$returnLoss], ['Refund-e nosto product', -$damage],
                [$profit < 0 ? 'Net LOSS' : 'Net PROFIT', $profit],
            ])],
            'Product' => [$head, $products],
            'Category' => [$head, $group('category')],
            'Order status' => [$count, $breakdown($all, 'status')],
            'Payment method' => [$count, $breakdown($sales, 'payment_method')],
            'Landing page' => [$count, $breakdown($sales, fn ($o) => $o->landingPage?->slug)],
            'Daily sales' => [$count, $breakdown($sales, fn ($o) => $o->created_at->format('Y-m-d'))->sortBy(0)->values()],
            'Low stock' => [['Product', 'Variant', 'Stock'], $low->map(fn ($v) => [$v->product->name, $v->name, $v->stock])],
        ];
        $period = $from->format('d M Y').' - '.$to->format('d M Y');

        if ($request->export === 'csv') {
            $sections['All orders'] = [['Order', 'Date', 'Customer', 'Phone', 'Status', 'Payment', 'Total', 'Refunded'],
                $all->map(fn ($o) => [$o->number, $o->created_at->format('Y-m-d H:i'), $o->name, $o->phone, $o->status, $o->payment_method, $o->total, $o->refunded_amount])];

            return response()->streamDownload(function () use ($sections, $period, $tips) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // Excel needs this to read Bangla
                // Stop Excel from running customer text as a formula.
                $put = fn (array $row) => fputcsv($out, array_map(fn ($c) => is_string($c) && ! is_numeric($c) && preg_match('/^[=+\-@]/', $c) ? "'".$c : $c, $row));
                $put(['Report', $period]);
                foreach ($sections as $title => [$headings, $rows]) {
                    $put([]);
                    $put([$title]);
                    $put($headings);
                    foreach ($rows as $row) {
                        $put($row);
                    }
                }
                $put([]);
                foreach ($tips as $tip) {
                    $put(['Improve', $tip]);
                }
                fclose($out);
            }, 'report-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view('admin.reports.index', [
            'sections' => $sections, 'tips' => $tips, 'period' => $period, 'from' => $from, 'to' => $to,
            'cards' => [
                'Sales' => [$productSales + $delivery, $previous],
                $profit < 0 ? 'Loss' : 'Profit' => [$profit, $oldProfit],
                'Product cost' => [$cost, $oldCost],
                'Refund' => [(float) $all->sum('refunded_amount'), (float) $old->sum('refunded_amount')],
            ],
            'daily' => $daily, 'expenses' => $expenses, 'returnCharge' => $returnCharge,
            'pies' => ['catChart' => $sections['Category'][1]->map(fn ($r) => [$r[0], $r[2]]), 'payChart' => $sections['Payment method'][1]->map(fn ($r) => [$r[0], $r[2]])],
            'orderCount' => $all->count(),
        ]);
    }

    private function net($orders): float
    {
        return (float) $orders->flatMap->items->sum(fn ($i) => ($i->quantity - $i->refunded_qty) * $i->unit_price);
    }

    private function cost($orders): float
    {
        return (float) $orders->flatMap->items->sum(fn ($i) => ($i->quantity - $i->refunded_qty) * (float) ($i->unit_cost ?? $i->product?->cost_price));
    }

    private function damage($orders): float
    {
        return (float) $orders->flatMap->items->sum(fn ($i) => $i->damaged_qty * (float) ($i->unit_cost ?? $i->product?->cost_price));
    }

    public function storeExpense(Request $request)
    {
        Expense::create($request->validate([
            'spent_on' => ['required', 'date'], 'type' => ['required', 'in:'.implode(',', array_keys(Expense::TYPES))],
            'amount' => ['required', 'numeric', 'min:0.01'], 'note' => ['nullable', 'string', 'max:150'],
        ]));

        return back()->with('success', 'Khoroch save hoyeche.');
    }

    public function destroyExpense(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'Khoroch muche deya hoyeche.');
    }

    public function returnCharge(Request $request)
    {
        Setting::put('return_charge', $request->validate(['return_charge' => ['required', 'numeric', 'min:0']])['return_charge']);

        return back()->with('success', 'Return charge save hoyeche.');
    }
}
