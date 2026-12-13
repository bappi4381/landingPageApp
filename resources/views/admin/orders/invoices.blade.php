<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8"><title>Invoice</title>
<style>
body{font-family:'Hind Siliguri',system-ui,sans-serif;color:#1C2A4A;margin:24px}
section{max-width:700px;margin:0 auto 32px;break-inside:avoid;page-break-after:always}
section:last-of-type{page-break-after:auto}
table{width:100%;border-collapse:collapse;margin:16px 0}
td,th{border-bottom:1px solid #ccd;padding:8px;text-align:left}
td:last-child,th:last-child{text-align:right}
.due{border:2px solid #1C2A4A;padding:12px;font-size:20px;font-weight:700}
@media print{button{display:none}}
</style>
</head>
<body>
<button onclick="window.print()">Print</button>
@foreach ($orders as $o)
<section>
    <h2>{{ config('app.name') }}</h2>
    <p>Invoice #{{ $o->number }}, {{ $o->created_at->format('d M Y') }}</p>
    <p><strong>{{ $o->name }}</strong><br>{{ $o->phone }}<br>{{ $o->address }} {{ $o->area }}</p>
    <table>
        <tr><th>Product</th><th>Qty</th><th>Taka</th></tr>
        @foreach ($o->items as $i)<tr><td>{{ $i->name }}</td><td>{{ $i->quantity }}</td><td>{{ number_format($i->total) }}</td></tr>@endforeach
        <tr><td colspan="2">Delivery charge</td><td>{{ number_format($o->delivery_charge) }}</td></tr>
        <tr><td colspan="2">Total</td><td>{{ number_format($o->total) }}</td></tr>
    </table>
    <p class="due">Collect: ৳{{ $o->payment_status === 'paid' || in_array($o->status, ['cancelled', 'refunded', 'returned']) ? 0 : number_format($o->total) }}</p>
</section>
@endforeach
</body>
</html>
