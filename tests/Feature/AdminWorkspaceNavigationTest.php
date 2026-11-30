<?php

namespace Tests\Feature;

use App\Admin\Support\AdminNavigation;
use App\Admin\Support\AdminResourceRegistry;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\GulzodaCatalogSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminWorkspaceNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'workspace-navigation-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_navigation_includes_all_twenty_two_resources_exactly_once(): void
    {
        $groups = AdminNavigation::groups();
        $keys = collect($groups)->flatten(1)->pluck('key')->all();

        $this->assertCount(22, AdminResourceRegistry::all());
        $this->assertCount(22, $keys);
        $this->assertCount(22, array_unique($keys));
        $this->assertEqualsCanonicalizing(array_keys(AdminResourceRegistry::all()), $keys);
        $this->assertSame(['Savdo', 'Katalog', 'Sayt sahifalari', 'Sozlamalar', 'Qo‘shimcha'], array_keys($groups));
    }

    public function test_portfolio_and_plain_site_editors_are_grouped_under_clear_labels(): void
    {
        $groups = AdminNavigation::groups();
        $catalogue = collect($groups['Katalog'])->keyBy('key');
        $siteKeys = collect($groups['Sayt sahifalari'])->pluck('key')->all();
        $advancedKeys = collect($groups['Qo‘shimcha'])->pluck('key')->all();

        $this->assertSame('Ishlarimiz', $catalogue['portfolio-items']['label']);
        $this->assertEqualsCanonicalizing(['products', 'categories', 'portfolio-items'], $catalogue->keys()->all());
        $this->assertEqualsCanonicalizing([
            'banners', 'atelier-settings', 'gallery-settings', 'craft-process', 'craft-gallery',
            'order-steps', 'custom-settings', 'faq-settings', 'footer-settings',
        ], $siteKeys);
        $this->assertEqualsCanonicalizing(['site-settings', 'content-blocks', 'notification-logs'], $advancedKeys);
        $this->assertNotContains('content-blocks', $siteKeys);
        $this->assertNotContains('site-settings', $siteKeys);
        $sections = AdminNavigation::sections('Sayt sahifalari', $groups['Sayt sahifalari']);
        $sectionKeys = collect($sections)->flatMap(fn (array $section): array => array_column($section['items'], 'key'))->all();
        $this->assertCount(count($siteKeys), array_unique($sectionKeys));
        $this->assertEqualsCanonicalizing($siteKeys, $sectionKeys);
        $this->assertContains('footer-settings', array_column(collect($sections)->firstWhere('key', 'appearance')['items'], 'key'));
    }

    public function test_menu_and_destination_use_the_same_resource_name(): void
    {
        $resources = AdminResourceRegistry::all();
        foreach (AdminNavigation::groups() as $items) {
            foreach ($items as $item) {
                $this->assertSame($resources[$item['key']]['label'], $item['label'], $item['key']);
            }
        }
    }

    public function test_authenticated_layout_has_searchable_navigation_and_a_single_link_for_each_resource(): void
    {
        $response = $this->get('/admin/products')->assertOk();
        $response->assertSee('aria-label="Menyudan bo‘lim qidirish"', false);
        $response->assertSee('x-model="navQuery"', false)->assertSee('aria-controls="admin-navigation"', false);
        $response->assertSee('Asosiy qismga o‘tish')->assertSee('Saytni ko‘rish');

        $xpath = $this->xpath($response->getContent());
        $this->assertSame(5, $xpath->query('//aside[@id="admin-navigation"]//section/button[@aria-controls]')->length);
        $this->assertSame(0, $xpath->query('//aside[@id="admin-navigation"]//div[starts-with(@id, "nav-group-")]//button')->length, 'A resource must be reachable by opening just one group.');
        foreach (array_keys(AdminResourceRegistry::all()) as $key) {
            $links = $xpath->query('//aside[@id="admin-navigation"]//a[@href="/admin/'.$key.'"]');
            $this->assertSame(1, $links->length, 'Navigation resource must appear once: '.$key);
        }
        $active = $xpath->query('//aside[@id="admin-navigation"]//a[@href="/admin/products" and @aria-current="page"]');
        $this->assertSame(1, $active->length);
        $portfolio = $xpath->query('//aside[@id="admin-navigation"]//a[@href="/admin/portfolio-items"]')->item(0);
        $this->assertStringContainsString('Ishlarimiz', $portfolio->textContent);
        $siteLinks = $xpath->query('//div[@id="nav-group-sayt-sahifalari"]/a');
        $this->assertSame(9, $siteLinks->length);
        $this->assertSame('/admin/banners', $siteLinks->item(0)->getAttribute('href'));
        $this->assertSame('/admin/footer-settings', $siteLinks->item(8)->getAttribute('href'));
    }

    public function test_product_list_exposes_money_and_mobile_column_labels_without_losing_real_values(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $response = $this->get('/admin/products')->assertOk();
        $xpath = $this->xpath($response->getContent());
        $money = $xpath->query('//td[@data-label="Narx"]/span[contains(concat(" ", normalize-space(@class), " "), " admin-money ")]');
        $this->assertSame(12, $money->length);
        foreach ($money as $amount) {
            $this->assertMatchesRegularExpression('/^\d[\d ]* so‘m$/u', trim($amount->textContent));
        }
        $this->assertSame(12, $xpath->query('//td[@data-label="Mahsulot"]')->length);
        $this->assertSame(12, $xpath->query('//td[@data-label="Kategoriya"]')->length);
        $this->assertSame(12, $xpath->query('//td[@data-label="Amallar"]')->length);
        $this->assertSame(23, Product::count());
        $response->assertSee('23 ta yozuv')->assertSee('class="admin-record-thumb"', false);
        $response->assertSee('scope="col"', false)->assertSee('class="admin-list-table', false);
    }

    public function test_uzbek_pagination_preserves_search_and_active_filter_on_both_pages(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $response = $this->get('/admin/products?search=gulzoda&is_active=1')->assertOk();
        $response->assertSee('1–12')->assertSee('23 ta yozuv');
        $response->assertSee('Oldingi')->assertSee('Keyingi');
        $response->assertDontSee('pagination.previous')->assertDontSee('pagination.next');
        $xpath = $this->xpath($response->getContent());
        $next = $xpath->query('//nav[@aria-label="Ro‘yxat sahifalari"]//a[@rel="next"]')->item(0);
        $this->assertNotNull($next);
        parse_str(parse_url($next->getAttribute('href'), PHP_URL_QUERY), $nextQuery);
        $this->assertSame(['search' => 'gulzoda', 'is_active' => '1', 'page' => '2'], $nextQuery);

        $second = $this->get('/admin/products?search=gulzoda&is_active=1&page=2')->assertOk();
        $second->assertSee('13–23')->assertSee('Qidiruv natijasi');
        $second->assertDontSee('pagination.previous')->assertDontSee('pagination.next');
        $secondXpath = $this->xpath($second->getContent());
        $this->assertSame(11, $secondXpath->query('//td[@data-label="Mahsulot"]')->length);
        $previous = $secondXpath->query('//nav[@aria-label="Ro‘yxat sahifalari"]//a[@rel="prev"]')->item(0);
        $this->assertNotNull($previous);
        parse_str(parse_url($previous->getAttribute('href'), PHP_URL_QUERY), $previousQuery);
        $this->assertSame(['search' => 'gulzoda', 'is_active' => '1', 'page' => '1'], $previousQuery);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return new DOMXPath($document);
    }
}
