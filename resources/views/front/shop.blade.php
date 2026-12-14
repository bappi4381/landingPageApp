<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $category ? $category->name.' | ' : '' }}Shop</title>
<style>
:root { --ink:#0F1B33; --muted:#64748b; --line:#e2e8f0; --brand:#2F6FED; --bg:#F4F6FA; }
* { box-sizing: border-box; }
body { margin:0; font-family: system-ui, 'Hind Siliguri', sans-serif; background:var(--bg); color:var(--ink); }
.wrap { max-width: 1100px; margin: 0 auto; padding: 24px 16px 48px; }
h1 { font-size: 1.6rem; margin: 0 0 4px; }
.sub { color: var(--muted); margin: 0 0 16px; }
.chips { display:flex; flex-wrap:wrap; gap:8px; margin: 0 0 20px; }
.chip { padding: 8px 14px; border-radius: 999px; border:1px solid var(--line); background:#fff; color:var(--ink); text-decoration:none; font-size:.9rem; }
.chip.on { background: var(--brand); border-color: var(--brand); color:#fff; }
form.s { display:flex; gap:8px; margin-bottom:16px; }
form.s input { flex:1; padding:10px 12px; border:1px solid var(--line); border-radius:10px; font-size:1rem; }
form.s button { padding:10px 16px; border:0; border-radius:10px; background:var(--brand); color:#fff; font-weight:600; }
.grid { display:grid; gap:16px; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
.card { display:block; background:#fff; border:1px solid var(--line); border-radius:16px; overflow:hidden; color:inherit; text-decoration:none; }
.card:hover { box-shadow: 0 4px 16px rgba(15,27,51,.1); }
.thumb { aspect-ratio: 4/3; background:#e8edf5; display:grid; place-items:center; color:var(--muted); font-size:2rem; position:relative; }
.thumb img { width:100%; height:100%; object-fit:cover; }
.body { padding: 12px 14px 14px; }
.name { font-weight:600; margin:0 0 4px; }
.price { font-weight:700; }
.old { color:var(--muted); text-decoration:line-through; font-size:.85rem; margin-left:6px; }
.sold { position:absolute; top:8px; left:8px; background:#b91c1c; color:#fff; font-size:.75rem; padding:3px 8px; border-radius:999px; }
.empty { text-align:center; color:var(--muted); padding:48px 0; }
.pager { margin-top: 24px; display:flex; gap:8px; justify-content:center; }
.pager a, .pager span { padding:8px 12px; border:1px solid var(--line); border-radius:8px; background:#fff; text-decoration:none; color:var(--ink); }
</style>
</head>
<body>
<main class="wrap">
    <h1>{{ $category?->name ?? 'Shop' }}</h1>
    <p class="sub">{{ $pages->total() }} {{ $pages->total() === 1 ? 'product' : 'products' }}</p>

    <nav class="chips" aria-label="Categories">
        <a class="chip {{ $category ? '' : 'on' }}" href="{{ route('shop') }}">All</a>
        @foreach ($siblings as $c)
            <a class="chip {{ $category && ($category->id === $c->id || $category->parent_id === $c->id) ? 'on' : '' }}" href="{{ route('shop.category', $c->slug) }}">{{ $c->name }}</a>
        @endforeach
    </nav>
    @if ($category && $top->isNotEmpty())
        <nav class="chips" aria-label="Sub-categories">
            @foreach ($top as $c)<a class="chip" href="{{ route('shop.category', $c->slug) }}">{{ $c->name }}</a>@endforeach
        </nav>
    @endif

    <form class="s" method="GET" role="search"><input type="search" name="q" value="{{ request('q') }}" placeholder="Search"><button>Search</button></form>

    @if ($pages->isEmpty())
        <p class="empty">Kono product paoa jayni.</p>
    @else
        <div class="grid">
            @foreach ($pages as $page)
                @php $p = $page->product; $sale = $p->offer_price; @endphp
                <a class="card" href="{{ route('page.show', $page->slug) }}">
                    <div class="thumb">
                        @if ($p->image)<img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" loading="lazy">@else<span aria-hidden="true">🛍</span>@endif
                        @if ($p->isOutOfStock())<span class="sold">Out of stock</span>@endif
                    </div>
                    <div class="body">
                        <p class="name">{{ $page->title }}</p>
                        <span class="price">৳{{ number_format($p->sellingPrice()) }}</span>@if ($sale)<span class="old">৳{{ number_format($p->price) }}</span>@endif
                    </div>
                </a>
            @endforeach
        </div>
        <div class="pager">
            @if ($pages->previousPageUrl())<a href="{{ $pages->previousPageUrl() }}">&larr; Prev</a>@endif
            @if ($pages->hasPages())<span>{{ $pages->currentPage() }} / {{ $pages->lastPage() }}</span>@endif
            @if ($pages->nextPageUrl())<a href="{{ $pages->nextPageUrl() }}">Next &rarr;</a>@endif
        </div>
    @endif
</main>
</body>
</html>
