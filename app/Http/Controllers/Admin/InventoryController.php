<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Csv;
use App\Support\Search;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $all = ProductVariant::with('product.category')
            ->whereHas('product', fn ($q) => $q->where('type', 'physical')
                ->when($request->filled('category'), fn ($q) => $q->whereIn('category_id', Category::withDescendants((int) $request->category)))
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
            'categories' => Category::tree(),
            'worth' => [
                'cost' => $all->sum(fn ($v) => max(0, $v->stock) * (float) ($v->product->cost_price ?? 0)),
                'retail' => $all->sum(fn ($v) => max(0, $v->stock) * $v->price()),
            ],
            'movements' => StockMovement::with('variant.product')->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request, ProductVariant $variant, StockService $stock)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:add,remove,set'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:150'],
            'supplier' => ['nullable', 'string', 'max:100'],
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
            $stock->setStock($fresh, $new, $data['note'] ?? 'Manual update', $data['mode'] === 'add' ? ($data['supplier'] ?? null) : null);
        });

        return back()->with('success', 'Stock updated.');
    }

    /** Full stock history with filters (everyone who can see inventory). */
    public function movements(Request $request)
    {
        $query = $this->movementQuery($request);

        return view('admin.inventory.movements', [
            'movements' => $query->paginate(30)->withQueryString(),
            'reasons' => self::REASONS,
        ]);
    }

    public function exportMovements(Request $request)
    {
        $rows = $this->movementQuery($request)->limit(20000)->get()->map(fn ($m) => [
            $m->created_at->format('Y-m-d H:i'), $m->variant?->product?->name, $m->variant?->name, $m->variant?->sku,
            $m->change, self::REASONS[$m->reason] ?? $m->reason, $m->note, $m->supplier,
        ]);

        return Csv::download('stock-movements-'.now()->format('Ymd').'.csv', ['Date', 'Product', 'Variant', 'SKU', 'Change', 'Reason', 'Note', 'Supplier'], $rows);
    }

    /** Stock on hand right now, with value at cost and at selling price. */
    public function exportStock()
    {
        $rows = ProductVariant::with('product.category')->whereHas('product', fn ($q) => $q->where('type', 'physical'))
            ->orderBy('product_id')->get()->map(fn ($v) => [
                $v->product->name, $v->product->category?->name, $v->name, $v->sku, $v->stock, $v->low_stock_limit,
                $v->product->cost_price, $v->price(),
                max(0, $v->stock) * (float) ($v->product->cost_price ?? 0), max(0, $v->stock) * $v->price(),
            ]);

        return Csv::download('stock-'.now()->format('Ymd').'.csv', ['Product', 'Category', 'Variant', 'SKU', 'Stock', 'Low limit', 'Cost', 'Price', 'Value at cost', 'Value at price'], $rows);
    }

    public const REASONS = ['order' => 'Order', 'cancel' => 'Cancel', 'return' => 'Return', 'refund' => 'Refund', 'manual' => 'Manual'];

    protected function movementQuery(Request $request)
    {
        $term = trim((string) $request->query('q'));

        return StockMovement::with('variant.product')
            ->when(array_key_exists((string) $request->query('reason'), self::REASONS), fn ($q) => $q->where('reason', $request->query('reason')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->query('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->query('to')))
            ->when($term !== '', fn ($q) => $q->where(function ($w) use ($term) {
                Search::like($w, ['note', 'supplier'], $term);
                $w->orWhereHas('variant', fn ($v) => $v->where(fn ($x) => Search::like($x, ['name', 'sku'], $term))
                    ->orWhereHas('product', fn ($p) => $p->where(fn ($y) => Search::like($y, ['name'], $term))));
            }))
            ->latest('id');
    }
}
