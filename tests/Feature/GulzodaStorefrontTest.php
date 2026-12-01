<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Feedback;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\GulzodaStorefront;
use Database\Seeders\GulzodaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GulzodaStorefrontTest extends TestCase
{
    use RefreshDatabase;

    public function test_sample_order_choices_are_translated_and_seeding_preserves_an_admin_opt_out(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $product = Product::where('sku', 'GZ-301')->sole();
        $uz = collect(app(GulzodaStorefront::class)->data('uz')['products'])->firstWhere('id', (string) $product->id);
        $en = collect(app(GulzodaStorefront::class)->data('en')['products'])->firstWhere('id', (string) $product->id);
        $this->assertSame(['material', 'size', 'color', 'method'], array_keys($uz['variant_options']));
        $this->assertSame('Paxta', $uz['variant_options']['material'][0]['label']);
        $this->assertSame('Cotton', $en['variant_options']['material'][0]['label']);
        $this->assertSame('cotton', $en['variant_options']['material'][0]['id']);
        $this->assertSame('#F1E7D5', $en['variant_options']['color'][0]['swatch']);

        $product->update(['variant_options' => []]);
        $this->seed(GulzodaCatalogSeeder::class);
        $this->assertSame([], $product->fresh()->variant_options);

        $product->update(['variant_options' => null]);
        $this->seed(GulzodaCatalogSeeder::class);
        $this->assertNotEmpty($product->fresh()->variant_options);

        $product->refresh()->update(['variant_options' => null, 'name' => 'Admin mahsuloti']);
        $this->seed(GulzodaCatalogSeeder::class);
        $this->assertNull($product->fresh()->variant_options);
    }

    public function test_craft_photographs_are_managed_illustrations_and_never_become_sale_inventory(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $data = app(GulzodaStorefront::class)->data('uz');
        $this->assertCount(23, $data['products']);
        $this->assertCount(3, $data['content']['craft_gallery']);
        $this->assertStringContainsString('qolda-gul-kashtalash-jarayoni.jpg', $data['content']['custom']['image']);
        $this->assertStringContainsString('rangli-kashta-iplar-qutisi.jpg', $data['content']['custom']['consultation_image']);
        $this->assertSame('Floral cross-stitch coasters', app(GulzodaStorefront::class)->data('en')['content']['craft_gallery'][2]['title']);

        $record = ContentBlock::where('key', 'gulzoda-craft-gallery')->sole();
        $valid = $data['content']['craft_gallery'][0];
        $record->update(['meta' => ['items' => [$valid, ['image' => 'https://example.com/photo.jpg', 'title' => 'External'], ['image' => '/missing.jpg', 'title' => 'Missing']]]]);
        $this->assertSame([$valid], app(GulzodaStorefront::class)->data('uz')['content']['craft_gallery']);
        $record->update(['is_active' => false]);
        $this->assertFalse(app(GulzodaStorefront::class)->data('uz')['visibility']['craft_gallery']);
    }

    public function test_empty_storefront_has_five_categories_and_never_falls_back_to_legacy_products(): void
    {
        $legacy = Category::create(['name' => 'Stol bezaklari', 'slug' => 'table']);
        $this->product($legacy, ['name' => 'Suzani eski mahsuloti']);

        $data = app(GulzodaStorefront::class)->data('uz');

        $this->assertSame(['kiyimlar', 'suzanalar', 'yostiqlar', 'sumkalar', 'aksessuarlar'], array_column($data['categories'], 'id'));
        $this->assertSame([], $data['products']);
        $this->assertFalse($data['flags']['sample_prices']);
        $this->assertTrue($data['flags']['sample_contact']);
        $this->assertTrue($data['flags']['sample_reviews']);
    }

    public function test_only_active_canonical_products_with_existing_local_photos_are_public(): void
    {
        $category = Category::create(['name' => 'Kiyimlar', 'slug' => 'kiyimlar']);
        $product = $this->product($category, [
            'name' => 'Haqiqiy jaket', 'price' => 123456, 'old_price' => 150000,
            'stock_quantity' => 3, 'stock_status' => Product::STOCK_LOW,
            'material' => 'Mato', 'size' => 'M', 'color' => 'Krem',
            'production_time' => 'Kelishiladi', 'full_description' => 'To‘liq tavsif',
            'gallery' => ['/images/missing.jpg', '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg'],
        ]);
        $this->product($category, ['is_active' => false]);
        $this->product($category, ['main_image' => 'https://example.com/photo.jpg']);
        $this->product($category, ['main_image' => '/images/missing.jpg']);
        $inactive = Category::create(['name' => 'Sumkalar', 'slug' => 'sumkalar', 'is_active' => false]);
        $this->product($inactive);

        $products = app(GulzodaStorefront::class)->data()['products'];

        $this->assertCount(1, $products);
        $this->assertSame((string) $product->id, $products[0]['id']);
        $this->assertSame(123456, $products[0]['price']);
        $this->assertSame(150000, $products[0]['old_price']);
        $this->assertSame('/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', $products[0]['images'][0]);
        $this->assertCount(1, $products[0]['images']);
        $this->assertTrue($products[0]['can_order']);
        $this->assertFalse($products[0]['demo']);
        $this->assertSame('Mato', $products[0]['material']);
        $this->assertSame('Kelishiladi', $products[0]['lead_time']);
    }

    public function test_seed_is_repeatable_preserves_managed_changes_and_does_not_assert_ready_stock(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $product = Product::where('sku', 'GZ-101')->firstOrFail();
        $product->update(['name' => 'Admin tahriri', 'price' => 777000, 'is_active' => false]);
        ContentBlock::where('key', 'gulzoda-about')->update(['title' => 'Admin atelye sarlavhasi']);

        $this->seed(GulzodaCatalogSeeder::class);

        $this->assertSame(23, Product::count());
        $this->assertSame(5, Category::count());
        $this->assertSame(6, PortfolioItem::count());
        $this->assertSame('Admin tahriri', $product->fresh()->name);
        $this->assertSame(777000, (int) $product->fresh()->price);
        $this->assertFalse($product->fresh()->is_active);
        $this->assertDatabaseHas('content_blocks', ['key' => 'gulzoda-about', 'title' => 'Admin atelye sarlavhasi']);

        $data = app(GulzodaStorefront::class)->data();
        $this->assertCount(22, $data['products']);
        $this->assertTrue($data['flags']['sample_prices']);
        foreach ($data['products'] as $item) {
            $this->assertSame('made_to_order', $item['availability']);
            $this->assertSame(0, $item['stock_quantity']);
            $this->assertTrue($item['can_order']);
            $this->assertTrue($item['demo']);
        }
    }

    public function test_seed_does_not_overwrite_an_existing_product_using_the_same_sku(): void
    {
        $category = Category::create(['name' => 'Kiyimlar', 'slug' => 'kiyimlar']);
        $existing = $this->product($category, ['sku' => 'GZ-101', 'name' => 'Oldindan kiritilgan', 'price' => 456000]);

        $this->seed(GulzodaCatalogSeeder::class);

        $this->assertSame(23, Product::count());
        $this->assertSame('Oldindan kiritilgan', $existing->fresh()->name);
        $this->assertSame(456000, (int) $existing->fresh()->price);
    }

    public function test_only_approved_published_reviews_are_returned_without_private_fields(): void
    {
        Feedback::create(['customer_name' => 'Tasdiqlanmagan', 'content' => 'Yashirin', 'rating' => 5, 'is_approved' => false]);
        Feedback::create(['customer_name' => 'Kelajakdagi', 'content' => 'Hali chiqmaydi', 'rating' => 5, 'is_approved' => true, 'published_at' => now()->addDay()]);
        $approved = Feedback::create(['customer_name' => 'Haqiqiy mijoz', 'content' => 'Foydali fikr', 'rating' => 4, 'is_approved' => true, 'phone' => '+998123456789', 'admin_notes' => 'Maxfiy']);

        $data = app(GulzodaStorefront::class)->data();

        $this->assertCount(1, $data['reviews']);
        $this->assertSame((string) $approved->id, $data['reviews'][0]['id']);
        $this->assertSame('Haqiqiy mijoz', $data['reviews'][0]['name']);
        $this->assertArrayNotHasKey('phone', $data['reviews'][0]);
        $this->assertArrayNotHasKey('admin_notes', $data['reviews'][0]);
        $this->assertFalse($data['flags']['sample_reviews']);
    }

    public function test_legacy_contact_is_ignored_and_admin_can_activate_real_gulzoda_contacts(): void
    {
        ContentBlock::create(['key' => 'contact-main', 'type' => 'contact', 'title' => 'Suzani aloqa', 'is_active' => true, 'meta' => ['phone_value' => '+998945450110']]);
        $this->assertSame('+998 90 000 00 00', app(GulzodaStorefront::class)->data()['contact']['phone']);

        ContentBlock::create(['key' => 'gulzoda-contact', 'type' => 'contact', 'title' => 'Gulzoda', 'is_active' => true, 'meta' => [
            'phone_value' => '+998 91 123 45 67', 'telegram_value' => '@gulzoda_real', 'instagram_value' => '@gulzoda_real',
            'address_value' => 'Tasdiqlangan manzil', 'is_demo' => false,
            'telegram_url' => 'javascript:alert(1)', 'instagram_url' => '',
            'map_latitude' => 40.1, 'map_longitude' => 65.2,
        ]]);

        $data = app(GulzodaStorefront::class)->data();
        $this->assertFalse($data['flags']['sample_contact']);
        $this->assertSame('tel:+998911234567', $data['contact']['phone_url']);
        $this->assertNull($data['contact']['telegram_url']);
        $this->assertSame('https://www.instagram.com/gulzoda_real', $data['contact']['instagram_url']);
        $this->assertSame(40.1, $data['contact']['map']['lat']);
        $this->assertSame('Tasdiqlangan manzil', $data['contact']['address']);
    }

    public function test_private_settings_are_not_used_and_public_boolean_settings_are_normalized(): void
    {
        SiteSetting::create(['key' => 'gulzoda.phone', 'label' => 'Private', 'value' => 'Hidden phone', 'is_public' => false]);
        SiteSetting::create(['key' => 'gulzoda.contact_demo', 'label' => 'Demo', 'value' => 'false', 'type' => 'text', 'is_public' => true]);

        $data = app(GulzodaStorefront::class)->data();

        $this->assertSame('', $data['contact']['phone']);
        $this->assertFalse($data['flags']['sample_contact']);
        $this->assertNull($data['contact']['map']);
    }

    public function test_confirmed_address_can_use_a_map_search_without_inventing_house_coordinates(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $block = ContentBlock::where('key', 'gulzoda-contact')->sole();
        $query = 'Savrak MFY, Shofirkon, Buxoro, Uzbekistan';
        $address = 'Shofirkon tumani, Savrak MFY, Savrak qishlog‘i, 21-uy';
        $block->update(['meta' => array_replace($block->meta, [
            'is_demo' => false, 'address_value' => $address, 'map_query' => $query,
            'map_latitude' => null, 'map_longitude' => null,
        ]), 'translations' => []]);

        foreach (['uz', 'ru', 'en'] as $locale) {
            $contact = app(GulzodaStorefront::class)->data($locale)['contact'];
            $this->assertSame($address, $contact['address']);
            $this->assertSame('search', $contact['map']['mode']);
            $this->assertNull($contact['map']['lat']);
            $this->assertNull($contact['map']['lng']);
            $this->assertSame($query, $contact['map']['query']);
            $this->assertSame('https://www.google.com/maps/search/?api=1&query='.rawurlencode($query), $contact['map']['url']);
        }

        $block->update(['meta' => array_replace($block->meta, ['map_latitude' => 40.1, 'map_longitude' => 64.2])]);
        $this->assertSame(40.1, app(GulzodaStorefront::class)->data()['contact']['map']['lat']);
        $block->update(['meta' => array_replace($block->meta, ['map_latitude' => null, 'map_longitude' => null, 'address_value' => ''])]);
        $this->assertNull(app(GulzodaStorefront::class)->data()['contact']['map']);
    }

    public function test_translated_catalog_and_managed_page_content_follow_the_requested_locale(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $data = app(GulzodaStorefront::class)->data('ru');

        $this->assertSame('ru', $data['locale']);
        $this->assertSame('Одежда', $data['categories'][0]['name']);
        $this->assertSame('Вышитая одежда и изящные изделия', $data['content']['hero']['title']);
        $this->assertTrue(collect($data['products'])->contains('name', 'Жакет с цветочной вышивкой'));
        $this->assertSame('Центр Ташкента — пример адреса', $data['contact']['address']);
        $this->assertSame('Узор и цвет', $data['content']['craft_process'][0]['title']);
    }

    public function test_approved_reference_sheet_keeps_decorative_hero_but_admin_can_use_a_real_photo(): void
    {
        $block = ContentBlock::create([
            'key' => 'gulzoda-hero', 'type' => ContentBlock::TYPE_BANNER,
            'title' => 'Gulzoda banneri', 'is_active' => true,
            'image' => '/design/gulzoda/assets/approved-atelier-reference.png',
        ]);
        $this->assertArrayNotHasKey('image', app(GulzodaStorefront::class)->data()['content']['hero']);

        $block->update(['image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg']);
        $this->assertSame('/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', app(GulzodaStorefront::class)->data()['content']['hero']['image']);
    }

    public function test_explicitly_disabled_blocks_have_false_visibility_and_absent_blocks_remain_visible(): void
    {
        ContentBlock::create(['key' => 'gulzoda-about', 'type' => 'about', 'title' => 'Yashirilgan', 'is_active' => false]);
        ContentBlock::create(['key' => 'gulzoda-craft-process', 'title' => 'Jarayon', 'type' => 'home_text', 'is_active' => false]);
        ContentBlock::create(['key' => 'gulzoda-contact', 'title' => 'Aloqa', 'type' => 'contact', 'is_active' => false]);
        ContentBlock::create(['key' => 'gulzoda-gallery', 'title' => 'Galereya', 'type' => 'home_text', 'is_active' => true, 'meta' => ['items' => []]]);

        $data = app(GulzodaStorefront::class)->data();

        $this->assertFalse($data['visibility']['about']);
        $this->assertFalse($data['visibility']['craft_process']);
        $this->assertFalse($data['visibility']['contact']);
        $this->assertTrue($data['visibility']['gallery']);
        $this->assertTrue($data['visibility']['hero']);
        $this->assertTrue($data['visibility']['portfolio']);
        $this->assertSame([], $data['content']['gallery']);
    }

    public function test_inactive_portfolio_entries_do_not_reappear_as_collection_fallback(): void
    {
        $this->assertNotEmpty(app(GulzodaStorefront::class)->data()['portfolio']);
        PortfolioItem::create([
            'title' => 'Yashirilgan ish', 'slug' => 'hidden-work', 'is_active' => false,
            'cover_image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg',
        ]);

        $this->assertSame([], app(GulzodaStorefront::class)->data()['portfolio']);
    }

    public function test_list_content_discards_malformed_entries_and_non_local_gallery_images(): void
    {
        ContentBlock::create(['key' => 'gulzoda-gallery', 'title' => 'Galereya', 'type' => 'home_text', 'is_active' => true, 'meta' => ['items' => [
            'bad', ['image' => ['bad']], ['image' => 'https://example.com/photo.jpg'], ['image' => '/../.env'],
            ['image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg', 'title' => 'Jaket'],
        ]]]);
        ContentBlock::create(['key' => 'gulzoda-faq', 'title' => 'Savollar', 'type' => 'home_text', 'is_active' => true, 'meta' => ['items' => [
            'bad', ['question' => ['bad'], 'answer' => 'Text'], ['question' => 'Savol', 'answer' => ['bad']],
            ['question' => 'Haqiqiy savol', 'answer' => 'Haqiqiy javob'],
        ]]]);
        ContentBlock::create(['key' => 'gulzoda-delivery', 'title' => 'Yetkazish', 'type' => 'home_text', 'is_active' => true, 'meta' => ['items' => 'bad']]);

        $data = app(GulzodaStorefront::class)->data();

        $this->assertCount(1, $data['content']['gallery']);
        $this->assertSame('Jaket', $data['content']['gallery'][0]['title']);
        $this->assertSame([['question' => 'Haqiqiy savol', 'answer' => 'Haqiqiy javob']], $data['content']['faq']);
        $this->assertSame([], $data['content']['delivery']);
    }

    public function test_real_contact_activation_never_publishes_missing_sample_channels_or_map(): void
    {
        ContentBlock::create(['key' => 'gulzoda-contact', 'title' => 'Aloqa', 'type' => 'contact', 'is_active' => true, 'meta' => [
            'phone_value' => '+998 91 123 45 67', 'telegram_value' => '@real_atelier', 'is_demo' => false,
        ]]);

        $contact = app(GulzodaStorefront::class)->data()['contact'];

        $this->assertSame('tel:+998911234567', $contact['phone_url']);
        $this->assertSame('https://t.me/real_atelier', $contact['telegram_url']);
        $this->assertSame('', $contact['instagram']);
        $this->assertSame('', $contact['address']);
        $this->assertSame('', $contact['hours']);
        $this->assertNull($contact['instagram_url']);
        $this->assertNull($contact['map']);
    }

    public function test_all_seeded_product_category_and_portfolio_descriptions_are_translated(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        foreach (['ru', 'en'] as $locale) {
            $data = app(GulzodaStorefront::class)->data($locale);
            foreach ($data['products'] as $product) {
                $this->assertSame(config('gulzoda.product_descriptions.'.$product['sku'].'.'.$locale), $product['description']);
            }
            foreach ($data['categories'] as $category) {
                $this->assertSame(config('gulzoda.categories.'.$category['id'].'.notes.'.$locale), $category['note']);
            }
            foreach ($data['portfolio'] as $item) {
                $this->assertNotEmpty($item['description']);
                $this->assertNotSame(PortfolioItem::findOrFail($item['id'])->description, $item['description']);
            }
        }
    }

    public function test_seed_only_fills_missing_translations_for_unchanged_recognized_source_fields(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $sample = Product::where('sku', 'GZ-201')->firstOrFail();
        $sample->update(['price' => 555000, 'translations' => ['ru' => ['name' => 'Admin tarjimasi'], 'en' => ['full_description' => '']]]);
        $edited = Product::where('sku', 'GZ-101')->firstOrFail();
        $edited->update(['full_description' => 'Admin yangi tavsifi', 'translations' => ['ru' => ['name' => 'Admin nomi']]]);
        $renamed = Product::where('sku', 'GZ-402')->firstOrFail();
        $renamed->update(['slug' => 'admin-product-slug', 'translations' => []]);
        $portfolio = PortfolioItem::where('slug', 'gulzoda-portfolio-gz-201')->firstOrFail();
        $portfolio->update(['translations' => ['ru' => ['title' => 'Admin portfolio']]]);
        $category = Category::where('slug', 'kiyimlar')->firstOrFail();
        $category->update(['translations' => ['ru' => ['name' => 'Admin kategoriya']]]);

        $this->seed(GulzodaCatalogSeeder::class);

        $this->assertSame(555000, (int) $sample->fresh()->price);
        $this->assertSame('Admin tarjimasi', $sample->fresh()->translations['ru']['name']);
        $this->assertSame(config('gulzoda.product_descriptions.GZ-201.ru'), $sample->fresh()->translations['ru']['full_description']);
        $this->assertSame('', $sample->fresh()->translations['en']['full_description']);
        $this->assertArrayNotHasKey('full_description', $edited->fresh()->translations['ru']);
        $this->assertSame('Admin nomi', $edited->fresh()->translations['ru']['name']);
        $this->assertSame([], $renamed->fresh()->translations);
        $this->assertSame(config('gulzoda-collection.portfolio.GZ-201.description.ru'), $portfolio->fresh()->translations['ru']['description']);
        $this->assertSame('Admin portfolio', $portfolio->fresh()->translations['ru']['title']);
        $this->assertSame(config('gulzoda.categories.kiyimlar.notes.ru'), $category->fresh()->translations['ru']['description']);
        $this->assertSame('Admin kategoriya', $category->fresh()->translations['ru']['name']);
    }

    public function test_uploaded_media_uses_the_configured_public_disk(): void
    {
        Storage::fake('gulzoda-storefront-public-'.getmypid());
        $disk = Storage::disk('gulzoda-storefront-public-'.getmypid());
        Storage::set('public', $disk);
        $disk->put('admin-uploads/storefront-test.jpg', 'photo bytes');
        $category = Category::create(['name' => 'Kiyimlar', 'slug' => 'kiyimlar']);
        $this->product($category, ['main_image' => 'admin-uploads/storefront-test.jpg']);

        $data = app(GulzodaStorefront::class)->data();

        $this->assertCount(1, $data['products']);
        $this->assertSame('/storage/admin-uploads/storefront-test.jpg', $data['products'][0]['images'][0]);
    }

    private function product(Category $category, array $attributes = []): Product
    {
        return Product::create(array_replace([
            'category_id' => $category->id, 'name' => 'Jaket', 'slug' => 'jaket-'.fake()->uuid(),
            'price' => 680000, 'is_active' => true,
            'main_image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg',
        ], $attributes));
    }
}
