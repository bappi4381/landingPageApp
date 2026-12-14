@extends('layouts.admin')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@php
    $taka = fn ($n) => '৳'.number_format($n);
    $badge = function ($pct) {
        if ($pct === null) return '';
        $up = $pct >= 0;
        return '<span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium '.($up ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700').'">'.($up ? '▲ ' : '▼ ').abs($pct).'%</span>';
    };
    $statusColors = ['delivered' => 'bg-green-100 text-green-700', 'shipped' => 'bg-blue-100 text-blue-700', 'confirmed' => 'bg-sky-100 text-sky-700',
        'paid' => 'bg-emerald-100 text-emerald-700', 'pending' => 'bg-amber-100 text-amber-700', 'failed' => 'bg-red-100 text-red-700',
        'cancelled' => 'bg-gray-100 text-gray-600', 'returned' => 'bg-purple-100 text-purple-700'];
    $methodMax = max($methods->max() ?? 1, 1);
    $statusMax = max($statuses->max() ?? 1, 1);
    $ticks = [0, 4, 8, 13];
@endphp

@section('content')
@php
    $hour = (int) now()->format('G');
    $hello = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $first = explode(' ', trim(auth()->user()->name ?? 'there'))[0];
@endphp
<section class="hero mb-5" aria-label="Welcome">
    <div class="min-w-0">
        <p class="text-sm text-white/70">{{ now()->format('l, d F') }}</p>
        <h2 class="truncate text-xl font-bold sm:text-2xl">{{ $hello }}, {{ $first }}</h2>
        <p class="mt-1 text-sm text-white/80">Aj <strong>{{ number_format($ordersToday) }}</strong> ta order, <strong>{{ $taka($salesToday) }}</strong> sales. {{ $pendingDelivery }} ta delivery cholche.</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="hero-btn">Pending orders</a>
        @if (auth()->user()->role === 'admin')
            <a href="{{ route('admin.products.create') }}" class="hero-btn">+ Product</a>
            <a href="{{ route('admin.pages.create') }}" class="hero-btn hero-btn-solid">+ Landing page</a>
        @endif
    </div>
</section>
<section class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Needs attention">
    @foreach ($attention as [$label, $count, $url])
        <a href="{{ $url }}" class="card flex items-center gap-3 p-4 transition hover:border-brand-300">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-lg text-lg font-bold {{ $count ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-700' }}">{{ $count }}</span>
            <span class="text-sm font-medium leading-tight">{{ $label }}</span>
        </a>
    @endforeach
</section>
<div class="grid grid-cols-1 xl:grid-cols-4 gap-5">

    {{-- ===== Left / main area ===== --}}
    <div class="xl:col-span-3 space-y-5">

        {{-- KPI cards --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-5">
            <div class="rounded-2xl bg-brand text-white p-5 shadow-sm shadow-blue-200">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-white/90">Today's sales</p>
                    <span class="grid place-items-center w-8 h-8 rounded-full bg-white/20"><x-icon name="card" class="w-4 h-4" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold">{{ $taka($salesToday) }}</p>
                <p class="mt-2 text-xs text-white/90">
                    @if ($salesChange !== null)
                        <span class="rounded-full bg-white/25 px-2 py-0.5">{{ $salesChange >= 0 ? '▲' : '▼' }} {{ abs($salesChange) }}%</span> vs yesterday
                    @else
                        No data for yesterday
                    @endif
                </p>
            </div>
            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Today's orders</p>
                    <span class="grid place-items-center w-8 h-8 rounded-full bg-brand-50 text-brand"><x-icon name="orders" class="w-4 h-4" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold">{{ number_format($ordersToday) }}</p>
                <p class="mt-2 text-xs text-gray-500">{!! $badge($ordersChange) !!} {{ $ordersChange !== null ? 'vs yesterday' : '' }}</p>
            </div>
            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Pending delivery</p>
                    <span class="grid place-items-center w-8 h-8 rounded-full bg-brand-50 text-brand"><x-icon name="truck" class="w-4 h-4" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold">{{ number_format($pendingDelivery) }}</p>
                <p class="mt-2 text-xs text-gray-500">Confirmed + shipped</p>
            </div>
            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <div class="flex items-center justify-between">
                    <p class="text-sm text-gray-500">Failed payments</p>
                    <span class="grid place-items-center w-8 h-8 rounded-full bg-red-50 text-red-500"><x-icon name="bell" class="w-4 h-4" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold">{{ number_format($failedToday) }}</p>
                <p class="mt-2 text-xs text-gray-500">Today · {{ number_format($customers) }} customers total</p>
            </div>
        </div>

        {{-- Revenue analytics + monthly target --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 rounded-2xl bg-white p-5 border border-slate-200">
                <div class="flex items-center justify-between mb-2">
                    <div>
                        <h2 class="font-semibold">Revenue analytics</h2>
                        <p class="text-xs text-gray-400">Last 14 days</p>
                    </div>
                    <a href="{{ route('admin.reports') }}" class="rounded-lg bg-brand px-3 py-1.5 text-xs font-medium text-white">Last 30 days</a>
                </div>
                <svg viewBox="0 0 560 215" class="w-full h-auto" role="img" aria-label="Revenue over the last 14 days">
                    <defs>
                        <linearGradient id="revFill" x1="0" x2="0" y1="0" y2="1">
                            <stop offset="0" stop-color="#2F6FED" stop-opacity=".28" />
                            <stop offset="1" stop-color="#2F6FED" stop-opacity="0" />
                        </linearGradient>
                    </defs>
                    @foreach ([0.25, 0.5, 0.75] as $g)
                        <line x1="12" x2="548" y1="{{ round(190 * $g, 1) }}" y2="{{ round(190 * $g, 1) }}" stroke="#E2E8F0" stroke-dasharray="3 5" />
                    @endforeach
                    @if ($chart['line'])
                        <path d="{{ $chart['area'] }}" fill="url(#revFill)" />
                        <path d="{{ $chart['line'] }}" fill="none" stroke="#2F6FED" stroke-width="3" stroke-linecap="round" />
                        @foreach ($chart['points'] as $i => $p)
                            <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="{{ $i === count($chart['points']) - 1 ? 5 : 2.5 }}" fill="{{ $i === count($chart['points']) - 1 ? '#fff' : '#2F6FED' }}" stroke="#2F6FED" stroke-width="2">
                                <title>{{ $series[$i]['label'] }}: {{ $taka($series[$i]['total']) }}</title>
                            </circle>
                        @endforeach
                    @endif
                    @foreach ($ticks as $i)
                        <text x="{{ $chart['points'][$i][0] ?? 0 }}" y="210" text-anchor="{{ $i === 0 ? 'start' : ($i === 13 ? 'end' : 'middle') }}" font-size="10" fill="#9CA3AF">{{ $series[$i]['label'] ?? '' }}</text>
                    @endforeach
                </svg>
            </div>

            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Monthly target</h2>
                    <a href="{{ route('admin.settings.edit') }}" class="text-gray-400 hover:text-brand"><x-icon name="dots" class="w-5 h-5" /></a>
                </div>
                <svg viewBox="0 0 200 125" class="w-full max-w-[260px] mx-auto mt-2">
                    <path d="M20 110 A80 80 0 0 1 180 110" fill="none" stroke="#DBE8FE" stroke-width="16" stroke-linecap="round" pathLength="100" />
                    <path d="M20 110 A80 80 0 0 1 180 110" fill="none" stroke="#2F6FED" stroke-width="16" stroke-linecap="round" pathLength="100"
                          stroke-dasharray="{{ max($targetPct, 0.01) }} 100" />
                    <text x="100" y="92" text-anchor="middle" font-size="30" font-weight="700" fill="#1F2937">{{ $targetPct }}%</text>
                </svg>
                <p class="text-center text-sm font-medium mt-1">{{ $targetPct >= 100 ? 'Target reached!' : ($targetPct >= 60 ? 'Great progress!' : 'Keep going!') }}</p>
                <div class="mt-4 grid grid-cols-2 text-center text-xs text-gray-500 border-t border-gray-100 pt-3">
                    <div><p>Target</p><p class="font-semibold text-ink text-sm">{{ $taka($target) }}</p></div>
                    <div><p>This month</p><p class="font-semibold text-ink text-sm">{{ $taka($monthSales) }}</p></div>
                </div>
            </div>
        </div>

        {{-- Payment methods + order status --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <h2 class="font-semibold mb-4">Payment methods <span class="text-xs font-normal text-gray-400">· 30 days</span></h2>
                <div class="space-y-3">
                    @forelse ($methods as $method => $count)
                        <div>
                            <div class="flex justify-between text-sm mb-1"><span>{{ ['bkash' => 'bKash', 'nagad' => 'Nagad', 'sslcommerz' => 'SSLCommerz', 'rocket' => 'Rocket', 'manual' => 'Manual', 'cod' => 'Cash on delivery'][$method] ?? $method }}</span><span class="font-medium">{{ $count }}</span></div>
                            <div class="h-2 rounded-full bg-brand-50"><div class="h-2 rounded-full bg-brand" style="width: {{ round($count / $methodMax * 100) }}%"></div></div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400">No orders yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl bg-white p-5 border border-slate-200">
                <h2 class="font-semibold mb-4">Order status <span class="text-xs font-normal text-gray-400">· 30 days</span></h2>
                <div class="space-y-2">
                    @foreach (['pending', 'paid', 'confirmed', 'shipped', 'delivered'] as $i => $st)
                        @php $c = $statuses[$st] ?? 0; @endphp
                        <div class="flex items-center gap-3">
                            <span class="w-20 text-xs text-gray-500 capitalize">{{ $st }}</span>
                            <div class="flex-1 h-6 rounded-md bg-brand-50 overflow-hidden">
                                <div class="h-6 rounded-md flex items-center px-2 text-xs font-medium text-white" style="width: {{ max(round($c / $statusMax * 100), $c ? 8 : 0) }}%; background: {{ ['#93BBFD', '#5C8FF5', '#2F6FED', '#2459CC', '#304C8E'][$i] }}">{{ $c ?: '' }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-gray-400">Returned {{ $statuses['returned'] ?? 0 }} · Cancelled {{ $statuses['cancelled'] ?? 0 }} · Failed {{ $statuses['failed'] ?? 0 }}</p>
            </div>
        </div>

        {{-- Recent orders --}}
        <div class="rounded-2xl bg-white p-5 border border-slate-200">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold">Recent orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-brand font-medium">See all</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead><tr class="text-left text-xs text-gray-400 border-b border-gray-100">
                        <th class="py-2 font-medium">Order</th><th class="font-medium">Customer</th><th class="font-medium">Page</th><th class="font-medium">Payment</th><th class="font-medium text-right">Amount</th><th class="font-medium text-right">Status</th>
                    </tr></thead>
                    <tbody>
                    @foreach ($recent as $o)
                        <tr class="border-b border-gray-50 last:border-0">
                            <td class="py-2.5"><a class="font-medium hover:text-brand" href="{{ route('admin.orders.show', $o) }}">#{{ $o->number }}</a></td>
                            <td>{{ $o->name }}</td>
                            <td class="text-gray-500">/{{ $o->landingPage?->slug }}</td>
                            <td class="capitalize text-gray-500">{{ $o->payment_method }}</td>
                            <td class="text-right font-medium">{{ $taka($o->total) }}</td>
                            <td class="text-right"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $statusColors[$o->status] ?? 'bg-gray-100' }}">{{ $o->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== Right column ===== --}}
    <div class="space-y-5">
        <div class="rounded-2xl bg-white p-5 border border-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Top categories</h2>
                <a href="{{ route('admin.reports') }}" class="text-xs text-gray-400">See all</a>
            </div>
            <div class="relative w-44 h-44 mx-auto my-4">
                <svg viewBox="0 0 100 100" class="w-full h-full -rotate-90">
                    <circle cx="50" cy="50" r="38" fill="none" stroke="#EFF5FF" stroke-width="14" />
                    @foreach ($donut as $seg)
                        <circle cx="50" cy="50" r="38" fill="none" stroke="{{ $seg['color'] }}" stroke-width="14" pathLength="100"
                                stroke-dasharray="{{ max($seg['pct'] - 0.6, 0) }} {{ 100 - max($seg['pct'] - 0.6, 0) }}" stroke-dashoffset="{{ -$seg['offset'] }}">
                            <title>{{ $seg['label'] }}: {{ $taka($seg['value']) }}</title>
                        </circle>
                    @endforeach
                </svg>
                <div class="absolute inset-0 grid place-items-center text-center">
                    <div><p class="text-lg font-bold">{{ $taka($categoryTotal) }}</p><p class="text-[11px] text-gray-400">30 days</p></div>
                </div>
            </div>
            <ul class="space-y-2 text-sm">
                @foreach ($donut as $seg)
                    <li class="flex items-center justify-between">
                        <span class="flex items-center gap-2"><span class="w-2.5 h-2.5 rounded-full" style="background: {{ $seg['color'] }}"></span>{{ $seg['label'] }}</span>
                        <span class="font-medium">{{ $taka($seg['value']) }}</span>
                    </li>
                @endforeach
                @if (empty($donut))<li class="text-gray-400">No sales yet.</li>@endif
            </ul>
        </div>

        <div class="rounded-2xl bg-white p-5 border border-slate-200">
            <h2 class="font-semibold mb-3">Top landing pages</h2>
            <ul class="space-y-3">
                @forelse ($topPages as $row)
                    <li class="flex items-center justify-between text-sm">
                        <div class="min-w-0"><p class="font-medium truncate">/{{ $row['page']->slug }}</p><p class="text-xs text-gray-400">{{ $row['orders'] }} orders</p></div>
                        <span class="font-semibold">{{ $taka($row['sales']) }}</span>
                    </li>
                @empty
                    <li class="text-sm text-gray-400">No sales yet.</li>
                @endforelse
            </ul>
        </div>

        <div class="rounded-2xl bg-white p-5 border border-slate-200">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold">Low stock</h2>
                <a href="{{ route('admin.inventory.index', ['low' => 1]) }}" class="text-xs text-brand font-medium">Manage</a>
            </div>
            <ul class="space-y-2 text-sm">
                @forelse ($lowStock as $v)
                    <li class="flex items-center justify-between"><span class="truncate">{{ $v->product->name }} · {{ $v->name }}</span>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $v->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">{{ $v->stock <= 0 ? 'Out' : $v->stock.' left' }}</span></li>
                @empty
                    <li class="text-gray-400">All variants are in stock.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
