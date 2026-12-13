@extends('layouts.admin')
@section('title', 'Payment settings')
@section('heading', 'Payment settings')

@section('content')
@php $input = 'w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-brand'; @endphp
<p class="text-sm text-gray-500 mb-4 max-w-3xl">Credential ekhane boshan. Gateway checkout-e tokhoni dekhabe jokhon ota <strong>on</strong> ar credential deya ache. Credential database-e encrypted thake; save-er por ar dekhano hoy na (khali rakhle ager ta thakbe).</p>
<form method="POST" action="{{ route('admin.payments.update') }}" class="max-w-4xl space-y-5">
    @csrf
    @foreach ($gateways as $g)
        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <div class="flex items-center gap-4">
                <h2 class="font-semibold">{{ $g->label }}</h2>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $g->isUsable() ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $g->isUsable() ? 'Active at checkout' : 'Not shown' }}</span>
                <label class="ml-auto flex items-center gap-2 text-sm"><input type="checkbox" name="gateways[{{ $g->type }}][is_enabled]" @checked($g->is_enabled)> On</label>
            </div>
            @if (in_array($g->type, ['bkash', 'nagad', 'sslcommerz']))
                <div class="mt-3 text-sm">Mode:
                    <label class="ml-2"><input type="radio" name="gateways[{{ $g->type }}][mode]" value="sandbox" @checked($g->mode === 'sandbox')> Sandbox</label>
                    <label class="ml-3"><input type="radio" name="gateways[{{ $g->type }}][mode]" value="live" @checked($g->mode === 'live')> Live</label>
                </div>
            @endif
            @if ($g->type === 'rocket')
                <p class="mt-2 text-xs text-gray-500">Rocket cholbe SSLCommerz diye (dbblmobilebanking). SSLCommerz credential dite hobe, ar client-er merchant account-e Rocket active thakte hobe.</p>
            @elseif ($g->type === 'cod')
                <p class="mt-2 text-xs text-gray-500">Shudhu physical product-e dekhabe. Credential lagbe na.</p>
            @endif
            @if ($g->fields())
                <div class="mt-3 grid sm:grid-cols-2 gap-3">
                    @foreach ($g->fields() as $f)
                        @php $saved = filled($g->credentials[$f] ?? null); $isLong = str_contains($f, 'key') || $f === 'instructions'; @endphp
                        <div class="{{ $isLong ? 'sm:col-span-2' : '' }}">
                            <label class="text-xs font-medium text-gray-500">{{ ucwords(str_replace('_', ' ', $f)) }} @if ($saved)<span class="text-green-600">· saved</span>@endif</label>
                            @if ($isLong)
                                <textarea name="gateways[{{ $g->type }}][credentials][{{ $f }}]" rows="2" placeholder="{{ $saved ? '•••••• (leave blank to keep)' : '' }}" class="{{ $input }}">{{ $g->type === 'manual' ? ($g->credentials[$f] ?? '') : '' }}</textarea>
                            @else
                                <input name="gateways[{{ $g->type }}][credentials][{{ $f }}]" value="{{ $g->type === 'manual' ? ($g->credentials[$f] ?? '') : '' }}" type="{{ in_array($f, ['app_secret', 'password', 'store_password']) ? 'password' : 'text' }}" placeholder="{{ $saved && $g->type !== 'manual' ? '•••••• (leave blank to keep)' : '' }}" class="{{ $input }}" autocomplete="off">
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
    <button class="rounded-xl bg-brand text-white px-6 py-2.5 text-sm font-medium">Save payment settings</button>
</form>
@endsection
