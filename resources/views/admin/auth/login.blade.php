<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="atelier">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin kirish | Gulzoda atelyesi</title>
    <meta name="theme-color" content="#800827">
    <link rel="icon" href="{{ asset(config('optimized-images.favicon', 'brand/gulzoda-logo.png')) }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset(config('optimized-images.apple_touch_icon', 'brand/gulzoda-logo.png')) }}">
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (() => {
            let theme = 'atelier';
            try {
                if (window.localStorage.getItem('gulzoda-admin-theme') === 'nocturne') theme = 'nocturne';
            } catch {}
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.style.colorScheme = theme === 'nocturne' ? 'dark' : 'light';
        })();
    </script>
    @vite(['resources/js/admin/login.js'])
</head>
<body class="admin-login-page">
    <main class="admin-login-main">
        <div class="admin-login-shell">
            <aside class="admin-login-intro" aria-label="Gulzoda boshqaruv paneli haqida">
                <a href="{{ route('home', [], false) }}" class="admin-login-brand" aria-label="Gulzoda — asosiy sayt">
                    <img class="admin-login-logo" src="{{ asset(config('optimized-images.logo', 'brand/gulzoda-logo.png')) }}" srcset="{{ config('optimized-images.logo_srcset') }}" sizes="104px" alt="Gulzoda — kashtachilik atelyesi" width="256" height="256" decoding="async">
                    <span class="admin-login-brand-caption">Atelye<br>boshqaruvi</span>
                </a>
                <div class="admin-login-intro-copy">
                    <p class="admin-login-eyebrow">Boshqaruv paneli</p>
                    <h1>Atelye ishlari —<br>bir joyda.</h1>
                    <p>Buyurtmalarni kuzating, katalogni yangilang va mijozlar bilan ishlang.</p>
                    <ul class="admin-login-features">
                        <li><span aria-hidden="true">01</span><div><strong>Mahsulot va katalog</strong><small>Rasmlar, narxlar va mavjudlik</small></div></li>
                        <li><span aria-hidden="true">02</span><div><strong>Buyurtma va kashta so‘rovlari</strong><small>Mijoz ma’lumotlari va ish bosqichlari</small></div></li>
                        <li><span aria-hidden="true">03</span><div><strong>Sayt bo‘limlari</strong><small>Galereya, fikrlar va aloqa ma’lumotlari</small></div></li>
                    </ul>
                </div>
                <p class="admin-login-intro-footer">Gulzoda atelyesining ish maydoni</p>
            </aside>

            <section class="admin-login-panel" aria-labelledby="login-title">
                <div class="admin-login-panel-top">
                    <span>Administrator uchun</span>
                    <button type="button" class="admin-login-theme-toggle" data-admin-theme-toggle data-active-theme="atelier" aria-label="Rang rejimini almashtirish" aria-pressed="false">
                        <span class="admin-login-theme-light">Yorug‘</span><span class="admin-login-theme-dark">Tungi</span>
                    </button>
                </div>
                <div class="admin-login-form-area">
                    <p class="admin-login-eyebrow">Xush kelibsiz</p>
                    <h2 id="login-title">Boshqaruvga kirish</h2>
                    <p class="admin-login-description">Davom etish uchun login va parolingizni kiriting.</p>

                    <form method="POST" action="{{ route('login.attempt', [], false) }}" class="admin-login-form">
                        @csrf
                        <div class="admin-login-field">
                            <label for="login">Login</label>
                            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username" class="admin-login-input" placeholder="Loginingiz" aria-invalid="{{ $errors->has('login') ? 'true' : 'false' }}" @error('login') aria-describedby="login-error" @enderror>
                            @error('login')<p id="login-error" class="admin-login-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <div class="admin-login-field">
                            <label for="password">Parol</label>
                            <div class="admin-login-password">
                                <input id="password" name="password" type="password" required autocomplete="current-password" class="admin-login-input" placeholder="Parolingiz" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @error('password') aria-describedby="password-error" @enderror>
                                <button type="button" class="admin-login-password-toggle" aria-pressed="false" aria-controls="password"><span>Ko‘rish</span></button>
                            </div>
                            @error('password')<p id="password-error" class="admin-login-error" role="alert">{{ $message }}</p>@enderror
                        </div>
                        <label class="admin-login-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span>Meni eslab qol</span></label>
                        <button type="submit" class="admin-login-submit">Kirish <span aria-hidden="true">→</span></button>
                    </form>
                    <a href="{{ route('home', [], false) }}" class="admin-login-home-link"><span aria-hidden="true">←</span> Asosiy saytga qaytish</a>
                </div>
                <p class="admin-login-panel-footer">Gulzoda · Katalog va atelye boshqaruvi</p>
            </section>
        </div>
    </main>
</body>
</html>
