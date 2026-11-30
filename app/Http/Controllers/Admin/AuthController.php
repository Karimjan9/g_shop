<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()?->hasRole('admin')) {
            return redirect()->to(route('admin.dashboard', [], false));
        }

        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'remember' => ['nullable', 'boolean'],
        ]);

        if (! Auth::attemptWhen([
            'login' => $credentials['login'],
            'password' => $credentials['password'],
        ], static fn (User $user): bool => $user->hasRole('admin'), $request->boolean('remember'))) {
            return redirect()->to(route('login', [], false))
                ->withErrors([
                    'login' => 'Login yoki parol notoʻgʻri.',
                ])
                ->onlyInput('login');
        }

        $request->session()->regenerate();
        $request->session()->put(
            'password_hash_'.Auth::getDefaultDriver(),
            Auth::guard()->hashPasswordForCookie($request->user()->getAuthPassword()),
        );

        return redirect()->to($this->intendedAdminUrl($request));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->to(route('login', [], false));
    }

    private function intendedAdminUrl(Request $request): string
    {
        $dashboard = route('admin.dashboard', [], false);
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || strlen($intended) > 2048
            || preg_match('/[\x00-\x20\x7f\\\\]/', $intended)) {
            return $dashboard;
        }

        $parts = parse_url($intended);

        if ($parts === false || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['scheme']) && $parts['scheme'] !== $request->getScheme())
            || (isset($parts['host']) && strcasecmp($parts['host'], $request->getHost()) !== 0)
            || (isset($parts['port']) && $parts['port'] !== $request->getPort())
            || (isset($parts['scheme']) && ! isset($parts['host']))
            || str_starts_with($intended, '//')) {
            return $dashboard;
        }

        $path = $parts['path'] ?? '';

        if (($path !== $dashboard && ! str_starts_with($path, $dashboard.'/'))
            || preg_match('~(?:^|/)(?:\.|%2e){1,2}(?:/|$)~i', $path)) {
            return $dashboard;
        }

        return $path
            .(isset($parts['query']) ? '?'.$parts['query'] : '')
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
