<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->seo_title ?: $page->title }}</title>
    @if ($page->seo_description)<meta name="description" content="{{ $page->seo_description }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anek+Bangla:wght@600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}?v={{ @filemtime(public_path('css/landing.css')) }}">
    @if ($pixelId)
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '{{ $pixelId }}');
            fbq('track', 'PageView');
            fbq('track', 'ViewContent', { content_name: @json($product->name), value: {{ $product->sellingPrice() }}, currency: 'BDT' });
        </script>
    @endif
</head>
<body>
@php
    $price = $product->sellingPrice();
    $hasOffer = $product->offer_price && $product->price > $price;
    $hasCod = (bool) $methods->firstWhere('type', 'cod');
    $hero = $sections->firstWhere('type', 'hero');
    $gallery = $sections->firstWhere('type', 'gallery');
    $heroImage = ($hero->content['image'] ?? null) ?: ($gallery->content['items'][0] ?? null);
    $minCharge = $areas->min('charge');
@endphp
@if ($page->status !== 'published')
    <div class="draft">Draft preview: customer-ra eta dekhbe na</div>
@endif

<header class="bar">
    <div class="wrap bar-in">
        <strong class="bar-name">{{ $product->name }}</strong>
        <span class="bar-price">৳{{ number_format($price) }}</span>
        <a href="#order" class="btn btn-sm">অর্ডার করুন</a>
    </div>
</header>

<main>
@foreach ($sections as $s)
    @php $c = $s->content ?? []; $items = $c['items'] ?? []; $title = $c['title'] ?? ''; $body = $c['body'] ?? ''; @endphp
    @switch($s->type)
        @case('hero')
            <section class="hero">
                <div class="wrap hero-in {{ $heroImage ? 'has-media' : '' }}">
                    @if ($heroImage)
                        <div class="hero-media">
                            <img src="{{ \App\Models\PageSection::imageUrl($heroImage) }}" alt="{{ $product->name }}" fetchpriority="high">
                        </div>
                    @endif
                    <div class="hero-text">
                        <h1>{{ $title ?: $page->headline }}</h1>
                        @if ($body ?: $page->subheadline)<p class="lead">{{ $body ?: $page->subheadline }}</p>@endif
                        <p class="price">
                            <span>৳{{ number_format($price) }}</span>
                            @if ($hasOffer)
                                <del>৳{{ number_format($product->price) }}</del>
                                <em>৳{{ number_format($product->price - $price) }} সাশ্রয়</em>
                            @endif
                        </p>
                        <a href="#order" class="btn btn-lg">এখনই অর্ডার করুন</a>
                        <ul class="trust">
                            @if ($product->isDigital())
                                <li>পেমেন্ট যাচাই হলে অনলাইনে অ্যাক্সেস</li>
                            @else
                                @if ($hasCod)<li>ক্যাশ অন ডেলিভারি আছে</li>@endif
                                @if ($minCharge !== null)<li>ডেলিভারি চার্জ ৳{{ number_format($minCharge) }} থেকে</li>@endif
                            @endif
                        </ul>
                    </div>
                </div>
            </section>
            @break

        @case('video')
            @php $video = \App\Models\PageSection::video($body); @endphp
            @if ($video)
                <section class="block">
                    <div class="wrap narrow">
                        @if ($title)<h2>{{ $title }}</h2>@endif
                        <div class="video {{ $video['tall'] ? 'tall' : '' }}">
                            @if ($video['type'] === 'file')
                                <video src="{{ $video['src'] }}" controls playsinline preload="metadata"></video>
                            @else
                                <iframe src="{{ $video['src'] }}" title="{{ $product->name }}" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                            @endif
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('features')
            @if ($items)
                <section class="block">
                    <div class="wrap">
                        <h2>{{ $title ?: 'বিশেষত্ব' }}</h2>
                        <ul class="features">@foreach ($items as $i)<li>{{ $i }}</li>@endforeach</ul>
                    </div>
                </section>
            @endif
            @break

        @case('gallery')
            @if ($items)
                <section class="block">
                    <div class="wrap">
                        <h2>{{ $title ?: 'ছবিতে দেখুন' }}</h2>
                        <div class="gallery">
                            @foreach ($items as $img)<img src="{{ \App\Models\PageSection::imageUrl($img) }}" alt="{{ $product->name }}" loading="lazy">@endforeach
                        </div>
                    </div>
                </section>
            @endif
            @break

        @case('offer')
            <section class="offer">
                <div class="wrap narrow">
                    <h2>{{ $title ?: 'সীমিত সময়ের অফার' }}</h2>
                    @if ($body)<p>{{ $body }}</p>@endif
                    @if ($page->offer_ends_at && $page->offer_ends_at->isFuture())
                        <div id="timer" class="timer" data-end="{{ $page->offer_ends_at->toIso8601String() }}">
                            <div><b data-u="d">00</b><span>দিন</span></div>
                            <div><b data-u="h">00</b><span>ঘণ্টা</span></div>
                            <div><b data-u="m">00</b><span>মিনিট</span></div>
                            <div><b data-u="s">00</b><span>সেকেন্ড</span></div>
                        </div>
                    @endif
                    <a href="#order" class="btn btn-lg">অফারটি নিন</a>
                </div>
            </section>
            @break

        @case('reviews')
            @if ($items)
                <section class="block">
                    <div class="wrap">
                        <h2>{{ $title ?: 'কাস্টমারদের মতামত' }}</h2>
                        <div class="reviews">@foreach ($items as $r)<blockquote>{{ $r }}</blockquote>@endforeach</div>
                    </div>
                </section>
            @endif
            @break

        @case('faq')
            @if ($items)
                <section class="block">
                    <div class="wrap narrow">
                        <h2>{{ $title ?: 'সাধারণ প্রশ্ন' }}</h2>
                        @foreach ($items as $f)
                            @php [$question, $answer] = array_pad(explode('|', $f, 2), 2, ''); @endphp
                            <details><summary>{{ trim($question) }}</summary><p>{{ trim($answer) }}</p></details>
                        @endforeach
                    </div>
                </section>
            @endif
            @break
    @endswitch
