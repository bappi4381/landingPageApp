{{--
    One filter bar for every list page: big search, labelled filter fields, removable chips, result count.
    search:  placeholder of the search box
    selects: [name => ['label' => ..., 'options' => [value => text], 'blank' => 'All ...' or null]]
    keep:    query keys to carry over (tabs)
    Press "/" anywhere on the page to jump to the search box.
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
    $hasFields = count($selects) > 0 || $dates;
@endphp
<div class="fbar card mb-4">
    <form method="GET" role="search">
        @foreach ($keep as $k) @if (filled(request($k)))<input type="hidden" name="{{ $k }}" value="{{ request($k) }}">@endif @endforeach
        <div class="fbar-top">
            <label class="fbar-search">
                <span class="sr-only">Search</span>
                <x-icon name="search" class="fbar-icon" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" autocomplete="off" data-fbar-search>
                @if (filled(request('q')))
                    <a href="{{ $without('q') }}" class="fbar-x" aria-label="Clear search">✕</a>
                @else
                    <kbd class="fbar-kbd" aria-hidden="true">/</kbd>
                @endif
            </label>
            <button class="btn-primary">Search</button>
            {{ $slot }}
        </div>
        @if ($hasFields)
            <div class="fbar-grid">
                @foreach ($selects as $name => $s)
                    <label class="fl">
                        <span>{{ $s['label'] }}</span>
                        <select name="{{ $name }}" class="{{ $name !== 'sort' && filled(request($name)) ? 'is-set' : '' }}" onchange="this.form.submit()">
                            @if (array_key_exists('blank', $s))<option value="">{{ $s['blank'] }}</option>@endif
                            @foreach ($s['options'] as $value => $text)<option value="{{ $value }}" @selected((string) request($name) === (string) $value)>{{ $text }}</option>@endforeach
                        </select>
                    </label>
                @endforeach
                @if ($dates)
                    <label class="fl"><span>From</span><input type="date" name="from" value="{{ request('from') }}" class="{{ filled(request('from')) ? 'is-set' : '' }}"></label>
                    <label class="fl"><span>To</span><input type="date" name="to" value="{{ request('to') }}" class="{{ filled(request('to')) ? 'is-set' : '' }}"></label>
                @endif
            </div>
        @endif
    </form>
    @if ($chips || $total !== null)
        <div class="fbar-foot">
            @foreach ($chips as $key => $text)<a href="{{ $without($key) }}" class="chip" aria-label="Remove filter {{ $text }}">{{ $text }} <span aria-hidden="true">✕</span></a>@endforeach
            @if ($chips)<a href="{{ request()->url() }}" class="text-xs font-medium text-slate-500 underline">Clear all</a>@endif
            @if ($total !== null)<span class="ml-auto text-sm text-slate-500"><strong class="text-ink">{{ number_format($total) }}</strong> {{ $noun }}</span>@endif
        </div>
    @endif
</div>
<script>
document.addEventListener('keydown', e => {
    if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.target.matches('input, textarea, select, [contenteditable]')) return;
    const box = document.querySelector('[data-fbar-search]');
    if (box) { e.preventDefault(); box.focus(); box.select(); }
});
</script>
