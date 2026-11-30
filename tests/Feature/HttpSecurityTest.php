<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class HttpSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        // Symfony keeps host validation state statically across HTTP feature requests.
        Request::setTrustedHosts([]);

        parent::tearDown();
    }

    public function test_storefront_enforces_a_nonce_policy_matching_its_inline_bootstrap(): void
    {
        $response = $this->get('/')->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertNotEmpty($policy);
        $this->assertStringNotContainsString("'unsafe-eval'", $policy);
        $this->assertStringContainsString("script-src-attr 'none'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringContainsString("base-uri 'self'", $policy);
        $this->assertStringContainsString("form-action 'self'", $policy);
        $this->assertStringNotContainsString("'unsafe-inline'", $this->scriptPolicy($response));
        $this->assertInlineScriptsUseResponseNonce($response);
    }

    public function test_nonce_is_different_for_each_response(): void
    {
        $first = $this->get('/')->assertOk();
        $second = $this->get('/')->assertOk();

        $this->assertNotSame($this->nonce($first), $this->nonce($second));
        $this->assertInlineScriptsUseResponseNonce($first);
        $this->assertInlineScriptsUseResponseNonce($second);
    }

    public function test_login_has_security_headers_no_store_and_a_working_inline_script_policy(): void
    {
        $response = $this->get('/login')->assertOk();

        $this->assertSecurityHeaders($response);
        $this->assertNoStore($response);
        $this->assertStringContainsString("'unsafe-eval'", $this->scriptPolicy($response));
        $this->assertStringNotContainsString("'unsafe-inline'", $this->scriptPolicy($response));
        $this->assertInlineScriptsUseResponseNonce($response);
    }

    public function test_admin_has_security_headers_no_store_and_matching_script_nonces(): void
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        $response = $this->actingAs($user)->get('/admin')->assertOk();

        $this->assertSecurityHeaders($response);
        $this->assertNoStore($response);
        $this->assertStringContainsString("'unsafe-eval'", $this->scriptPolicy($response));
        $this->assertInlineScriptsUseResponseNonce($response);
    }

    public function test_public_responses_also_restrict_browser_capabilities(): void
    {
        $this->assertSecurityHeaders($this->get('/')->assertOk());
    }

    #[DataProvider('unsafeLanguageReferers')]
    public function test_language_switch_does_not_follow_an_unsafe_referer(string $referer): void
    {
        $this->from($referer)->get('/language/ru')
            ->assertRedirect('http://localhost')
            ->assertSessionHas('locale', 'ru');
    }

    public static function unsafeLanguageReferers(): array
    {
        return [
            'external' => ['https://attacker.example/'],
            'scheme relative' => ['//attacker.example/'],
            'user info' => ['http://localhost@attacker.example/'],
            'same host with user info' => ['http://attacker@localhost/'],
            'backslash' => ['http://localhost\\@attacker.example/'],
            'relative backslash' => ['/\\attacker.example/'],
            'double path slash' => ['http://localhost//attacker.example/'],
            'other language route' => ['http://localhost/language/en'],
        ];
    }

    public function test_language_switch_preserves_a_relative_internal_query_and_fragment(): void
    {
        $this->from('/?category=sumkalar&search=anor#katalog')->get('/language/ru')
            ->assertRedirect('http://localhost?category=sumkalar&search=anor#katalog')
            ->assertSessionHas('locale', 'ru');
    }

    public function test_json_language_switch_returns_only_a_relative_internal_url(): void
    {
        $this->from('http://localhost/?category=sumkalar#katalog')->getJson('/language/en')
            ->assertOk()->assertExactJson([
                'locale' => 'en', 'url' => '/?category=sumkalar#katalog',
            ]);

        $this->from('https://attacker.example/')->getJson('/language/en')
            ->assertOk()->assertExactJson(['locale' => 'en', 'url' => '/']);
    }

    public function test_untrusted_forwarding_headers_do_not_control_host_scheme_or_client_ip(): void
    {
        Route::get('/security-test/request-context', static fn (Request $request): array => [
            'host' => $request->getHost(), 'scheme' => $request->getScheme(), 'ip' => $request->ip(),
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->getJson('http://localhost/security-test/request-context', [
                'X-Forwarded-Host' => 'attacker.example',
                'X-Forwarded-For' => '203.0.113.20',
                'X-Forwarded-Proto' => 'https',
                'X-Forwarded-Port' => '443',
                'Forwarded' => 'for=203.0.113.20;host=attacker.example;proto=https',
            ])->assertOk()->assertExactJson([
                'host' => 'localhost', 'scheme' => 'http', 'ip' => '198.51.100.10',
            ]);
    }

    #[DataProvider('untrustedProductionHosts')]
    public function test_production_rejects_a_host_outside_the_configured_application_host(string $host): void
    {
        config(['app.url' => 'https://gulzoda.test', 'security.trusted_hosts' => []]);
        $this->app->detectEnvironment(static fn (): string => 'production');

        $this->getJson('https://'.$host.'/login')->assertStatus(400);
    }

    public static function untrustedProductionHosts(): array
    {
        return [
            'unrelated host' => ['attacker.example'],
            'host suffix' => ['gulzoda.test.attacker.example'],
            'unapproved subdomain' => ['preview.gulzoda.test'],
        ];
    }

    public function test_production_accepts_its_configured_application_host_without_trusting_forwarded_host(): void
    {
        config(['app.url' => 'https://gulzoda.test', 'security.trusted_hosts' => []]);
        $this->app->detectEnvironment(static fn (): string => 'production');

        $response = $this->get('https://gulzoda.test/login', ['X-Forwarded-Host' => 'attacker.example'])->assertOk();

        $this->assertStringNotContainsString('attacker.example', $response->getContent());
        $this->assertInlineScriptsUseResponseNonce($response);
    }

    public function test_production_rejects_an_untrusted_host_before_processing_a_json_post(): void
    {
        config(['app.url' => 'https://gulzoda.test', 'security.trusted_hosts' => []]);
        $this->app->detectEnvironment(static fn (): string => 'production');

        $this->postJson('https://attacker.example/orders', [])->assertStatus(400);
        $this->assertDatabaseCount('orders', 0);
    }

    private function assertSecurityHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    private function assertNoStore(TestResponse $response): void
    {
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        $response->assertHeader('Pragma', 'no-cache');
    }

    private function scriptPolicy(TestResponse $response): string
    {
        $this->assertSame(1, preg_match('/(?:^|;\s*)script-src\s+([^;]+)/', $response->headers->get('Content-Security-Policy', ''), $matches));

        return $matches[1];
    }

    private function nonce(TestResponse $response): string
    {
        $this->assertSame(1, preg_match("/'nonce-([^']+)'/", $this->scriptPolicy($response), $matches));

        return $matches[1];
    }

    private function assertInlineScriptsUseResponseNonce(TestResponse $response): void
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML($response->getContent());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        $scripts = (new DOMXPath($document))->query('//script[not(@src)]');
        $this->assertGreaterThan(0, $scripts->length);
        $nonce = $this->nonce($response);
        foreach ($scripts as $script) {
            $this->assertSame($nonce, $script->getAttribute('nonce'));
        }
    }
}
