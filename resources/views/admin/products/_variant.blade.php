<div data-row class="grid grid-cols-2 sm:grid-cols-9 gap-2 items-center">
    <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $v['id'] ?? '' }}">
    <input name="variants[{{ $i }}][name]" value="{{ $v['name'] ?? '' }}" placeholder="Name (Black / L)" class="sm:col-span-2 rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <input name="variants[{{ $i }}][sku]" value="{{ $v['sku'] ?? '' }}" placeholder="SKU" class="rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <input name="variants[{{ $i }}][size]" value="{{ $v['size'] ?? '' }}" placeholder="Size" class="rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <input name="variants[{{ $i }}][color]" value="{{ $v['color'] ?? '' }}" placeholder="Color" class="rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <input name="variants[{{ $i }}][weight]" value="{{ $v['weight'] ?? '' }}" placeholder="Weight/Vol" class="rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <input type="number" step="0.01" name="variants[{{ $i }}][price]" value="{{ $v['price'] ?? '' }}" placeholder="Price" class="rounded-lg border border-gray-200 px-2 py-2 text-sm">
    <div class="flex gap-2 items-center">
        <input type="number" min="0" name="variants[{{ $i }}][stock]" value="{{ $v['stock'] ?? 0 }}" placeholder="Stock" class="w-full rounded-lg border border-gray-200 px-2 py-2 text-sm">
        <input type="hidden" name="variants[{{ $i }}][low_stock_limit]" value="{{ $v['low_stock_limit'] ?? 5 }}">
        <button type="button" data-remove class="text-red-500 text-lg leading-none" title="Remove">×</button>
    </div>
</div>
