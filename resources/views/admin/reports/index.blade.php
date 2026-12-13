@extends('layouts.admin')
@section('title', 'Reports')
@section('heading', 'Reports')

@section('content')
<style>@media print{aside,header,main>form,body nav{display:none!important}canvas{max-width:100%!important}body{background:#fff}section{break-inside:avoid}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}</style>
@php $field = 'rounded-lg border border-slate-200 px-3 py-2'; @endphp
<form class="mb-4 flex flex-wrap items-end gap-2 text-sm">
    <label>From<br><input type="date" name="from" value="{{ $from->toDateString() }}" class="{{ $field }}"></label>
    <label>To<br><input type="date" name="to" value="{{ $to->toDateString() }}" class="{{ $field }}"></label>
    <button class="rounded-lg bg-pine px-4 py-2 font-semibold text-white">Generate</button>
    <button name="export" value="csv" class="rounded-lg border border-pine px-4 py-2 font-semibold text-pine">Excel (CSV)</button>
    <button type="button" onclick="window.print()" class="rounded-lg border border-pine px-4 py-2 font-semibold text-pine">PDF / Print</button>
    <span class="w-full">@foreach ([7, 30, 90] as $d)<a class="mr-3 underline" href="{{ route('admin.reports', ['days' => $d]) }}">{{ $d }} days</a>@endforeach</span>
</form>

<p class="mb-3 font-semibold">{{ $period }}, mot {{ $orderCount }} ta order</p>
<div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
    @foreach ($cards as $label => [$value, $old])
        @php
            $change = $old != 0 ? round(($value - $old) / abs($old) * 100) : null;
            $good = in_array($label, ['Sales', 'Profit', 'Loss']) ? $change >= 0 : $change <= 0;
        @endphp
        <div class="rounded-2xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="text-2xl font-bold {{ $label === 'Loss' ? 'text-red-600' : ($label === 'Profit' ? 'text-green-700' : '') }}">৳{{ number_format($value) }}</p>
            <p class="text-xs {{ $change === null ? 'text-slate-400' : ($good ? 'text-green-700' : 'text-red-600') }}">{{ $change === null ? 'Ager data nei' : ($change >= 0 ? '▲ ' : '▼ ').abs($change).'% ager period theke' }}</p>
        </div>
    @endforeach
</div>

<section class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
    <h2 class="mb-2 font-semibold">Din onujayi sales ar lav</h2>
    <div class="h-64"><canvas id="dayChart" role="img" aria-label="Daily sales and profit"></canvas></div>
</section>
<div class="mb-4 grid gap-4 md:grid-cols-2">
    @foreach (['catChart' => 'Category sales', 'payChart' => 'Payment method'] as $id => $title)
        <section class="rounded-2xl border border-slate-200 bg-white p-4"><h2 class="mb-2 font-semibold">{{ $title }}</h2><div class="h-56"><canvas id="{{ $id }}" role="img" aria-label="{{ $title }}"></canvas></div></section>
    @endforeach
</div>

<section id="khoroch" class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 text-sm">
    <h2 class="mb-2 font-semibold">Khoroch</h2>
    <form method="POST" action="{{ route('admin.reports.expenses.store') }}" class="mb-3 flex flex-wrap gap-2 print:hidden">
        @csrf
        <input type="date" name="spent_on" value="{{ now()->toDateString() }}" required aria-label="Date" class="{{ $field }}">
        <select name="type" aria-label="Type" class="{{ $field }}">@foreach (\App\Models\Expense::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
        <input type="number" name="amount" step="0.01" min="0.01" required placeholder="Taka" class="{{ $field }} w-32">
        <input name="note" maxlength="150" placeholder="Note" class="{{ $field }}">
        <button class="rounded-lg bg-pine px-4 py-2 font-semibold text-white">Khoroch save</button>
    </form>
    <form method="POST" action="{{ route('admin.reports.return-charge') }}" class="mb-3 flex flex-wrap items-center gap-2 print:hidden">
        @csrf
        <label>Protita return parcel e loss ৳ <input type="number" name="return_charge" step="0.01" min="0" value="{{ $returnCharge }}" class="{{ $field }} w-28"></label>
        <button class="rounded-lg border border-pine px-3 py-2 text-pine">Save</button>
    </form>
    <div class="max-h-56 overflow-auto print:max-h-none">
        @forelse ($expenses as $e)
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-1">
                <span>{{ $e->spent_on->format('d M') }}, {{ \App\Models\Expense::TYPES[$e->type] ?? $e->type }} {{ $e->note }}</span>
                <span class="flex gap-3">৳{{ number_format($e->amount) }}
                    <form method="POST" action="{{ route('admin.reports.expenses.destroy', $e) }}" onsubmit="return confirm('Muche felben?')" class="print:hidden">@csrf @method('DELETE')<button class="text-red-600">Delete</button></form></span>
            </div>
        @empty
            <p class="text-slate-500">Ei somoye kono khoroch save kora nei.</p>
        @endforelse
    </div>
</section>

<section class="mb-4 rounded-2xl border border-slate-200 bg-white p-4">
    <h2 class="mb-2 font-semibold">Kothay improve dorkar</h2>
    <ul class="ml-5 list-disc space-y-1 text-sm">
        @forelse ($tips as $tip)<li>{{ $tip }}</li>@empty<li>Boro kono somossa dhora porenai.</li>@endforelse
    </ul>
</section>

<div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
    @foreach ($sections as $title => [$headings, $rows])
        <section class="overflow-x-auto rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="mb-2 font-semibold">{{ $title }}</h2>
            <table class="w-full text-sm">
                <thead><tr class="border-b border-slate-200 text-slate-500">@foreach ($headings as $k => $h)<th class="{{ $k ? 'text-right' : 'text-left' }}">{{ $h }}</th>@endforeach</tr></thead>
                @forelse ($rows as $row)
                    <tr class="border-b border-slate-100">@foreach (array_values($row) as $k => $cell)<td class="{{ $k ? 'text-right' : '' }}">{{ is_float($cell) || (is_string($cell) && $k && is_numeric($cell)) ? number_format((float) $cell) : $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-slate-500">Ei somoye kono data nei.</td></tr>
                @endforelse
            </table>
        </section>
    @endforeach
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
if (window.Chart) {
    const daily = @json($daily), pies = @json($pies);
    const options = { maintainAspectRatio: false, animation: false };
    new Chart(document.getElementById('dayChart'), { type: 'line', options, data: {
        labels: daily.map(d => d.date.slice(5)),
        datasets: [['Sales', 'sales', '#4788BB'], ['Lav', 'profit', '#304C8E']].map(([label, key, color]) =>
            ({ label, data: daily.map(d => d[key]), borderColor: color, backgroundColor: color, tension: .3, pointRadius: 2 })),
    } });
    for (const [id, rows] of Object.entries(pies)) {
        new Chart(document.getElementById(id), { type: 'doughnut', options, data: {
            labels: rows.map(r => r[0]),
            datasets: [{ data: rows.map(r => r[1]), backgroundColor: ['#304C8E', '#4788BB', '#83D7EA', '#C4EAF3', '#1C2A4A', '#9AA9C9'] }],
        } });
    }
}
</script>
@endsection
