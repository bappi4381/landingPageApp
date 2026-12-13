<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $all = ProductVariant::with('product.category')
            ->whereHas('product', fn ($q) => $q->where('type', 'physical')
                ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            )->when(trim((string) $request->query('q')), fn ($q, $term) => $q->where(function ($w) use ($term) {
                Search::like($w, ['name', 'sku', 'color', 'size', 'weight'], $term);
                $w->orWhereHas('product', fn ($p) => $p->where(fn ($x) => Search::like($x, ['name'], $term)));
            }))
            ->orderBy('product_id')->get();

        $state = $request->boolean('low') ? 'low' : $request->query('state', '');
        $groups = [
            '' => $all,
            'low' => $all->filter(fn ($v) => $v->stock > 0 && $v->isLow()),
            'out' => $all->filter(fn ($v) => $v->stock <= 0),
        ];

        return view('admin.inventory.index', [
            'state' => $state,
            'variants' => $groups[$state] ?? $all,
            'counts' => array_map(fn ($g) => $g->count(), $groups),
            'units' => $all->sum('stock'),
            'categories' => Category::orderBy('name')->get(),
            'movements' => StockMovement::with('variant.product')->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, ProductVariant $variant, StockService $stock)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:add,remove,set'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        // Lock the row so an order confirmed at the same moment is not overwritten.
        DB::transaction(function () use ($variant, $data, $stock) {
            $fresh = ProductVariant::lockForUpdate()->findOrFail($variant->id);
            $qty = (int) $data['stock'];
            $new = match ($data['mode']) {
                'add' => $fresh->stock + $qty,
                'remove' => max(0, $fresh->stock - $qty),
                default => $qty,
            };
            $stock->setStock($fresh, $new, $data['note'] ?? 'Manual update');
        });

        return back()->with('success', 'Stock updated.');
    }
}
