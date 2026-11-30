<!DOCTYPE html>
<html lang="uz" data-theme="atelier">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#800827">
    <title>{{ ($pageTitle ?? 'Boshqaruv') . ' | Gulzoda atelyesi' }}</title>
    <link rel="icon" href="{{ asset(config('optimized-images.favicon', 'brand/gulzoda-logo.png')) }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset(config('optimized-images.apple_touch_icon', 'brand/gulzoda-logo.png')) }}">
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (() => {let theme = 'atelier';try {if (localStorage.getItem('gulzoda-admin-theme') === 'nocturne') theme = 'nocturne';} catch {}document.documentElement.dataset.theme = theme;document.documentElement.style.colorScheme = theme === 'nocturne' ? 'dark' : 'light';})();
    </script>
    @vite(['resources/js/admin.js'])
    @livewireStyles(['nonce' => request()->attributes->get('csp_nonce')])
</head>
<body class="admin-app admin-workspace">
    @php
        $navigation = \App\Admin\Support\AdminNavigation::groups();
        $activeKey = $currentPage ?? null;
        $initialNavGroup = match ($activeKey) { 'dashboard' => 'savdo', 'site-pages' => 'sayt-sahifalari', default => null };
        $navigationSearchEntries = ['Boshqaruv paneli Ish stoli dashboard'];
        foreach ($navigation as $group => $items) {
            $navigationSearchEntries = [...$navigationSearchEntries, ...collect($items)->map(fn ($item) => $group.' '.$item['label'].' '.$item['key'])->all()];
            if (collect($items)->contains(fn ($item) => $activeKey === $item['key'])) {
                $initialNavGroup = \Illuminate\Support\Str::slug($group);
            }
        }
    @endphp
    <a class="admin-skip" href="#admin-main">Asosiy qismga o‘tish</a>
    <div class="admin-shell" x-data="adminWorkspaceNavigation(@js($initialNavGroup))" @keydown.escape.window="sidebarOpen = false" x-effect="document.body.classList.toggle('admin-navigation-open', sidebarOpen)">
        <div class="admin-mobile-backdrop" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" aria-hidden="true"></div>
        <aside id="admin-navigation" class="admin-sidebar" :class="{ 'is-open': sidebarOpen }" aria-label="Boshqaruv menyusi">
            <a class="admin-workspace-brand" href="{{ route('admin.dashboard', [], false) }}">
                <img class="admin-workspace-logo" src="{{ asset(config('optimized-images.logo', 'brand/gulzoda-logo.png')) }}" srcset="{{ config('optimized-images.logo_srcset') }}" sizes="84px" alt="Gulzoda — kashtachilik atelyesi" width="256" height="256" decoding="async">
                <span class="admin-brand-caption"><strong>Gulzoda</strong><span>Atelye boshqaruvi</span></span>
            </a>
            <button type="button" class="admin-mobile-close" @click="sidebarOpen = false" aria-label="Menyuni yopish">×</button>
            <div class="admin-navigation-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <input type="search" x-ref="navSearch" x-model="navQuery" placeholder="Bo‘limni topish…" aria-label="Menyudan bo‘lim qidirish" autocomplete="off">
                <button type="button" class="admin-navigation-clear" x-show="navQuery.trim()" x-cloak @click="navQuery = ''; $refs.navSearch.focus()" aria-label="Qidiruvni tozalash"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m6 6 8 8m0-8-8 8"/></svg></button>
            </div>
            <nav class="workspace-menu" x-ref="navScroll" aria-label="Admin bo‘limlari">
                <a class="workspace-menu-link workspace-menu-home {{ $activeKey === 'dashboard' ? 'is-active' : '' }}" href="{{ route('admin.dashboard', [], false) }}" x-show="navMatches('Boshqaruv paneli Ish stoli dashboard')" @if($activeKey === 'dashboard') aria-current="page" @endif>
                    <x-admin.nav-icon name="dashboard" /><span>Boshqaruv paneli</span>
                </a>
                @foreach ($navigation as $group => $items)
                    @php
                        $groupSlug = \Illuminate\Support\Str::slug($group);
                        $groupHasActive = ($activeKey === 'site-pages' && $group === 'Sayt sahifalari') || collect($items)->contains(fn ($item) => $activeKey === $item['key']);
                        $groupSearch = collect($items)->map(fn ($item) => $group.' '.$item['label'].' '.$item['key'])->all();
                        $groupIcon = ['Savdo' => 'nav-sales', 'Katalog' => 'nav-catalogue', 'Sayt sahifalari' => 'nav-pages', 'Sozlamalar' => 'nav-settings', 'Qo‘shimcha' => 'nav-advanced'][$group] ?? 'nav-advanced';
                    @endphp
                    <section class="workspace-menu-group {{ $groupHasActive ? 'has-active' : '' }} {{ $group === 'Sozlamalar' ? 'workspace-menu-settings' : '' }}" :class="{ 'is-open': navGroupOpen(@js($groupSlug)), 'is-searching': Boolean(navQuery.trim()) }" x-show="navHasMatches(@js($groupSearch))">
                        <button type="button" class="workspace-menu-toggle" @click="toggleNavGroup(@js($groupSlug))" :aria-expanded="navGroupOpen(@js($groupSlug)).toString()" :aria-disabled="Boolean(navQuery.trim()).toString()" aria-controls="nav-group-{{ $groupSlug }}">
                            <x-admin.nav-icon :name="$groupIcon" /><span>{{ $group }}</span>
                            <svg class="workspace-menu-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m7 5 5 5-5 5"/></svg>
                        </button>
                        <div id="nav-group-{{ $groupSlug }}" class="workspace-menu-links" x-show="navGroupOpen(@js($groupSlug))" x-cloak>
                            @include('admin.layouts.navigation-links', ['navItems' => $items, 'navSearchPrefix' => $group])
                        </div>
                    </section>
                @endforeach
                <p class="workspace-menu-empty" role="status" x-show="navQuery.trim() && !navHasMatches(@js($navigationSearchEntries))" x-cloak>Bo‘lim topilmadi. Boshqa so‘z bilan qidiring.</p>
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
                    <a class="admin-site-link" href="{{ route('home', [], false) }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5"/></svg><span>Saytni ko‘rish</span></a>
                    <button type="button" class="admin-theme-toggle" data-admin-theme-toggle data-active-theme="atelier" aria-label="Och yoki to‘q ko‘rinishni tanlash" aria-pressed="false">
                        <span class="admin-theme-toggle-label admin-theme-toggle-label-light"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.4 1.4m11.2 11.2L19 19M5 19l1.4-1.4M17.6 6.4L19 5"/></svg>Och</span>
                        <span class="admin-theme-toggle-label admin-theme-toggle-label-dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20.5 14A9 9 0 0 1 10 3.5 9 9 0 1 0 20.5 14Z"/></svg>To‘q</span>
                    </button>
                    <div class="admin-account" x-data="{ userOpen: false }" @click.outside="userOpen = false" @focusin.window="if (userOpen && !$el.contains($event.target)) userOpen = false" @keydown.escape.window="if (userOpen) { userOpen = false; $refs.accountTrigger.focus(); }">
                        <button id="admin-account-button" x-ref="accountTrigger" type="button" class="admin-user-trigger" :class="{ 'is-open': userOpen }" @click="userOpen = !userOpen" @keydown.arrow-down.prevent="userOpen = true; $nextTick(() => $refs.accountPanel.querySelector('a, button').focus())" :aria-expanded="userOpen.toString()" aria-controls="admin-account-menu" aria-label="Hisob va chiqish">
                            <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                            <span class="admin-account-name">{{ auth()->user()->name }}</span>
                            <svg class="admin-account-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 8 4 4 4-4"/></svg>
                        </button>
                        <div id="admin-account-menu" x-ref="accountPanel" class="admin-account-menu" x-show="userOpen" x-transition.origin.top.right.duration.150ms x-cloak aria-labelledby="admin-account-button">
                            <div class="admin-account-profile">
                                <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                                <div><strong>{{ auth()->user()->name }}</strong><span>Atelye boshqaruvi</span></div>
                            </div>
                            <div class="admin-account-links">
                                <a class="admin-account-action" href="{{ route('home', [], false) }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9"/><path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5"/></svg><span>Saytni ko‘rish</span><span class="admin-account-action-arrow" aria-hidden="true">↗</span></a>
                                <form method="POST" action="{{ route('admin.logout', [], false) }}">@csrf<button class="admin-account-action admin-account-logout" type="submit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M10 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h5m5-11 4 4-4 4M9 12h10"/></svg><span>Tizimdan chiqish</span></button></form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <main id="admin-main" class="admin-main" tabindex="-1">
                @if (!empty($pageDescription))<p class="admin-page-description">{{ $pageDescription }}</p>@endif
                @if ($errors->any() && !($isSingleton ?? false) && !request()->routeIs('admin.resources.create', 'admin.resources.edit'))<div class="admin-alert is-error" role="alert"><strong>Ma’lumotlarni tekshiring</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @if (session('status'))<div class="admin-alert is-success" role="status"><span aria-hidden="true">✓</span>{{ session('status') }}</div>@endif
                @yield('content')
            </main>
            <footer class="admin-workspace-footer"><span>Gulzoda atelyesi</span><span>{{ now()->format('d.m.Y') }}</span></footer>
        </div>
    </div>
    @livewireScriptConfig(['nonce' => request()->attributes->get('csp_nonce')])
</body>
</html>
