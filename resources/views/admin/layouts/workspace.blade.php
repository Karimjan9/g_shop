<!DOCTYPE html>
<html lang="uz" data-theme="atelier">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#800827">
    <title>{{ ($pageTitle ?? 'Boshqaruv') . ' | Gulzoda atelyesi' }}</title>
    <link rel="icon" href="{{ asset('brand/gulzoda-logo.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('brand/gulzoda-logo.png') }}">
    <script>
        (() => {let theme = 'atelier';try {if (localStorage.getItem('gulzoda-admin-theme') === 'nocturne') theme = 'nocturne';} catch {}document.documentElement.dataset.theme = theme;document.documentElement.style.colorScheme = theme === 'nocturne' ? 'dark' : 'light';})();
    </script>
    @vite(['resources/js/admin.js'])
    @livewireStyles
</head>
<body class="admin-app admin-workspace">
    @php
        $navigation = \App\Admin\Support\AdminNavigation::groups();
        $activeKey = $currentPage ?? null;
    @endphp
    <a class="admin-skip" href="#admin-main">Asosiy qismga o‘tish</a>
    <div class="admin-shell" x-data="{ sidebarOpen: false, navQuery: '' }" @keydown.escape.window="sidebarOpen = false" x-effect="document.body.classList.toggle('admin-navigation-open', sidebarOpen)">
        <div class="admin-mobile-backdrop" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" aria-hidden="true"></div>
        <aside id="admin-navigation" class="admin-sidebar" :class="{ 'is-open': sidebarOpen }" aria-label="Boshqaruv menyusi">
            <a class="admin-workspace-brand" href="{{ route('admin.dashboard', [], false) }}">
                <img class="admin-workspace-logo" src="{{ asset('brand/gulzoda-logo.png') }}" alt="Gulzoda — kashtachilik atelyesi" width="1254" height="1254">
                <span class="admin-brand-caption">Atelye<br>boshqaruvi</span>
            </a>
            <button type="button" class="admin-mobile-close" @click="sidebarOpen = false" aria-label="Menyuni yopish">×</button>
            <label class="admin-navigation-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" x-model="navQuery" placeholder="Bo‘limni topish…" aria-label="Menyudan bo‘lim qidirish" autocomplete="off">
            </label>
            <nav class="admin-sidebar-scroll" aria-label="Admin bo‘limlari">
                <a class="admin-nav-link admin-dashboard-link {{ $activeKey === 'dashboard' ? 'is-active' : '' }}" href="{{ route('admin.dashboard', [], false) }}" @if($activeKey === 'dashboard') aria-current="page" @endif>
                    <x-admin.nav-icon name="dashboard" /><span>Boshqaruv paneli</span>
                </a>
                @foreach ($navigation as $group => $items)
                    @php
                        $isGroupOpen = in_array($group, ['Savdo', 'Katalog'], true) || collect($items)->contains(fn ($item) => $activeKey === $item['key']);
                        $groupSlug = \Illuminate\Support\Str::slug($group);
                        $groupSearch = mb_strtolower($group.' '.implode(' ', array_column($items, 'label')));
                    @endphp
                    <section class="admin-nav-group" x-data="{ open: @js($isGroupOpen) }" x-show="!navQuery.trim() || @js($groupSearch).includes(navQuery.trim().toLocaleLowerCase())">
                        <button type="button" class="admin-nav-group-head" @click="open = !open" :aria-expanded="Boolean(open || navQuery.trim()).toString()" aria-controls="nav-group-{{ $groupSlug }}">
                            <span>{{ $group }}</span><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" :class="{ 'is-open': open || navQuery.trim() }"><path d="m6 8 4 4 4-4"/></svg>
                        </button>
                        <div id="nav-group-{{ $groupSlug }}" class="admin-nav-stack" x-show="open || navQuery.trim()" x-cloak>
                            @foreach ($items as $item)
                                <a href="{{ route('admin.resources.index', ['resource' => $item['key']], false) }}" class="admin-nav-link {{ $activeKey === $item['key'] ? 'is-active' : '' }}" x-show="!navQuery.trim() || @js(mb_strtolower($group.' '.$item['label'])).includes(navQuery.trim().toLocaleLowerCase())" @if($activeKey === $item['key']) aria-current="page" @endif>
                                    <x-admin.nav-icon :name="$item['key']" /><span>{{ $item['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
                <p class="admin-nav-search-help" x-show="navQuery.trim()" x-cloak>Topilmasa, boshqa so‘z bilan qidiring.</p>
            </nav>
            <div class="admin-sidebar-footer">
                <a href="{{ route('home', [], false) }}" target="_blank" rel="noopener">Saytni ko‘rish <span aria-hidden="true">↗</span></a>
                <small>Kashtachilik atelyesi</small>
            </div>
        </aside>
        <div class="admin-shell-main">
            <header class="admin-shell-header">
                <div class="admin-header-title">
                    <button type="button" class="admin-menu-toggle" @click="sidebarOpen = true" :aria-expanded="sidebarOpen.toString()" aria-controls="admin-navigation"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg><span class="sr-only">Menyu</span></button>
                    <div><p class="admin-breadcrumb"><a href="{{ route('admin.dashboard', [], false) }}">Boshqaruv</a>@if($activeKey !== 'dashboard')<span aria-hidden="true">/</span><span>{{ $resource['label'] ?? $pageTitle ?? '' }}</span>@endif</p><h1>{{ $pageTitle ?? 'Boshqaruv paneli' }}</h1></div>
                </div>
                <div class="admin-header-actions">
                    <a class="admin-site-link" href="{{ route('home', [], false) }}" target="_blank" rel="noopener">Saytni ko‘rish ↗</a>
                    <button type="button" class="admin-theme-toggle" data-admin-theme-toggle data-active-theme="atelier" aria-label="Och yoki to‘q ko‘rinishni tanlash" aria-pressed="false"><span class="admin-theme-toggle-label admin-theme-toggle-label-light">Och</span><span class="admin-theme-toggle-label admin-theme-toggle-label-dark">To‘q</span></button>
                    <div class="admin-account" x-data="{ userOpen: false }" @click.outside="userOpen = false" @keydown.escape.window="userOpen = false">
                        <button type="button" class="admin-user-trigger" @click="userOpen = !userOpen" :aria-expanded="userOpen.toString()" aria-controls="admin-account-menu" aria-label="Hisob va chiqish"><span class="admin-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span><span class="admin-account-name">{{ auth()->user()->name }}</span></button>
                        <div id="admin-account-menu" class="admin-account-menu" x-show="userOpen" x-cloak>
                            <strong>{{ auth()->user()->name }}</strong><span>Administrator</span>
                            <form method="POST" action="{{ route('admin.logout', [], false) }}">@csrf<button type="submit">Tizimdan chiqish</button></form>
                        </div>
                    </div>
                </div>
            </header>
            <main id="admin-main" class="admin-main" tabindex="-1">
                @if (!empty($pageDescription))<p class="admin-page-description">{{ $pageDescription }}</p>@endif
                @if ($errors->any() && !request()->routeIs('admin.resources.create', 'admin.resources.edit'))<div class="admin-alert is-error" role="alert"><strong>Ma’lumotlarni tekshiring</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @if (session('status'))<div class="admin-alert is-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
                @yield('content')
            </main>
            <footer class="admin-workspace-footer"><span>Gulzoda atelyesi</span><span>{{ now()->format('d.m.Y') }}</span></footer>
        </div>
    </div>
    @livewireScriptConfig
</body>
</html>
