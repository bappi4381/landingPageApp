@extends('layouts.admin')
@section('title', $orders->first()->name)
@section('heading', 'Customer')

@section('content')
@php $latest = $orders->first(); $wa = str_starts_with($phone, '0') ? '88'.$phone : $phone; @endphp
<div class="card mb-4 flex flex-wrap items-center gap-4 p-5">
    <div class="min-w-0">
        <h2 class="text-lg font-semibold">{{ $latest->name }}</h2>
        <p class="text-sm text-slate-500">{{ $phone }}@if ($latest->email) · {{ $latest->email }}@endif</p>
        @if ($latest->address)<p class="text-sm text-slate-500">{{ $latest->address }} {{ $latest->area ? "({$latest->area})" : '' }}</p>@endif
    </div>
    <div class="ml-auto flex gap-2"><a class="btn-ghost" href="tel:{{ $phone }}">Call</a><a class="btn-primary" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $wa) }}">WhatsApp</a></div>
</div>
<div class="mb-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
    @foreach ([['Orders', $orders->count()], ['Delivered', $orders->where('status', 'delivered')->count()], ['Cancel / return / failed', $orders->whereIn('status', ['cancelled', 'returned', 'failed'])->count()], ['Total spent', '৳'.number_format($orders->whereIn('status', \App\Models\Order::SALE_STATUSES)->sum('total'))]] as [$label, $value])
        <div class="card p-4"><p class="text-sm text-slate-500">{{ $label }}</p><p class="mt-1 text-2xl font-bold">{{ $value }}</p></div>
    @endforeach
</div>
<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr><th>Order</th><th>Product</th><th>Page</th><th>Payment</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
        <tbody>
        @foreach ($orders as $o)
            <tr>
                <td><a class="font-semibold text-brand-700" href="{{ route('admin.orders.show', $o) }}">#{{ $o->number }}</a><br><span class="text-xs text-slate-500">{{ $o->created_at->format('d M Y, h:i A') }}</span></td>
                <td>{{ $o->items->pluck('name')->implode(', ') }}</td>
                <td class="text-slate-500">/{{ $o->landingPage?->slug }}</td>
                <td class="uppercase text-slate-500">{{ $o->payment_method }}</td>
                <td class="text-right font-semibold">৳{{ number_format($o->total) }}</td>
                <td><span class="badge {{ \App\Models\Order::COLORS[$o->status] ?? '' }}">{{ ucfirst($o->status) }}</span></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