@endforeach

{{-- Order form (always last) --}}
<section id="order" class="order">
    <div class="wrap">
        <h2>অর্ডার করুন</h2>
        @if ($errors->any())<div class="alert" role="alert">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif

        @if ($soldOut)
            <p class="notice">Out of stock</p>
        @elseif ($methods->isEmpty())
            <p class="notice">এই মুহূর্তে অর্ডার নেওয়া বন্ধ আছে।</p>
        @else
        <form method="POST" action="{{ route('checkout', $page->slug) }}" id="orderForm" class="checkout" onfocusin="window.fbq && !window._ic && (window._ic = 1, fbq('track','InitiateCheckout'))">
            @csrf
            <div class="panel">
                <h3>আপনার তথ্য</h3>
                <label>নাম<input name="name" value="{{ old('name') }}" autocomplete="name" required></label>
                <label>মোবাইল নম্বর<input name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" inputmode="numeric" autocomplete="tel" required></label>
                @if ($product->isDigital())
                    <label>ইমেইল (এখানে লিংক পাঠানো হবে)<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
                @else
                    <div class="row">
                        <label>অপশন
                            <select name="variant_id" required id="variant">
                                <option value="">বাছাই করুন</option>
                                @foreach ($product->variants as $v)
                                    <option value="{{ $v->id }}" data-price="{{ $v->price() }}" @disabled($v->stock <= 0) @selected(old('variant_id') == $v->id)>{{ $v->name }} — ৳{{ number_format($v->price()) }}{{ $v->stock <= 0 ? ' (Out of stock)' : '' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>পরিমাণ<input type="number" name="quantity" min="1" max="20" value="{{ old('quantity', 1) }}" id="qty"></label>
                    </div>
                    <label>পূর্ণ ঠিকানা<textarea name="address" rows="3" autocomplete="street-address" required>{{ old('address') }}</textarea></label>
                    <label>এলাকা
                        <select name="area" required id="area">
                            <option value="">বাছাই করুন</option>
                            @foreach ($areas as $a)<option value="{{ $a->name }}" data-charge="{{ $a->charge }}" @selected(old('area') === $a->name)>{{ $a->name }} (ডেলিভারি ৳{{ number_format($a->charge) }})</option>@endforeach
                        </select>
                    </label>
                @endif
            </div>

            <div class="panel pay">
                <h3>পেমেন্ট পদ্ধতি</h3>
                <div class="methods">
                    @foreach ($methods as $m)
                        <label class="method"><input type="radio" name="payment_method" value="{{ $m->type }}" required @checked(old('payment_method', $methods->first()->type) === $m->type)> {{ $m->label }}</label>
                    @endforeach
                </div>
                @if ($methods->firstWhere('type', 'manual'))
                    @php $manual = $methods->firstWhere('type', 'manual'); @endphp
                    <div id="manualBox" class="manual" hidden>
                        <p>Send Money করুন: <strong>{{ $manual->credentials['number'] ?? '' }}</strong></p>
                        <p>{{ $manual->credentials['instructions'] ?? '' }}</p>
                        <input name="trx_id" value="{{ old('trx_id') }}" placeholder="TrxID" aria-label="TrxID">
                        <small>Manual পেমেন্ট এডমিন যাচাই করার পর ডেলিভারি হবে।</small>
                    </div>
                @endif

                <dl class="summary">
                    <div><dt>পণ্যের দাম</dt><dd id="subtotal">৳{{ number_format($price) }}</dd></div>
                    @unless ($product->isDigital())<div><dt>ডেলিভারি চার্জ</dt><dd id="charge">এলাকা বাছাই করুন</dd></div>@endunless
                    <div class="grand"><dt>সর্বমোট</dt><dd id="total">৳{{ number_format($price) }}</dd></div>
                </dl>
                <button class="btn btn-lg">অর্ডার কনফার্ম করুন</button>
            </div>
        </form>
        @endif
    </div>
</section>
</main>

<div class="dock" id="dock">
    <span>৳{{ number_format($price) }}</span>
    <a href="#order" class="btn">অর্ডার করুন</a>
</div>

<script>
    // Show the TrxID box for manual payment
    const radios = document.querySelectorAll('input[name=payment_method]');
    const box = document.getElementById('manualBox');
    const syncPay = () => { if (box) box.hidden = ![...radios].some(r => r.checked && r.value === 'manual'); };
    radios.forEach(r => r.addEventListener('change', syncPay)); syncPay();

    // Live total (display only: the server recalculates the real price)
    const $ = id => document.getElementById(id);
    const v = $('variant'), a = $('area'), q = $('qty');
    const base = {{ $price }};
    const money = n => '৳' + Math.round(n).toLocaleString('en-US');
    const picked = (el, key) => el && el.selectedOptions[0] ? el.selectedOptions[0].dataset[key] : undefined;
    const calc = () => {
        if (!$('total')) return;
        const sub = Number(picked(v, 'price') || base) * (q ? +q.value || 1 : 1);
        const charge = picked(a, 'charge');
        $('subtotal').textContent = money(sub);
        if ($('charge') && charge !== undefined) $('charge').textContent = money(charge);
        else if ($('charge')) $('charge').textContent = 'এলাকা বাছাই করুন';
        $('total').textContent = money(sub + Number(charge || 0));
    };
    [v, a, q].forEach(el => el && el.addEventListener('input', calc)); calc();

    // Offer countdown
    const tm = $('timer');
    if (tm) {
        const end = new Date(tm.dataset.end).getTime();
        const tick = () => {
            const s = Math.max(0, Math.floor((end - Date.now()) / 1000));
            const left = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
            tm.querySelectorAll('[data-u]').forEach(el => el.textContent = String(left[el.dataset.u]).padStart(2, '0'));
        };
        tick(); setInterval(tick, 1000);
    }

    // Hide the phone order bar while the order form is on screen
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([e]) => $('dock').classList.toggle('off', e.isIntersecting)).observe($('order'));
    }
</script>
</body>
</html>
