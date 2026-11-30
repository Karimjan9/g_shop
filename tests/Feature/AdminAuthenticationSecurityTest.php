<?php

namespace Tests\Feature;

use App\Models\CustomOrder;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Livewire\Mechanisms\HandleRequests\HandleRequests;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create([
            'login' => 'security-admin',
            'password' => 'test-only-password',
        ]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function signIn(): void
    {
        $this->post(route('login.attempt'), [
            'login' => 'security-admin',
            'password' => 'test-only-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_guest_cannot_read_or_write_admin_resources(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/admin/products')->assertRedirect(route('login'));
        $this->post('/admin/products', [])->assertRedirect(route('login'));
        $this->get('/admin/custom-orders/1/sample-image')->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_read_or_write_admin_resources(): void
    {
        $order = CustomOrder::query()->create([
            'order_number' => 'GZ-AUTH-1', 'customer_name' => 'Test customer',
            'phone' => '+998900000000', 'product_name' => 'Test sample',
        ]);
        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/products', [])->assertForbidden();
        $this->get('/admin/custom-orders/'.$order->id.'/sample-image')->assertForbidden();
    }

    public function test_non_admin_credentials_do_not_authenticate_or_issue_a_remember_token(): void
    {
        $user = User::factory()->create([
            'login' => 'customer',
            'password' => 'test-only-password',
            'remember_token' => null,
        ]);
        Event::fake([Login::class]);

        $response = $this->from('/login')->post(route('login.attempt'), [
            'login' => 'customer',
            'password' => 'test-only-password',
            'remember' => '1',
        ]);

        $response->assertRedirect('/login')->assertSessionHasErrors('login');
        $response->assertCookieMissing(Auth::guard()->getRecallerName());
        $this->assertGuest();
        $this->assertNull($user->fresh()->remember_token);
        Event::assertNotDispatched(Login::class);
    }

    public function test_failed_credentials_and_non_admin_credentials_have_the_same_error(): void
    {
        User::factory()->create(['login' => 'customer', 'password' => 'test-only-password']);

        $this->post(route('login.attempt'), [
            'login' => 'missing-user', 'password' => 'wrong-password',
        ])->assertSessionHasErrors('login');
        $unknownError = session('errors')->first('login');

        $this->post(route('login.attempt'), [
            'login' => 'customer', 'password' => 'test-only-password',
        ])->assertSessionHasErrors('login');

        $this->assertSame($unknownError, session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_rotating_usernames_cannot_bypass_the_ip_login_limit(): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->post(route('login.attempt'), [
                'login' => 'spray-user-'.$attempt, 'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $this->post(route('login.attempt'), [
            'login' => 'another-user', 'password' => 'wrong-password',
        ])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_changing_login_case_does_not_reset_the_account_limit(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login.attempt'), [
                'login' => 'security-admin', 'password' => 'wrong-password',
            ])->assertSessionHasErrors('login');
        }

        $this->post(route('login.attempt'), [
            'login' => 'SECURITY-ADMIN', 'password' => 'wrong-password',
        ])->assertTooManyRequests();
        $this->assertGuest();
    }

    #[DataProvider('invalidCredentials')]
    public function test_login_rejects_malformed_or_unbounded_credentials(array $payload, string $field): void
    {
        $this->postJson(route('login.attempt'), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertGuest();
    }

    public static function invalidCredentials(): array
    {
        return [
            'array login' => [['login' => ['admin'], 'password' => 'test-only-password'], 'login'],
            'array password' => [['login' => 'admin', 'password' => ['secret']], 'password'],
            'oversized login' => [['login' => str_repeat('a', 256), 'password' => 'test-only-password'], 'login'],
            'oversized password' => [['login' => 'admin', 'password' => str_repeat('a', 1025)], 'password'],
            'invalid remember' => [['login' => 'admin', 'password' => 'test-only-password', 'remember' => ['1']], 'remember'],
        ];
    }

    public function test_successful_login_rotates_session_and_csrf_without_flashing_password(): void
    {
        $user = $this->admin();
        $this->withSession(['_token' => 'pre-login-csrf']);
        $oldSessionId = session()->getId();

        $this->signIn();

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNotSame('pre-login-csrf', session()->token());
        $this->assertSame(
            Auth::guard()->hashPasswordForCookie($user->password),
            session('password_hash_web'),
        );
        $this->assertNull(session('_old_input.password'));
    }

    public function test_failed_login_never_flashes_password_or_remember_input(): void
    {
        $this->post(route('login.attempt'), [
            'login' => 'missing-user', 'password' => 'test-only-password', 'remember' => '1',
        ])->assertSessionHasErrors('login');

        $this->assertSame(['login' => 'missing-user'], session('_old_input'));
    }

    public function test_failed_login_ignores_an_external_referer(): void
    {
        $this->from('https://attacker.example/admin')->post(route('login.attempt'), [
            'login' => 'missing-user', 'password' => 'test-only-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('login');
    }

    #[DataProvider('unsafeIntendedUrls')]
    public function test_login_does_not_redirect_to_an_unsafe_intended_url(mixed $intended): void
    {
        $this->admin();
        $this->withSession(['url.intended' => $intended]);

        $this->signIn();

        $this->assertNull(session('url.intended'));
    }

    public static function unsafeIntendedUrls(): array
    {
        return [
            'external origin' => ['https://attacker.example/admin'],
            'scheme relative' => ['//attacker.example/admin'],
            'user info' => ['http://localhost@attacker.example/admin'],
            'javascript' => ['javascript:alert(1)'],
            'backslashes' => ['/admin\\attacker.example'],
            'header break' => ["/admin\r\nLocation: https://attacker.example"],
            'public path' => ['/language/ru'],
            'parent path' => ['/admin/../language/ru'],
            'encoded parent path' => ['/admin/%2e%2e/language/ru'],
            'array' => [['http://attacker.example']],
        ];
    }

    public function test_login_returns_to_a_same_origin_admin_page(): void
    {
        $this->admin();
        $this->withSession(['url.intended' => 'http://localhost/admin/products?search=kashta']);

        $this->post(route('login.attempt'), [
            'login' => 'security-admin', 'password' => 'test-only-password',
        ])->assertRedirect('http://localhost/admin/products?search=kashta');
        $this->assertNull(session('url.intended'));
    }

    public function test_password_change_revokes_an_existing_admin_session(): void
    {
        $user = $this->admin();
        $this->signIn();
        $this->get('/admin')->assertOk();

        $user->update(['password' => 'new-test-only-password']);
        Auth::forgetGuards();

        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_role_removal_denies_an_existing_admin_session(): void
    {
        $user = $this->admin();
        $this->signIn();
        $this->get('/admin')->assertOk();

        $user->syncRoles([]);
        Auth::forgetGuards();

        $this->get('/admin')->assertForbidden();
    }

    public function test_logout_invalidates_session_and_remember_token(): void
    {
        $user = $this->admin();
        $this->post(route('login.attempt'), [
            'login' => 'security-admin', 'password' => 'test-only-password', 'remember' => '1',
        ])->assertRedirect(route('admin.dashboard'));
        $rememberToken = $user->fresh()->remember_token;
        $oldSessionId = session()->getId();
        session()->put('private-test-value', 'must-be-removed');

        $this->post(route('admin.logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertNull(session('private-test-value'));
        $this->assertNotSame($rememberToken, $user->fresh()->remember_token);
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_livewire_refresh_rechecks_admin_role(): void
    {
        $user = $this->admin();
        $this->signIn();
        $payload = $this->dashboardRefreshPayload();

        $this->refreshDashboard($payload)->assertOk();
        $user->syncRoles([]);
        Auth::forgetGuards();

        $this->refreshDashboard($payload)->assertForbidden();
    }

    public function test_livewire_refresh_rechecks_password_revocation(): void
    {
        $user = $this->admin();
        $this->signIn();
        $payload = $this->dashboardRefreshPayload();

        $user->update(['password' => 'new-test-only-password']);
        Auth::forgetGuards();

        $this->refreshDashboard($payload)->assertUnauthorized();
        $this->assertGuest();
    }

    private function refreshDashboard(array $payload): TestResponse
    {
        // HTTP feature tests reuse one application; real FPM requests have fresh middleware state.
        app('livewire')->flushState();

        return $this->postJson(app(HandleRequests::class)->getUpdateUri(), $payload, ['X-Livewire' => 'true']);
    }

    private function dashboardRefreshPayload(): array
    {
        $response = $this->get('/admin')->assertOk();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches));

        return ['components' => [[
            'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'updates' => (object) [],
            'calls' => [['path' => '', 'method' => '$refresh', 'params' => []]],
        ]]];
    }
}
