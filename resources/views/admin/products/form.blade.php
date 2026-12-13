@extends('layouts.admin')
@section('title', $product->exists ? 'Edit product' : 'New product')
@section('heading', $product->exists ? 'Edit product' : 'New product')

@section('content')
@php
    $variants = old('variants', $product->exists ? $product->variants->map->only(['id', 'name', 'size', 'color', 'weight', 'price', 'stock', 'low_stock_limit'])->all() : []);
    $type = old('type', $product->type);
    $input = 'w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-brand';
@endphp
<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="max-w-4xl space-y-5" x-data>
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="rounded-2xl bg-white border border-slate-200 p-5 grid sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2"><label class="text-sm font-medium">Name</label><input name="name" value="{{ old('name', $product->name) }}" required class="{{ $input }}"></div>
        <div>
            <label class="text-sm font-medium">Type</label>
            <select name="type" id="type" class="{{ $input }}">
                <option value="physical" @selected($type === 'physical')>Physical (juta, t-shirt, book, torol)</option>
                <option value="digital" @selected($type === 'digital')>Digital (course, ebook)</option>
            </select>
        </div>
        <div>
            <label class="text-sm font-medium">Category</label>
            <select name="category_id" class="{{ $input }}">
                <option value="">— none —</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id) == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
        </div>
        <div><label class="text-sm font-medium">Price (৳)</label><input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Offer price (৳)</label><input type="number" step="0.01" name="offer_price" value="{{ old('offer_price', $product->offer_price) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Kena dam / cost (৳)</label><input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', $product->cost_price) }}" class="{{ $input }}"></div>
        <div class="sm:col-span-2"><label class="text-sm font-medium">Description</label><textarea name="description" rows="3" class="{{ $input }}">{{ old('description', $product->description) }}</textarea></div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Active</label>
    </div>

    {{-- Digital settings --}}
    <div id="digital" class="rounded-2xl bg-white border border-slate-200 p-5 grid sm:grid-cols-3 gap-4">
        <h2 class="sm:col-span-3 font-semibold">Digital delivery</h2>
        <div class="sm:col-span-3"><label class="text-sm font-medium">Access URL (course/member link)</label><input name="access_url" value="{{ old('access_url', $product->access_url) }}" class="{{ $input }}" placeholder="https://"></div>
        <div><label class="text-sm font-medium">Download limit (0 = unlimited)</label><input type="number" min="0" name="download_limit" value="{{ old('download_limit', $product->download_limit) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Link expiry (days)</label><input type="number" min="1" name="download_expiry_days" value="{{ old('download_expiry_days', $product->download_expiry_days) }}" class="{{ $input }}"></div>
        <div class="sm:col-span-3"><label class="text-sm font-medium">Add license keys (one per line)</label><textarea name="license_keys" rows="3" class="{{ $input }}"></textarea>
            @if ($product->exists)<p class="text-xs text-gray-400 mt-1">Available: {{ $product->licenseKeys()->whereNull('order_id')->count() }} · Sold: {{ $product->licenseKeys()->whereNotNull('order_id')->count() }}</p>@endif</div>
    </div>

    {{-- Physical variants --}}
    <div id="physical" class="rounded-2xl bg-white border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-semibold">Variants &amp; stock</h2>
            <button type="button" id="addVariant" class="text-sm text-brand font-medium">+ Add variant</button>
        </div>
        <p class="text-xs text-gray-400 mb-3">Example: T-shirt → "Black / L" (size L, color Black, stock 25). Torol → "500g", "1L". Price khali rakhle product price.</p>
        <div id="variantRows" class="space-y-2">
            @foreach ($variants as $i => $v)
                @include('admin.products._variant', ['i' => $i, 'v' => $v])
            @endforeach
        </div>
        <template id="variantTpl">@include('admin.products._variant', ['i' => '__I__', 'v' => []])</template>
    </div>

    <div class="flex gap-3">
        <button class="rounded-xl bg-brand text-white px-6 py-2.5 text-sm font-medium">Save product</button>
        <a href="{{ route('admin.products.index') }}" class="rounded-xl border border-gray-200 bg-white px-6 py-2.5 text-sm">Cancel</a>
    </div>
</form>

<script>
    const typeEl = document.getElementById('type');
    const toggle = () => {
        document.getElementById('digital').style.display = typeEl.value === 'digital' ? '' : 'none';
        document.getElementById('physical').style.display = typeEl.value === 'physical' ? '' : 'none';
    };
    typeEl.addEventListener('change', toggle); toggle();

    let next = {{ count($variants) + 100 }};
    document.getElementById('addVariant').addEventListener('click', () => {
        const html = document.getElementById('variantTpl').innerHTML.replaceAll('__I__', next++);
        document.getElementById('variantRows').insertAdjacentHTML('beforeend', html);
    });
    document.getElementById('variantRows').addEventListener('click', e => {
        if (e.target.matches('[data-remove]')) e.target.closest('[data-row]').remove();
    });
</script>
@endsection
