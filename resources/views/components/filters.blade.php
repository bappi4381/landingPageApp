{{--
    One filter bar for every list page.
    search:  placeholder of the search box
    selects: [name => ['label' => ..., 'options' => [value => text], 'blank' => 'All ...' or null]]
    keep:    query keys to carry over (tabs)
--}}
@props(['search' => 'Search…', 'selects' => [], 'keep' => [], 'total' => null, 'noun' => 'results', 'dates' => false])
@php
    $chips = [];
    if (filled(request('q'))) $chips['q'] = 'Search: '.request('q');
    foreach ($selects as $name => $s) {
        if ($name !== 'sort' && filled(request($name)) && isset($s['options'][request($name)])) $chips[$name] = $s['label'].': '.$s['options'][request($name)];
    }
    foreach (['from' => 'From', 'to' => 'To'] as $k => $l) if ($dates && filled(request($k))) $chips[$k] = "$l ".request($k);
    $without = fn ($key) => request()->url().'?'.http_build_query(request()->except($key, 'page'));
@endphp
<div class="card mb-4 p-3">
    <form method="GET" role="search" class="flex flex-wrap items-end gap-2">
        @foreach ($keep as $k) @if (filled(request($k)))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
        <label class="relative min-w-[220px] flex-1">
            <span class="sr-only">Search</span>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-3 h-4 w-4 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" class="field w-full pl-9">
        </label>
        @foreach ($selects as $name => $s)
            <select name="{{ $name }}" aria-label="{{ $s['label'] }}" class="field" onchange="this.form.submit()">
                @if (array_key_exists('blank', $s))<option value="">{{ $s['blank'] }}</option>@endif
                @foreach ($s['options'] as $value => $text)<option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>@endforeach
            </select>
        @endforeach
        @if ($dates)
            <label class="flex items-center gap-1 text-xs text-slate-500">From <input type="date" name="from" value="{{ request('from') }}" class="field"></label>
            <label class="flex items-center gap-1 text-xs text-slate-500">To <input type="date" name="to" value="{{ request('to') }}" class="field"></label>
        @endif
        <button class="btn-primary">Search</button>
        {{ $slot }}
    </form>
    @if ($chips || $total !== null)
        <div class="mt-3 flex flex-wrap items-center gap-2">
            @foreach ($chips as $key => $text)<a href="{{ $without($key) }}" class="chip" aria-label="Remove filter {{ $text }}">{{ $text }} <span aria-hidden="true">✕</span></a>@endforeach
            @if ($chips)<a href="{{ request()->url() }}" class="text-xs font-medium text-slate-500 underline">Clear all</a>@endif
            @if ($total !== null)<span class="ml-auto text-sm text-slate-500"><strong class="text-ink">{{ number_format($total) }}</strong> {{ $noun }}</span>@endif
        </div>
    @endif
</div>
