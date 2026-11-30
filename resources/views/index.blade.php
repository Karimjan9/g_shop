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
    <link rel="icon" href="{{ asset('brand/gulzoda-logo.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('brand/gulzoda-logo.png') }}">
    <link rel="stylesheet" href="{{ asset('storefront/gulzoda.css') }}?v={{ filemtime(public_path('storefront/gulzoda.css')) }}">
    <link rel="stylesheet" href="{{ asset('storefront/hero-layout.css') }}?v={{ filemtime(public_path('storefront/hero-layout.css')) }}">
    <link rel="stylesheet" href="{{ asset('storefront/footer-variants.css') }}?v={{ filemtime(public_path('storefront/footer-variants.css')) }}">
    <link rel="stylesheet" href="{{ asset('storefront/side-ornaments.css') }}?v={{ filemtime(public_path('storefront/side-ornaments.css')) }}">
    <link rel="stylesheet" href="{{ asset('storefront/nav-concepts.css') }}?v={{ filemtime(public_path('storefront/nav-concepts.css')) }}">
    <link rel="stylesheet" href="{{ asset('storefront/icon-concepts.css') }}?v={{ filemtime(public_path('storefront/icon-concepts.css')) }}">
    <script>window.GULZODA_STOREFRONT = {{ Illuminate\Support\Js::from($storefront) }};</script>
    <script type="module" src="{{ asset('storefront/gulzoda.js') }}?v={{ filemtime(public_path('storefront/gulzoda.js')) }}"></script>
    <script type="module" src="{{ asset('storefront/side-ornaments-preview.js') }}?v={{ filemtime(public_path('storefront/side-ornaments-preview.js')) }}"></script>
    <script type="module" src="{{ asset('storefront/nav-concepts-preview.js') }}?v={{ filemtime(public_path('storefront/nav-concepts-preview.js')) }}"></script>
    <script type="module" src="{{ asset('storefront/icon-concepts-preview.js') }}?v={{ filemtime(public_path('storefront/icon-concepts-preview.js')) }}"></script>
</head>
<body class="g-icon-skin g-nav-skin" data-variant="1" data-selected="true" data-side-ornament="islimiy" data-icon-concept="chok" data-nav-concept="dastxat">
    <div id="app"></div>
    <noscript><p>Gulzoda: JavaScript brauzeringizda yoqilgan bo‘lishi kerak.</p></noscript>
</body>
</html>
