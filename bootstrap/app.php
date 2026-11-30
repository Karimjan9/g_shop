<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->trustProxies(at: []);
        $middleware->trustHosts(at: static function (): array {
            if (! app()->isProduction()) {
                return ['.*'];
            }

            $hosts = config('security.trusted_hosts', []);
            if ($hosts === []) {
                $host = parse_url((string) config('app.url'), PHP_URL_HOST);
                $hosts = is_string($host) && $host !== '' ? [$host] : [];
            }

            return array_map(static fn (string $host): string => '^'.preg_quote($host, '/').'$', $hosts);
        }, subdomains: false);

        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
