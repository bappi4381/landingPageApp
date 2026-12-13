@extends('layouts.admin')
@section('title', 'Orders')
@section('heading', 'Orders')

@section('content')
@php
    $item = 'menu-item';
    $menu = 'menu';
    $methodNames = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'sslcommerz' => 'SSLCommerz', 'rocket' => 'Rocket', 'manual' => 'Manual', 'cod' => 'Cash on delivery'];
@endphp

<nav class="mb-4 flex gap-1 overflow-x-auto border-b border-slate-300/70" aria-label="Order status">
    @foreach (array_merge([''], \App\Models\Order::STATUSES) as $s)
        <a href="{{ route('admin.orders.index', array_filter(array_merge(request()->except('page', 'status'), ['status' => $s]))) }}" class="shrink-0 border-b-2 px-3 py-2 text-sm font-semibold {{ request('status', '') === $s ? 'border-pine text-pine' : 'border-transparent text-slate-500' }}">
            {{ $s ? ucfirst($s) : 'All' }} <span class="ml-1 rounded-full bg-white px-2 text-xs">{{ $s ? ($counts[$s] ?? 0) : $counts->sum() }}</span>
        </a>
    @endforeach
</nav>

<x-filters search="Order no, name, phone, TrxID, tracking or product" :keep="['status']" :total="$orders->total()" noun="orders" :dates="true" :selects="[
    'page_id' => ['label' => 'Page', 'blank' => 'All pages', 'options' => $pages->mapWithKeys(fn ($p) => [$p->id => '/'.$p->slug])->all()],
    'payment' => ['label' => 'Payment', 'blank' => 'All payments', 'options' => $methodNames],
    'area' => ['label' => 'Area', 'blank' => 'All areas', 'options' => $areas->combine($areas)->all()],
    'sort' => ['label' => 'Sort', 'options' => \App\Http\Controllers\Admin\OrderController::SORTS],
]" />

<div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
    @foreach (['Today' => [0, 0], 'Yesterday' => [1, 1], 'Last 7 days' => [6, 0], 'Last 30 days' => [29, 0]] as $label => [$start, $end])
        @php $f = today()->subDays($start)->toDateString(); $t = today()->subDays($end)->toDateString(); @endphp
        <a class="btn-ghost btn-sm {{ request('from') === $f && request('to') === $t ? 'border-brand text-brand' : '' }}" href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['from' => $f, 'to' => $t])) }}">{{ $label }}</a>
    @endforeach
    <details class="drop relative">
        <summary class="btn-ghost btn-sm">Bulk action ▾</summary>
        <form id="bulk" method="POST" action="{{ route('admin.orders.bulk') }}" class="{{ $menu }} left-0 w-56">
            @csrf
            @foreach (['confirmed' => 'Confirm', 'courier' => 'Send to Steadfast', 'shipped' => 'Mark shipped', 'delivered' => 'Mark delivered', 'cancelled' => 'Cancel'] as $value => $label)
                <button name="action" value="{{ $value }}" class="{{ $item }}" onclick="return confirm('{{ $label }}: apply to the selected orders?')">{{ $label }}</button>
            @endforeach
            <button formaction="{{ route('admin.orders.invoices') }}" formtarget="_blank" class="{{ $item }}">Print invoice</button>
        </form>
    </details>
    <span class="ml-auto text-slate-500">Sales in view <strong class="text-ink">৳{{ number_format($sales) }}</strong></span>
    @if (auth()->user()->role === 'admin')<a class="btn-ghost btn-sm" href="{{ route('admin.orders.index', array_merge(request()->except('page'), ['export' => 1])) }}"><x-icon name="download" class="h-4 w-4" /> Export CSV</a>@endif
</div>

