<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): array {
            $input = $request->input('login');
            $login = is_string($input) ? Str::lower(mb_substr($input, 0, 255)) : 'invalid';
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(30)->by('login-ip:'.hash('sha256', $ip)),
                Limit::perMinute(5)->by('login-account-ip:'.hash('sha256', $login.'|'.$ip)),
            ];
        });

        foreach (['orders' => 10, 'custom-orders' => 10, 'feedback' => 3] as $name => $perMinute) {
            RateLimiter::for($name, static fn (Request $request): array => [
                Limit::perMinute($perMinute)->by($name.':minute:'.hash('sha256', (string) $request->ip())),
                Limit::perHour($name === 'feedback' ? 15 : 60)->by($name.':hour:'.hash('sha256', (string) $request->ip())),
            ]);
        }

        Livewire::addPersistentMiddleware([
            EnsureAdmin::class,
            AuthenticateSession::class,
        ]);

        if ($this->app->runningInConsole() || ! $this->app->bound('request')) {
            return;
        }

        $request = $this->app['request'];
        $basePath = rtrim($request->getBasePath(), '/');
        $rootUrl = rtrim($request->getSchemeAndHttpHost().$basePath, '/');

        URL::forceRootUrl($rootUrl);

        Vite::createAssetPathsUsing(static function (string $path) use ($basePath): string {
            $prefix = $basePath === '' ? '' : $basePath;

            return $prefix.'/'.ltrim($path, '/');
        });
    }
}
