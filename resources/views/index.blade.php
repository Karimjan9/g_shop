@php
    if (app()->bound('debugbar')) {
        app('debugbar')->disable();
    }
    $storefront['endpoints'] = [
        'orders' => route('orders.store', [], false),
        'custom_orders' => route('custom-orders.store', [], false),
        'feedback' => route('feedback.store', [], false),
        'language' => route('language.switch', ['locale' => '__locale__'], false),
    ];
@endphp
<!doctype html>
<html lang="{{ $storefront['locale'] }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $storefront['content']['hero']['text'] }}">
    <meta name="theme-color" content="#800827">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Gulzoda — {{ $storefront['content']['hero']['title'] }}">
    <meta property="og:description" content="{{ $storefront['content']['hero']['text'] }}">
    @if (!empty($storefront['products'][0]['images'][0]))
        <meta property="og:image" content="{{ url($storefront['products'][0]['images'][0]) }}">
    @endif
    <link rel="canonical" href="{{ url('/') }}">
    <title>Gulzoda — {{ $storefront['content']['hero']['title'] }}</title>
    <link rel="icon" href="{{ asset(config('optimized-images.favicon', 'brand/gulzoda-logo.png')) }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset(config('optimized-images.apple_touch_icon', 'brand/gulzoda-logo.png')) }}">
    @if (empty($storefront['content']['hero']['image']) && ($storefront['visibility']['hero'] ?? true) && config('optimized-images.hero'))
        <link rel="preload" as="image" type="image/webp" href="{{ asset(config('optimized-images.hero')) }}" fetchpriority="high">
    @endif
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">window.GULZODA_STOREFRONT = {{ Illuminate\Support\Js::from($storefront) }};</script>
    @vite('resources/js/storefront.js')
</head>
<body class="g-icon-skin g-nav-skin" data-variant="1" data-selected="true" data-side-ornament="islimiy" data-icon-concept="chok" data-nav-concept="dastxat">
    <div id="app"></div>
    <noscript><p>Gulzoda: JavaScript brauzeringizda yoqilgan bo‘lishi kerak.</p></noscript>
</body>
</html>
