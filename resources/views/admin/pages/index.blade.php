@extends('layouts.admin')
@section('title', 'Landing pages')
@section('heading', 'Landing pages')

@section('content')
<x-filters search="Page URL, title, headline or product" :total="$pages->total()" noun="pages" :selects="[
    'status' => ['label' => 'Status', 'blank' => 'Any status', 'options' => ['published' => 'Published', 'draft' => 'Draft']],
    'type' => ['label' => 'Type', 'blank' => 'All types', 'options' => ['physical' => 'Physical', 'digital' => 'Digital']],
    'method' => ['label' => 'Payment', 'blank' => 'All payments', 'options' => $methods->all()],
    'sort' => ['label' => 'Sort', 'options' => \App\Http\Controllers\Admin\LandingPageController::SORTS],
]" />
<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr><th>Page</th><th>Product</th><th>Payment</th><th>Orders</th><th>Status</th><th class="text-right">Action</th></tr></thead>
        @forelse ($pages as $p)
            <tr class="border-b border-gray-50">
                <td class="p-3"><a href="{{ route('page.show', $p->slug) }}" target="_blank" class="font-medium hover:text-brand">/{{ $p->slug }}</a><br><span class="text-xs text-gray-400">{{ $p->title }}</span></td>
                <td>{{ $p->product->name }}<br><span class="text-xs text-gray-400">{{ $p->product->category?->name }} · {{ $p->product->type }}</span></td>
                <td class="text-xs">@foreach ($p->gateways as $g)<span class="inline-block rounded-full bg-brand-50 text-brand-700 px-2 py-0.5 mr-1 mb-1">{{ $g->label }}</span>@endforeach</td>
                <td>{{ $p->orders_count }}</td>
                <td><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $p->status === 'published' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">{{ $p->status }}</span></td>
                <td class="text-right pr-3 whitespace-nowrap text-xs">
                    <a href="{{ route('admin.pages.edit', $p) }}" class="text-brand font-medium mr-2">Edit</a>
                    <form method="POST" action="{{ route('admin.pages.toggle', $p) }}" class="inline">@csrf<button class="mr-2 text-gray-600">{{ $p->status === 'published' ? 'Unpublish' : 'Publish' }}</button></form>
                    <form method="POST" action="{{ route('admin.pages.duplicate', $p) }}" class="inline">@csrf<button class="mr-2 text-gray-600">Duplicate</button></form>
                    <form method="POST" action="{{ route('admin.pages.destroy', $p) }}" class="inline" onsubmit="return confirm('Delete this page?')">@csrf @method('DELETE')<button class="text-red-500">Delete</button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">No pages match. Clear the filters or create a page.</td></tr>
        @endforelse
    </table>
</div>
<div class="mt-4">{{ $pages->links() }}</div>
@endsection
