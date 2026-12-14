@extends('layouts.admin')
@section('title', 'Inventory')
@section('heading', 'Inventory')

@section('content')
@php $field = 'w-full rounded-lg border border-slate-200 px-3 py-2'; @endphp

<nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-300/70" aria-label="Stock status">
    @foreach (['' => 'All', 'low' => 'Low stock', 'out' => 'Out of stock'] as $key => $label)
        <a href="{{ route('admin.inventory.index', array_filter(array_merge(request()->only('q', 'category'), ['state' => $key]))) }}" class="shrink-0 border-b-2 px-3 py-2 text-sm font-semibold {{ $state === $key ? 'border-pine text-pine' : 'border-transparent text-slate-500' }}">
            {{ $label }} <span class="ml-1 rounded-full bg-white px-2 text-xs">{{ $counts[$key] }}</span>
        </a>
    @endforeach
</nav>

<x-filters search="Product, variant, SKU, size or color" :keep="['state']" :total="$units" noun="units in stock" :selects="[
    'category' => ['label' => 'Category', 'blank' => 'All categories', 'options' => $categories->pluck('label', 'id')->all()],
]">
    @if (auth()->user()->role === 'admin')<a href="{{ route('admin.inventory.export') }}" class="btn-ghost text-sm font-semibold underline">Export stock CSV</a>@endif
</x-filters>

@if (auth()->user()->role === 'admin')
<div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-3">
    <div class="card p-4"><p class="text-xs text-slate-500">Units in stock</p><p class="text-xl font-bold">{{ number_format($units) }}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">Stock value at cost</p><p class="text-xl font-bold">৳{{ number_format($worth['cost']) }}</p></div>
    <div class="card p-4"><p class="text-xs text-slate-500">Stock value at selling price</p><p class="text-xl font-bold">৳{{ number_format($worth['retail']) }}</p></div>
</div>
@endif

<div class="grid grid-cols-1 gap-5 xl:grid-cols-4">
    <div class="card h-fit overflow-x-auto xl:col-span-3">
        <table class="data-table">
            <thead><tr class="border-b border-slate-100 text-left text-slate-500"><th>Product</th><th>Variant</th><th>SKU</th><th>Stock</th><th class="text-right">Action</th></tr></thead>
            @forelse ($variants as $v)
                <tr class="border-b border-slate-100">
                    <td><span class="font-semibold">{{ $v->product->name }}</span><br><span class="text-xs text-slate-500">{{ $v->product->category?->name }}</span></td>
                    <td>{{ $v->name }}</td>
                    <td class="text-xs text-slate-500">{{ $v->sku ?: '—' }}</td>
                    <td><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $v->stock <= 0 ? 'bg-red-100 text-red-700' : ($v->isLow() ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800') }}">{{ $v->stock <= 0 ? 'Out of stock' : $v->stock.($v->isLow() ? ' (low)' : '') }}</span></td>
                    <td class="text-right">
                        @if (auth()->user()->role === 'admin')<a href="{{ route('admin.products.edit', $v->product) }}" class="mr-1 inline-block rounded-lg border border-slate-200 px-3 py-1.5 font-semibold">View</a>@endif
                        <button type="button" class="rounded-lg bg-pine px-3 py-1.5 font-semibold text-white" data-url="{{ route('admin.inventory.update', $v) }}" data-name="{{ $v->product->name }}, {{ $v->name }}" data-stock="{{ $v->stock }}">Update stock</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-slate-500">No stock items match. Clear the filters and try again.</td></tr>
            @endforelse
        </table>
    </div>
    <div class="h-fit rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex items-center justify-between"><h2 class="font-semibold">Recent stock movement</h2><a href="{{ route('admin.inventory.movements') }}" class="text-xs font-semibold text-brand">Full history</a></div>
        <ul class="space-y-3 text-sm">
            @forelse ($movements as $m)
                <li class="flex justify-between gap-3"><span class="min-w-0">{{ $m->variant?->product?->name }}, {{ $m->variant?->name }}<br><span class="text-xs text-slate-500">{{ ucfirst($m->reason) }}: {{ $m->note }}{{ $m->supplier ? ' · '.$m->supplier : '' }}</span></span>
                    <span class="font-semibold {{ $m->change < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</span></li>
            @empty
                <li class="text-slate-500">No movement yet.</li>
            @endforelse
        </ul>
    </div>
</div>

<dialog id="stockBox" class="w-[92vw] max-w-sm rounded-2xl p-5 text-sm shadow-2xl">
    <form method="POST" class="space-y-3">
        @csrf
        <h2 class="text-base font-semibold"></h2>
        <p class="text-slate-500"></p>
        <select name="mode" aria-label="Type" class="{{ $field }}">
            <option value="add">Add stock</option><option value="remove">Remove stock</option><option value="set">Set new total</option>
        </select>
        <input type="number" name="stock" min="0" required placeholder="Quantity" class="{{ $field }}">
        <input name="supplier" maxlength="100" placeholder="Supplier (only for Add stock)" class="{{ $field }}">
        <input name="note" maxlength="150" placeholder="Note (e.g. shop sale, new purchase)" class="{{ $field }}">
        <div class="flex justify-end gap-2">
            <button type="button" class="rounded-lg border border-slate-200 px-4 py-2" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="rounded-lg bg-pine px-4 py-2 font-semibold text-white">Save stock</button>
        </div>
    </form>
</dialog>
<script>
document.querySelectorAll('[data-url]').forEach(b => b.addEventListener('click', () => {
    const box = document.getElementById('stockBox'), form = box.querySelector('form');
    form.reset();
    form.action = b.dataset.url;
    box.querySelector('h2').textContent = b.dataset.name;
    box.querySelector('p').textContent = 'Current stock: ' + b.dataset.stock;
    box.showModal();
}));
</script>
@endsection
