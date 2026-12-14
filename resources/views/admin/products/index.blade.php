@extends('layouts.admin')
@section('title', 'Products')
@section('heading', 'Products')

@section('content')
<div class="mb-3 flex justify-end">
    <a href="{{ route('admin.products.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New product</a>
</div>
<x-filters search="Product name, variant, SKU or color" :total="$products->total()" noun="products" :selects="[
    'category' => ['label' => 'Category', 'blank' => 'All categories', 'options' => $categories->pluck('label', 'id')->all()],
    'type' => ['label' => 'Type', 'blank' => 'All types', 'options' => ['physical' => 'Physical', 'digital' => 'Digital']],
    'stock' => ['label' => 'Stock', 'blank' => 'Any stock', 'options' => ['low' => 'Low stock', 'out' => 'Out of stock']],
    'active' => ['label' => 'Status', 'blank' => 'Any status', 'options' => ['yes' => 'Active', 'no' => 'Inactive']],
    'sort' => ['label' => 'Sort', 'options' => \App\Http\Controllers\Admin\ProductController::SORTS],
]" />

<form method="POST" action="{{ route('admin.products.bulk') }}" id="bulkForm" class="card mb-3 flex flex-wrap items-center gap-2 p-3 text-sm">
    @csrf
    <span class="font-medium">Selected products:</span>
    <select name="action" class="field" aria-label="Bulk action">
        <option value="activate">Activate</option><option value="deactivate">Deactivate</option><option value="category">Move to category</option>
    </select>
    <select name="category_id" class="field" aria-label="Category for bulk move"><option value="">No category</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach</select>
    <button class="btn-primary">Apply</button>
    @error('ids')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
</form>

<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr><th><input type="checkbox" aria-label="Select all" onclick="document.querySelectorAll('.pick').forEach(c => c.checked = this.checked)"></th><th>Product</th><th>Category</th><th>Type</th><th>Price</th><th>Stock</th><th class="text-right">Action</th></tr></thead>
        @forelse ($products as $p)
            <tr class="border-b border-gray-50">
                <td class="p-3"><input type="checkbox" class="pick" name="ids[]" value="{{ $p->id }}" form="bulkForm" aria-label="Select {{ $p->name }}"></td>
                <td class="p-3 font-medium"><span class="flex items-center gap-2">@if ($p->image)<img src="{{ $p->imageUrl() }}" alt="" class="h-9 w-9 rounded-lg object-cover">@endif<span>{{ $p->name }} @unless ($p->is_active)<span class="text-xs text-gray-400">(inactive)</span>@endunless</span></span></td>
                <td class="text-gray-500">{{ $p->category?->name ?? '—' }}</td>
                <td><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $p->isDigital() ? 'bg-sky-100 text-sky-700' : 'bg-brand-100 text-brand-700' }}">{{ $p->type }}</span></td>
                <td>৳{{ number_format($p->offer_price ?? $p->price) }} @if ($p->offer_price)<span class="text-xs text-gray-400 line-through">৳{{ number_format($p->price) }}</span>@endif</td>
                <td class="text-gray-500">{{ $p->isDigital() ? ($p->license_keys_count ? $p->free_keys_count.' keys' : '—') : $p->totalStock().' ('.$p->variants->count().' variants)' }}</td>
                <td class="text-right pr-3 whitespace-nowrap">
                    <a href="{{ route('admin.products.edit', $p) }}" class="text-brand font-medium mr-3">Edit</a>
                    <form method="POST" action="{{ route('admin.products.duplicate', $p) }}" class="inline mr-3">@csrf<button class="text-slate-600">Copy</button></form>
                    <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete this product?')">@csrf @method('DELETE')<button class="text-red-500">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-10 text-center text-slate-500">No products match. Clear the filters or add a product.</td></tr>
        @endforelse
    </table>
</div>
<div class="mt-4">{{ $products->links() }}</div>
@endsection
