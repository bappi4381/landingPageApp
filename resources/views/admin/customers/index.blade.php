@extends('layouts.admin')
@section('title', 'Customers')
@section('heading', 'Customers')

@section('content')
<nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-200" aria-label="Customer segment">
    @foreach (\App\Http\Controllers\Admin\CustomerController::SEGMENTS as $key => $label)
        <a href="{{ route('admin.customers.index', array_filter(array_merge(request()->only('q', 'sort'), ['segment' => $key]))) }}" class="shrink-0 border-b-2 px-4 py-2 text-sm font-semibold {{ $segment === $key ? 'border-brand text-brand' : 'border-transparent text-slate-500' }}">{{ $label }}</a>
    @endforeach
</nav>
<x-filters search="Name, phone, email or address" :keep="['segment']" :total="$customers->total()" noun="customers" :selects="['sort' => ['label' => 'Sort', 'options' => \App\Http\Controllers\Admin\CustomerController::SORTS]]">
    @if (auth()->user()->role === 'admin')<a class="btn-ghost" href="{{ route('admin.customers.index', array_merge(request()->except('page'), ['export' => 1])) }}"><x-icon name="download" class="h-4 w-4" /> Export CSV</a>@endif
</x-filters>
<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr><th>Customer</th><th>Orders</th><th>Delivered</th><th>Cancel / return</th><th class="text-right">Total spent</th><th>Last order</th></tr></thead>
        <tbody>
        @forelse ($customers as $c)
            <tr>
                <td><a class="font-semibold text-brand-700" href="{{ route('admin.customers.show', $c->phone) }}">{{ $c->name }}</a><br><span class="text-xs text-slate-500">{{ $c->phone }}</span></td>
                <td>{{ $c->orders_count }} @if ($c->orders_count > 1)<span class="badge ml-1 bg-brand-50 text-brand-700">Repeat</span>@endif</td>
                <td>{{ $c->delivered_count }}</td>
                <td>{{ $c->bad_count }} @if ($c->bad_count >= 2)<span class="badge ml-1 bg-red-100 text-red-700">Risk</span>@endif</td>
                <td class="text-right font-semibold">৳{{ number_format($c->spent) }}</td>
                <td class="text-slate-500">{{ \Illuminate\Support\Carbon::parse($c->last_order)->format('d M Y') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-slate-500">No customers match. Clear the filters and try again.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $customers->links() }}</div>
@endsection
