@extends('layouts.admin')
@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
@php $input = 'w-full rounded-xl border border-gray-200 px-3 py-2.5 text-sm outline-none focus:border-brand'; @endphp
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5 max-w-5xl">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
        @csrf
        <h2 class="font-semibold">General &amp; Facebook Pixel</h2>
        <div><label class="text-sm font-medium">Shop name</label><input name="shop_name" value="{{ old('shop_name', $settings['shop_name']) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Monthly sales target (৳)</label><input type="number" name="monthly_target" value="{{ old('monthly_target', $settings['monthly_target']) }}" required class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Default Pixel ID</label><input name="default_pixel_id" value="{{ old('default_pixel_id', $settings['default_pixel_id']) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Conversions API token</label><input name="capi_token" value="{{ old('capi_token', $settings['capi_token']) }}" class="{{ $input }}"></div>
        <div><label class="text-sm font-medium">Test event code</label><input name="capi_test_code" value="{{ old('capi_test_code', $settings['capi_test_code']) }}" class="{{ $input }}"></div>
        <button class="rounded-xl bg-brand text-white px-6 py-2.5 text-sm font-medium">Save</button>
    </form>

    <div class="rounded-2xl bg-white border border-slate-200 p-5">
        <h2 class="font-semibold mb-3">Delivery charge by area</h2>
        <table class="w-full text-sm mb-4">
            @foreach ($areas as $a)
                <tr class="border-b border-gray-50"><td class="py-2">{{ $a->name }}</td><td>৳{{ number_format($a->charge) }}</td>
                    <td class="text-right"><form method="POST" action="{{ route('admin.settings.areas.destroy', $a) }}">@csrf @method('DELETE')<button class="text-red-500 text-xs">Remove</button></form></td></tr>
            @endforeach
        </table>
        <form method="POST" action="{{ route('admin.settings.areas.store') }}" class="flex gap-2">
            @csrf
            <input name="name" placeholder="Area name" required class="flex-1 rounded-xl border border-gray-200 px-3 py-2 text-sm">
            <input name="charge" type="number" min="0" placeholder="৳" required class="w-24 rounded-xl border border-gray-200 px-3 py-2 text-sm">
            <button class="rounded-xl bg-brand text-white px-4 text-sm font-medium">Add</button>
        </form>
    </div>
</div>
@endsection
