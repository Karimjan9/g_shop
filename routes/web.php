<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\CustomOrderController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Support\Locales;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/language/{locale}', function (Request $request, string $locale): RedirectResponse|JsonResponse {
    abort_unless(Locales::isSupported($locale), 404);

    $request->session()->put('locale', $locale);
    app()->setLocale($locale);

    $previousUrl = url()->previous();
    $currentUrl = $request->fullUrl();

    $redirectUrl = route('home', [], false);
    $previous = strlen($previousUrl) <= 4096 && ! preg_match('/[\\\\\x00-\x20\x7f]/', $previousUrl)
        ? parse_url($previousUrl)
        : false;
    if (is_array($previous)
        && ! isset($previous['user']) && ! isset($previous['pass'])
        && ($previous['scheme'] ?? $request->getScheme()) === $request->getScheme()
        && strtolower($previous['host'] ?? $request->getHost()) === strtolower($request->getHost())
        && ($previous['port'] ?? $request->getPort()) === $request->getPort()
        && $previousUrl !== $currentUrl
        && ! str_contains($previous['path'] ?? '', '/language/')) {
        $path = $previous['path'] ?? '/';
        if (str_starts_with($path, '/') && ! str_starts_with($path, '//')) {
            $redirectUrl = $path.(isset($previous['query']) ? '?'.$previous['query'] : '')
                .(isset($previous['fragment']) ? '#'.$previous['fragment'] : '');
        }
    }

    if ($request->expectsJson()) {
        return response()->json([
            'locale' => $locale,
            'url' => $redirectUrl,
        ]);
    }

    return redirect()->to($redirectUrl);
})->name('language.switch');

Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])
    ->middleware('throttle:login')
    ->name('login.attempt');

Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:orders')->name('orders.store');
Route::post('/custom-orders', [CustomOrderController::class, 'store'])->middleware('throttle:custom-orders')->name('custom-orders.store');
Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:feedback')->name('feedback.store');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware(['auth', 'auth.session', 'admin'])->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/site-pages', [DashboardController::class, 'sitePages'])->name('site-pages');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('/custom-orders/{customOrder}/sample-image', [CustomOrderController::class, 'sampleImage'])->name('custom-orders.sample-image');

        Route::get('/{resource}', [ResourceController::class, 'index'])->name('resources.index');
        Route::get('/{resource}/create', [ResourceController::class, 'create'])->name('resources.create');
        Route::post('/{resource}', [ResourceController::class, 'store'])->name('resources.store');
        Route::get('/{resource}/{record}/edit', [ResourceController::class, 'edit'])->name('resources.edit');
        Route::put('/{resource}/{record}', [ResourceController::class, 'update'])->name('resources.update');
        Route::delete('/{resource}/{record}', [ResourceController::class, 'destroy'])->name('resources.destroy');
    });
});
