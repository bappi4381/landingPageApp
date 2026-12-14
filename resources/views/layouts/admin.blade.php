<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/sellpage.css') }}?v={{ @filemtime(public_path('css/sellpage.css')) }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="bg-canvas font-sans text-ink antialiased">
@php
    $user = auth()->user();
    $isAdmin = $user?->role === 'admin';
    // [label, route, icon, visible, active pattern]
    $groups = [
        'Overview' => [['Dashboard', 'admin.dashboard', 'home', true, 'admin.dashboard'], ['Reports', 'admin.reports', 'chart', $isAdmin, 'admin.reports']],
        'Sales' => [['Orders', 'admin.orders.index', 'orders', true, 'admin.orders.*'], ['Customers', 'admin.customers.index', 'users', true, 'admin.customers.*'], ['Landing pages', 'admin.pages.index', 'pages', $isAdmin, 'admin.pages.*']],
        'Catalog' => [['Products', 'admin.products.index', 'box', $isAdmin, 'admin.products.*'], ['Categories', 'admin.categories.index', 'tag', $isAdmin, 'admin.categories.*'], ['Inventory', 'admin.inventory.index', 'layers', true, 'admin.inventory.*']],
        'Setup' => [['Payment settings', 'admin.payments.edit', 'card', $isAdmin, 'admin.payments.*'], ['Settings', 'admin.settings.edit', 'cog', $isAdmin, 'admin.settings.*']],
    ];