<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr class="border-b border-slate-100 text-left text-slate-500">
            <th><input type="checkbox" aria-label="Select all" onchange="document.querySelectorAll('input[name=\'ids[]\']').forEach(c => c.checked = this.checked)"></th>
            <th>Order</th><th>Customer</th><th>Product</th><th class="text-right">Amount</th><th>Status</th><th>Courier</th><th class="text-right">Action</th>
        </tr></thead>
        <tbody>
        @forelse ($orders as $o)
            @php
                $wa = preg_replace('/\D/', '', $o->phone); $wa = str_starts_with($wa, '0') ? '88'.$wa : $wa;
                $code = $o->delivery?->tracking_code;
                $canSend = ! $code && in_array($o->status, ['confirmed', 'paid']) && ! $o->isDigital();
            @endphp
            <tr class="border-b border-slate-100">
                <td><input type="checkbox" name="ids[]" value="{{ $o->id }}" form="bulk" aria-label="Select {{ $o->number }}"></td>
                <td><a class="font-semibold text-pine" href="{{ route('admin.orders.show', $o) }}">#{{ $o->number }}</a><br><span class="text-xs text-slate-500">{{ $o->created_at->format('d M, h:i A') }}</span></td>
                <td>{{ $o->name }}<br><span class="text-xs text-slate-500">{{ $o->phone }}</span></td>
                <td>{{ $o->items->first()?->name }}{{ $o->items->count() > 1 ? ' +'.($o->items->count() - 1) : '' }}<br><span class="text-xs text-slate-500">/{{ $o->landingPage?->slug }}</span></td>
                <td class="text-right font-semibold">৳{{ number_format($o->total) }}<br><span class="text-xs font-normal uppercase text-slate-500">{{ $o->payment_method }}</span></td>
                <td><span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\Order::COLORS[$o->status] ?? '' }}">{{ ucfirst($o->status) }}</span></td>
                <td class="text-xs">{{ $code ?: ($canSend ? 'Not sent' : '') }}</td>
                <td>
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('admin.orders.show', $o) }}" class="rounded-lg bg-pine px-3 py-1.5 font-semibold text-white">View</a>
                        <details class="drop">
                            <summary class="cursor-pointer list-none rounded-lg border border-slate-200 px-3 py-1.5 font-bold" aria-label="More actions">⋮</summary>
                            <div class="{{ $menu }} w-52">
                                @if ($canSend)
                                    <form method="POST" action="{{ route('admin.orders.book', $o) }}" onsubmit="return confirm('Send this order to the courier?')">@csrf<button class="{{ $item }} font-semibold">Send to Steadfast</button></form>
                                @endif
                                @foreach (\App\Models\Order::NEXT[$o->status] ?? [] as $n)
                                    <form method="POST" action="{{ route('admin.orders.status', $o) }}" onsubmit="return confirm('Mark as {{ $n }}?')">@csrf<button name="status" value="{{ $n }}" class="{{ $item }}">Mark {{ $n }}</button></form>
                                @endforeach
                                <a class="{{ $item }}" target="_blank" href="{{ route('admin.orders.invoices', ['ids' => [$o->id]]) }}">Print invoice</a>
                                <a class="{{ $item }}" href="tel:{{ $o->phone }}">Call customer</a>
                                <a class="{{ $item }}" target="_blank" rel="noopener" href="https://wa.me/{{ $wa }}">WhatsApp</a>
                                @if ($o->canRefund())<a class="{{ $item }} text-rose-600" href="{{ route('admin.orders.show', $o) }}">Refund</a>@endif
                            </div>
                        </details>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-slate-500">No orders match. Remove a filter and try again.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>

<script>
(() => {
    const drops = [...document.querySelectorAll('details.drop')];
    const close = except => drops.forEach(d => { if (d !== except) d.open = false; });
    drops.forEach(d => d.addEventListener('toggle', () => {
        if (!d.open) return;
        close(d);
        if (!d.closest('table')) return;
        // fixed position, so the scrolling table does not clip the row menu
        const menu = d.lastElementChild, r = d.firstElementChild.getBoundingClientRect();
        const up = r.bottom + menu.offsetHeight + 12 > innerHeight;
        Object.assign(menu.style, { position: 'fixed', margin: 0, right: (document.documentElement.clientWidth - r.right) + 'px',
            top: Math.max(8, up ? r.top - menu.offsetHeight - 4 : r.bottom + 4) + 'px' });
    }));
    document.addEventListener('click', e => close(e.target.closest('details.drop')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });
    addEventListener('scroll', () => drops.filter(d => d.closest('table')).forEach(d => d.open = false), true);
})();
</script>
@endsection
