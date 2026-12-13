@extends('layouts.admin')
@section('title', 'Categories')
@section('heading', 'Categories')

@section('content')
<x-filters search="Category name" :total="$categories->count()" noun="categories" />
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="rounded-2xl bg-white border border-slate-200 p-5 h-fit">
        @csrf
        <h2 class="font-semibold mb-3">New category</h2>
        <input name="name" required placeholder="e.g. T-shirt" class="w-full rounded-xl border border-gray-200 px-3 py-2.5 mb-3 text-sm">
        <button class="w-full rounded-xl bg-brand text-white py-2.5 text-sm font-medium">Add category</button>
        <p class="mt-3 text-xs text-gray-400">Used for product filters and sales reports in admin. Customers do not see categories.</p>
    </form>
    <div class="lg:col-span-2 rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <table class="data-table">
            <thead><tr><th>Category</th><th>Products</th><th><span class="sr-only">Action</span></th></tr></thead>
            @foreach ($categories as $c)
                <tr class="border-b border-gray-50">
                    <td class="p-3 font-medium">{{ $c->name }}</td>
                    <td class="text-gray-500"><a href="{{ route('admin.products.index', ['category' => $c->id]) }}" class="hover:text-brand">{{ $c->products_count }} products</a></td>
                    <td class="text-right pr-3">
                        <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="text-red-500 text-xs">Delete</button></form>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
@endsection
