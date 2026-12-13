@extends('layouts.admin')
@section('title', 'Order '.$order->number)
@section('heading', 'Order #'.$order->number)

@section('content')
@php $digital = $order->items->contains(fn ($i) => $i->product?->isDigital()); @endphp
<a href="{{ route('admin.orders.invoices', ['ids' => [$order->id]]) }}" target="_blank" class="mb-4 inline-block rounded-xl border border-pine text-pine px-4 py-2 text-sm font-medium">Print invoice</a>
@php
    $steps = ['pending', 'confirmed', 'shipped', 'delivered'];
    $at = array_search($order->status === 'paid' ? 'confirmed' : $order->status, $steps);
@endphp
@if ($at !== false)
    <ol class="mb-5 grid grid-cols-4 gap-2 text-xs sm:text-sm">
        @foreach ($steps as $k => $step)
            <li class="border-t-4 pt-2 {{ $k <= $at ? 'border-brand font-semibold' : 'border-slate-200 text-slate-400' }}">{{ ucfirst($step) }}</li>
        @endforeach
    </ol>
@else
    <p class="mb-5"><span class="rounded-full px-3 py-1 text-sm font-semibold {{ \App\Models\Order::COLORS[$order->status] ?? '' }}">{{ ucfirst($order->status) }}</span></p>
