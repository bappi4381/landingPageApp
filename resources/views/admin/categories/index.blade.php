@extends('layouts.admin')
@section('title', 'Categories')
@section('heading', 'Categories')

@section('content')
@php $field = 'w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm'; @endphp
<x-filters search="Category name" :total="$categories->count()" noun="categories" />
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="rounded-2xl bg-white border border-slate-200 p-5 h-fit space-y-3">
        @csrf
        <h2 class="font-semibold">New category</h2>
        <input name="name" required placeholder="e.g. T-shirt" value="{{ old('name') }}" class="{{ $field }}">
        <select name="parent_id" class="{{ $field }}" aria-label="Parent category">
            <option value="">Top level</option>
            @foreach ($allCategories as $c)<option value="{{ $c->id }}" @selected(old('parent_id') == $c->id)>{{ $c->label }}</option>@endforeach
        </select>
        <input type="number" min="0" name="sort_order" placeholder="Sort order (0 = first)" value="{{ old('sort_order') }}" class="{{ $field }}">
        <label class="block text-xs text-gray-500">Image (optional, jpg/png/webp, max 2 MB)<input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm"></label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" checked> Show on shop page</label>
        @if ($errors->any())<p class="text-xs text-red-600">{{ $errors->first() }}</p>@endif
        <button class="w-full rounded-xl bg-brand text-white py-2.5 text-sm font-medium">Add category</button>
        <p class="text-xs text-gray-400">Customers can browse active categories at <code>/shop</code>. Hidden categories stay usable for admin filters and reports.</p>
    </form>

    <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200 overflow-x-auto">
        <table class="data-table">
            <thead><tr><th>Category</th><th>Products</th><th>Shop</th><th><span class="sr-only">Action</span></th></tr></thead>
            @forelse ($categories as $c)
                <tr class="border-b border-gray-50">
                    <td class="p-3 font-medium">
                        <span style="padding-left: {{ ($c->depth ?? 0) * 18 }}px" class="flex items-center gap-2">
                            @if ($c->image)<img src="{{ asset($c->image) }}" alt="" class="h-8 w-8 rounded-lg object-cover">@endif
                            {{ $c->name }}
                        </span>
                    </td>
                    <td class="text-gray-500"><a href="{{ route('admin.products.index', ['category' => $c->id]) }}" class="hover:text-brand">{{ $c->products_count }} products</a></td>
                    <td><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $c->is_active ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-500' }}">{{ $c->is_active ? 'Visible' : 'Hidden' }}</span></td>
                    <td class="text-right pr-3 whitespace-nowrap">
                        @php
                            $editData = [
                                'url' => route('admin.categories.update', $c),
                                'name' => $c->name,
                                'parent' => $c->parent_id,
                                'sort' => $c->sort_order,
                                'active' => (bool) $c->is_active,
                                'image' => ! empty($c->image),
                            ];
                        @endphp
                        <button type="button" class="mr-3 text-xs font-semibold text-brand" data-edit="{{ json_encode($editData) }}">Edit</button>
                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="inline" onsubmit="return confirm('Delete this category? Its sub-categories move up one level and its products become uncategorised.')">@csrf @method('DELETE')<button class="text-red-500 text-xs">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="py-10 text-center text-slate-500">No categories yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<dialog id="catBox" class="w-[92vw] max-w-sm rounded-2xl p-5 text-sm shadow-2xl">
    <form method="POST" enctype="multipart/form-data" class="space-y-3">
        @csrf @method('PUT')
        <h2 class="text-base font-semibold">Edit category</h2>
        <input name="name" required class="{{ $field }}" aria-label="Name">
        <select name="parent_id" class="{{ $field }}" aria-label="Parent category">
            <option value="">Top level</option>
            @foreach ($allCategories as $c)<option value="{{ $c->id }}">{{ $c->label }}</option>@endforeach
        </select>
        <input type="number" min="0" name="sort_order" class="{{ $field }}" aria-label="Sort order">
        <label class="block text-xs text-gray-500">New image<input type="file" name="image" accept="image/*" class="mt-1 block w-full text-sm"></label>
        <label class="flex items-center gap-2 text-sm" id="catRemoveImg"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1"> Show on shop page</label>
        <div class="flex justify-end gap-2">
            <button type="button" class="rounded-lg border border-slate-200 px-4 py-2" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="rounded-lg bg-brand px-4 py-2 font-semibold text-white">Save</button>
        </div>
    </form>
</dialog>
<script>
document.querySelectorAll('[data-edit]').forEach(b => b.addEventListener('click', () => {
    const d = JSON.parse(b.dataset.edit), box = document.getElementById('catBox'), f = box.querySelector('form');
    f.reset();
    f.action = d.url;
    f.name.value = d.name;
    f.parent_id.value = d.parent ?? '';
    f.sort_order.value = d.sort;
    f.is_active.checked = d.active;
    document.getElementById('catRemoveImg').style.display = d.image ? '' : 'none';
    box.showModal();
}));
</script>
@endsection