@endphp
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside id="side" class="hidden lg:flex w-60 overflow-y-auto shrink-0 flex-col bg-pine text-white px-4 py-5 sticky top-0 h-screen">
        <div class="side-head flex items-center justify-between gap-2 mb-6">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-2">
            <span class="grid place-items-center w-9 h-9 rounded-xl bg-brand text-white font-bold">S</span>
            <span class="lbl text-lg font-bold">{{ config('app.name') }}</span>
        </a>
            <button type="button" id="sideBtn" aria-label="Menu choto/boro korun" aria-expanded="true" class="grid place-items-center w-9 h-9 shrink-0 rounded-lg border border-white/25 hover:bg-white/10">☰</button>
        </div>
        @foreach ($groups as $group => $items)
            @continue(! collect($items)->contains(fn ($i) => $i[3]))
            <nav class="mb-4 space-y-0.5" aria-label="{{ $group }}">
                <p class="lbl mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $group }}</p>
                @foreach ($items as [$label, $route, $icon, $show, $match])
                    @if ($show)
                        <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($match) ? 'active' : '' }}" @if(request()->routeIs($match)) aria-current="page" @endif>
                            <x-icon :name="$icon" /> <span class="lbl">{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>
        @endforeach
        <div class="mt-auto border-t border-white/10 pt-3">
            <div class="flex items-center gap-3 px-2 pb-2">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/15 text-sm font-semibold">{{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}</span>
                <div class="lbl min-w-0 leading-tight"><p class="truncate text-sm font-semibold">{{ $user->name ?? '' }}</p><p class="text-xs capitalize text-slate-400">{{ $user->role ?? '' }}</p></div>
            </div>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/70 hover:bg-white/10"><x-icon name="logout" /> <span class="lbl">Log out</span></button>
            </form>
        </div>
    </aside>

    <div class="flex-1 min-w-0">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 mb-5 flex items-center gap-3 border-b border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:px-8">
            <div class="min-w-0"><h1 class="truncate text-lg font-semibold leading-tight">@yield('heading', 'Dashboard')</h1><p class="hidden text-xs text-slate-400 sm:block">{{ now()->format('l, d F Y') }}</p></div>
            <button type="button" id="searchBtn" class="ml-auto flex h-10 items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm text-slate-500 hover:border-brand-300 md:w-80" aria-haspopup="dialog">
                <x-icon name="search" class="h-4 w-4" />
                <span class="hidden flex-1 text-left md:block">Search orders, customers…</span>
                <kbd class="hidden rounded border border-slate-200 bg-white px-1.5 text-xs md:block">Ctrl K</kbd>
                <span class="sr-only md:hidden">Search</span>
            </button>
            @if ($isAdmin)<a href="{{ route('admin.pages.create') }}" class="btn-primary hidden sm:inline-flex"><x-icon name="plus" class="h-4 w-4" /> New page</a>@endif
            <div class="flex items-center gap-2 border-l border-slate-200 pl-3">
                <span class="grid h-9 w-9 place-items-center rounded-full bg-brand-100 text-sm font-semibold text-brand-700">{{ strtoupper(substr($user->name ?? 'A', 0, 1)) }}</span>
                <div class="hidden leading-tight sm:block">
                    <p class="text-sm font-semibold">{{ $user->name ?? '' }}</p>
                    <p class="text-xs capitalize text-slate-400">{{ $user->role ?? '' }}</p>
                </div>
            </div>
        </header>

        <nav class="flex gap-2 overflow-x-auto px-4 pb-3 text-sm lg:hidden">
            @foreach (collect($groups)->flatten(1) as [$label, $route, $icon, $show, $match])
                @if ($show)<a href="{{ route($route) }}" class="shrink-0 rounded-full px-4 py-2 {{ request()->routeIs($match) ? 'bg-pine text-white' : 'bg-white' }}">{{ $label }}</a>@endif
            @endforeach
        </nav>
        <main class="px-4 sm:px-8 pb-10">
            @if (session('success'))
                <div data-flash class="flash mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800" role="status"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-green-600 text-xs text-white" aria-hidden="true">✓</span><span class="flex-1">{{ session('success') }}</span><button type="button" class="text-green-700/70 hover:text-green-900" onclick="this.parentElement.remove()" aria-label="Dismiss">✕</button></div>
            @endif
            @if (session('error'))
                <div class="flash mb-4 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-red-600 text-xs text-white" aria-hidden="true">!</span><span class="flex-1">{{ session('error') }}</span><button type="button" class="text-red-700/70 hover:text-red-900" onclick="this.parentElement.remove()" aria-label="Dismiss">✕</button></div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">
                    <ul class="list-disc ml-4">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script>
(() => {
    const btn = document.getElementById('sideBtn'), root = document.documentElement;
    const set = mini => {
        root.classList.toggle('mini', mini);
        btn.setAttribute('aria-expanded', !mini);
        document.querySelectorAll('#side nav a, #side form button').forEach(el => el.title = mini ? el.textContent.trim() : '');
    };
    try { set(localStorage.getItem('sideMini') === '1'); } catch (e) {}
    btn.addEventListener('click', () => {
        set(!root.classList.contains('mini'));
        try { localStorage.setItem('sideMini', root.classList.contains('mini') ? '1' : '0'); } catch (e) {}
    });
})();
</script>
<script>
// Tables turn into cards on phones: each cell gets its column name as a label.
document.querySelectorAll('main table.data-table').forEach(t => {
    const heads = [...t.querySelectorAll('thead th')].map(th => th.textContent.trim());
    if (!heads.length) return;
    t.classList.add('stack');
    t.querySelectorAll('tbody tr').forEach(tr => [...tr.children].forEach((td, i) => {
        if (td.colSpan > 1) { td.classList.add('stack-full'); return; }
        if (!heads[i]) return;
        td.dataset.label = heads[i];
        // Move (not copy) the cell's content into one wrapper so listeners stay attached and <br> lines stay together.
        const cell = document.createElement('span');
        cell.className = 'cell';
        while (td.firstChild) cell.appendChild(td.firstChild);
        td.appendChild(cell);
    }));
});
// Success messages fade away by themselves.
document.querySelectorAll('[data-flash]').forEach(el => setTimeout(() => { el.style.transition = 'opacity .4s'; el.style.opacity = 0; setTimeout(() => el.remove(), 450); }, 6000));
</script>
<x-search-palette />
</body>
</html>
