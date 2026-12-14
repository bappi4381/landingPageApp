@extends('layouts.admin')
@section('title', 'Stock history')
@section('heading', 'Stock history')

@section('content')
<x-filters search="Product, variant, SKU, note or supplier" :total="$movements->total()" noun="movements" :dates="true" :selects="[
    'reason' => ['label' => 'Reason', 'blank' => 'All reasons', 'options' => $reasons],
]">
    @if (auth()->user()->role === 'admin')<a href="{{ route('admin.inventory.movements.export', request()->query()) }}" class="text-sm font-semibold underline">Export CSV</a>@endif
    <a href="{{ route('admin.inventory.index') }}" class="text-sm font-semibold underline">Back to inventory</a>
</x-filters>

<div class="card overflow-x-auto">
    <table class="data-table">
        <thead><tr><th>Date</th><th>Product</th><th>Variant</th><th>Reason</th><th>Note</th><th>Supplier</th><th class="text-right">Change</th></tr></thead>
        @forelse ($movements as $m)
            <tr class="border-b border-slate-100">
                <td class="whitespace-nowrap text-slate-500">{{ $m->created_at->format('d M Y, H:i') }}</td>
                <td class="font-semibold">{{ $m->variant?->product?->name ?? '—' }}</td>
                <td>{{ $m->variant?->name }} @if ($m->variant?->sku)<span class="text-xs text-slate-400">({{ $m->variant->sku }})</span>@endif</td>
                <td>{{ $reasons[$m->reason] ?? ucfirst($m->reason) }}</td>
                <td class="text-slate-500">{{ $m->note }}</td>
                <td class="text-slate-500">{{ $m->supplier }}</td>
                <td class="text-right font-semibold {{ $m->change < 0 ? 'text-red-600' : 'text-green-700' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->change }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="py-10 text-center text-slate-500">No stock movement matches. Clear the filters and try again.</td></tr>
        @endforelse
    </table>
</div>
<div class="mt-4">{{ $movements->links() }}</div>
@endsection
