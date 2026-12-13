<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ধন্যবাদ</title>
    <link rel="stylesheet" href="{{ asset('css/sellpage.css') }}?v={{ @filemtime(public_path('css/sellpage.css')) }}">
    @if ($pixelId)
        <script>
            !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '{{ $pixelId }}');
            fbq('track', 'PageView');
            {{-- Purchase fires for paid orders and COD. Use the order id as event_id so a server-side Conversions API call can be de-duplicated. --}}
            @if ($order->payment_status === 'paid' || $order->payment_method === 'cod')
                fbq('track', 'Purchase', { value: {{ $order->total }}, currency: 'BDT' }, { eventID: 'order-{{ $order->id }}' });
            @endif
        </script>
    @endif
</head>
<body class="bg-brand-50 antialiased text-gray-800">
<div class="max-w-md mx-auto px-4 py-12">
    <div class="rounded-3xl bg-white p-8 shadow-sm text-center">
        <div class="mx-auto mb-4 grid place-items-center w-14 h-14 rounded-full bg-green-100 text-green-600 text-2xl">✔</div>
        <h1 class="text-xl font-bold">ধন্যবাদ, {{ $order->name }}!</h1>
        <p class="mt-1 text-gray-500 text-sm">অর্ডার নম্বর <strong>#{{ $order->number }}</strong> · মোট ৳{{ number_format($order->total) }}</p>

        @if ($order->delivery && $order->delivery->type === 'digital')
            <a href="{{ route('download', $order->delivery->token) }}" class="mt-6 block rounded-2xl bg-brand-500 text-white font-semibold py-3.5">ডাউনলোড / অ্যাক্সেস করুন</a>
            @if ($licenseKey)<p class="mt-4 rounded-xl bg-gray-50 p-3 text-sm">License key: <code class="font-semibold">{{ $licenseKey }}</code></p>@endif
        @elseif ($order->isDigital())
            <p class="mt-6 rounded-xl bg-amber-50 p-3 text-sm text-amber-700">পেমেন্ট যাচাই হলে ডাউনলোড লিংক এখানে ও ইমেইলে পাবেন।</p>
        @else
            <p class="mt-6 rounded-xl bg-brand-50 p-3 text-sm text-brand-800">আমরা শীঘ্রই ফোন করে অর্ডার কনফার্ম করব।</p>
        @endif
    </div>
</div>
</body>
</html>