@endif
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <h2 class="font-semibold mb-3">Items</h2>
            <table class="w-full text-sm">
                @foreach ($order->items as $i)
                    <tr class="border-b border-gray-50"><td class="py-2">{{ $i->name }}</td><td class="text-gray-500">× {{ $i->quantity }}</td><td class="text-right">৳{{ number_format($i->total) }}</td></tr>
                @endforeach
                <tr><td colspan="2" class="pt-3 text-gray-500">Delivery charge</td><td class="pt-3 text-right">৳{{ number_format($order->delivery_charge) }}</td></tr>
                <tr><td colspan="2" class="font-semibold">Total</td><td class="text-right font-semibold">৳{{ number_format($order->total) }}</td></tr>
            </table>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <h2 class="font-semibold mb-3">Payments</h2>
            @forelse ($order->payments as $p)
                <p class="text-sm flex justify-between py-1"><span class="uppercase">{{ $p->gateway }} @if ($p->trx_id)<span class="normal-case text-gray-500">· TrxID {{ $p->trx_id }}</span>@endif</span><span>৳{{ number_format($p->amount) }} · {{ $p->status }}</span></p>
            @empty
                <p class="text-sm text-gray-400">No payment record.</p>
            @endforelse
            @if ($order->payment_method === 'manual' && $order->status === 'pending')
                <p class="mt-3 text-xs text-amber-700 bg-amber-50 rounded-lg px-3 py-2">Manual payment: TrxID mil check kore "Paid" korun. Instant delivery hobe na jotokkhon approve na hoy.</p>
            @endif
        </div>

        @if ($digital)
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <h2 class="font-semibold mb-3">Digital delivery</h2>
                @if ($order->delivery)
                    <p class="text-sm">Link: <a class="text-brand break-all" href="{{ route('download', $order->delivery->token) }}">{{ route('download', $order->delivery->token) }}</a></p>
                    <p class="text-xs text-gray-400 mt-1">Downloads {{ $order->delivery->downloads }}/{{ $order->delivery->download_limit ?: '∞' }} · expires {{ $order->delivery->expires_at?->format('d M Y') }}</p>
                    <form method="POST" action="{{ route('admin.orders.resend', $order) }}" class="mt-3">@csrf<button class="rounded-xl border border-brand text-brand px-4 py-2 text-sm font-medium">Resend (new link)</button></form>
                @else
                    <p class="text-sm text-gray-400">Not delivered yet. Payment verify hole auto delivery hobe.</p>
                @endif
            </div>
        @else
            <div class="rounded-2xl bg-white border border-slate-200 p-5">
                <h2 class="font-semibold mb-3">Courier</h2>
                @if (! $order->delivery?->tracking_code && in_array($order->status, ['confirmed', 'paid']))
                    <form method="POST" action="{{ route('admin.orders.book', $order) }}" class="mb-4" onsubmit="this.querySelector('button').disabled=true">@csrf<button class="rounded-xl bg-pine text-white px-4 py-2 text-sm font-semibold">Send to Steadfast</button></form>
                @elseif ($order->delivery?->courier_name === 'Steadfast')
                    <form method="POST" action="{{ route('admin.orders.sync', $order) }}" class="mb-4">@csrf<button class="rounded-xl border border-pine text-pine px-4 py-2 text-sm font-semibold">Refresh courier status</button></form>
                @endif
                <form method="POST" action="{{ route('admin.orders.courier', $order) }}" class="flex flex-wrap gap-3 text-sm">
                    @csrf
                    <input name="courier_name" value="{{ $order->delivery?->courier_name }}" placeholder="Courier name" class="rounded-xl border border-gray-200 px-3 py-2">
                    <input name="tracking_code" value="{{ $order->delivery?->tracking_code }}" placeholder="Tracking code" class="rounded-xl border border-gray-200 px-3 py-2">
                    <button class="rounded-xl bg-brand text-white px-4 py-2 font-medium">Save</button>
                </form>
            </div>
        @endif
        @if ($order->canRefund())
            <form method="POST" action="{{ route('admin.orders.refund', $order) }}" class="rounded-2xl bg-white border border-slate-200 p-5 text-sm" onsubmit="return confirm('Refund record korben? Eta undo hobe na.')">
                @csrf
                <h2 class="font-semibold mb-1">Refund</h2>
                <p class="mb-3 text-slate-500">Refunded so far: ৳{{ number_format($order->refunded_amount) }}. Taka bKash/cash-e nije pathaben.</p>
                @foreach ($order->items as $i)
                    <label class="flex items-center justify-between gap-3 py-1">{{ $i->name }}
                        <input type="number" name="qty[{{ $i->id }}]" min="0" max="{{ $i->quantity - $i->refunded_qty }}" value="0" class="w-20 rounded-lg border border-slate-200 px-2 py-1"></label>
                @endforeach
                <label class="mt-3 flex gap-2"><input type="checkbox" name="restock" value="1" checked> Product inventory-te ferot nin (nosto hole tick tule din)</label>
                <button class="mt-3 rounded-xl bg-rose-600 text-white px-4 py-2 font-semibold">Record refund</button>
            </form>
        @endif
    </div>

    <div class="space-y-5">
        <div class="rounded-2xl bg-white border border-slate-200 p-5 text-sm">
            <h2 class="font-semibold mb-3">Status</h2>
            <div class="flex flex-wrap gap-2">
                @forelse (\App\Models\Order::NEXT[$order->status] ?? [] as $n)
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" onsubmit="return confirm('Mark as {{ $n }}?')">@csrf
                        <button name="status" value="{{ $n }}" class="rounded-xl px-4 py-2 font-semibold {{ \App\Models\Order::COLORS[$n] }}">Mark {{ $n }}</button>
                    </form>
                @empty
                    <p class="text-slate-500">Ei order-er status ar change hobe na.</p>
                @endforelse
            </div>
            <p class="mt-3 text-xs text-gray-400">{{ $digital ? 'Paid: Delivered (auto)' : 'Pending → Confirmed → Shipped → Delivered / Return' }}. Confirm/Paid-e stock kombe, Cancel/Return-e ferot ashe.</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 p-5 text-sm space-y-1">
            <h2 class="font-semibold mb-2">Customer</h2>
            @php $bad = $history->filter(fn ($s) => in_array($s, ['cancelled', 'returned', 'failed']))->count(); @endphp
            <p class="mb-2">
                <span class="badge {{ $bad >= 2 ? 'bg-red-100 text-red-700' : ($history->count() ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-600') }}">
                    {{ $bad >= 2 ? 'Delivery risk' : ($history->count() ? 'Returning customer' : 'New customer') }}</span>
                @if ($history->count())<a class="ml-2 text-xs text-brand underline" href="{{ route('admin.customers.show', $order->phone) }}">{{ $history->count() }} earlier order(s), {{ $bad }} cancelled/returned</a>@endif
            </p>
            <p>{{ $order->name }}</p><p class="text-gray-500">{{ $order->phone }}</p>
            @if ($order->email)<p class="text-gray-500">{{ $order->email }}</p>@endif
            @if ($order->address)<p class="text-gray-500">{{ $order->address }} ({{ $order->area }})</p>@endif
            <p class="pt-2 text-xs text-gray-400">Page: /{{ $order->landingPage?->slug }} · {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>
    </div>
</div>
@endsection
