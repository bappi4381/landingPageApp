<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandingPage;
use App\Models\Order;
use App\Models\Product;
use App\Support\Search;
use Illuminate\Http\Request;

/** Quick search (Ctrl/Cmd + K). Returns only what the signed-in role may open. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $term = trim((string) $request->query('q'));
        if (mb_strlen($term) < 2) {
            return response()->json(['groups' => []]);
        }
        $phone = Search::phone($term);

        $orders = Order::where(function ($w) use ($term, $phone) {
            Search::like($w, ['number', 'name', 'phone', 'email'], ltrim($term, '#'));
            if ($phone) {
                Search::like($w, ['phone'], $phone);
            }
            $w->orWhereHas('payments', fn ($q) => $q->where(fn ($x) => Search::like($x, ['trx_id'], $term)))
                ->orWhereHas('items', fn ($q) => $q->where(fn ($x) => Search::like($x, ['name'], $term)))
                ->orWhereHas('delivery', fn ($q) => $q->where(fn ($x) => Search::like($x, ['tracking_code'], $term)));
        })->latest()->limit(20)->get();

        $groups = [
            'Orders' => $orders->take(5)->map(fn ($o) => ['title' => '#'.$o->number.' · '.$o->name, 'meta' => $o->phone.' · ৳'.number_format($o->total).' · '.$o->status, 'url' => route('admin.orders.show', $o)]),
            'Customers' => $orders->unique('phone')->take(4)->map(fn ($o) => ['title' => $o->name, 'meta' => $o->phone, 'url' => route('admin.customers.show', $o->phone)]),
        ];

        if ($request->user()->role === 'admin') {
            $groups['Products'] = Product::where(fn ($w) => Search::like($w, ['name', 'slug'], $term))->limit(5)->get()
                ->map(fn ($p) => ['title' => $p->name, 'meta' => ucfirst($p->type).' · ৳'.number_format($p->sellingPrice()), 'url' => route('admin.products.edit', $p)]);
            $groups['Landing pages'] = LandingPage::where(fn ($w) => Search::like($w, ['slug', 'title', 'headline'], ltrim($term, '/')))->limit(5)->get()
                ->map(fn ($p) => ['title' => '/'.$p->slug, 'meta' => $p->title.' · '.$p->status, 'url' => route('admin.pages.edit', $p)]);
        }

        return response()->json(['groups' => collect($groups)->filter->isNotEmpty()
            ->map(fn ($items, $label) => ['label' => $label, 'items' => $items->values()])->values()]);
    }
}
