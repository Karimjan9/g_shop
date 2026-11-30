<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\CustomOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\GulzodaStorefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPageContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'content-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_process_gallery_and_consultation_photo_can_be_changed_without_changing_product_photographs(): void
    {
        Storage::set('public', Storage::fake('admin-craft-public-'.getmypid()));
        $this->post('/admin/craft-gallery', [
            'title' => 'Kashta jarayoni suratlari', 'is_active' => 1,
            'items' => [['title' => 'Ignada kashta tikish', 'image' => UploadedFile::fake()->image('needle.jpg')]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $data = app(GulzodaStorefront::class)->data('uz');
        $this->assertSame('Ignada kashta tikish', $data['content']['craft_gallery'][0]['title']);
        $this->assertStringStartsWith('/storage/admin-uploads/', $data['content']['craft_gallery'][0]['image']);

        $this->post('/admin/custom-settings', [
            'title' => 'Maxsus kashta', 'button' => 'Buyurtma', 'is_active' => 1,
            'consultation_image' => UploadedFile::fake()->image('thread-colours.jpg'),
            'consultation_image_alt' => 'Rangli kashta iplari',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $custom = app(GulzodaStorefront::class)->data('uz')['content']['custom'];
        $this->assertStringStartsWith('/storage/admin-uploads/', $custom['consultation_image']);
        $this->assertSame('Rangli kashta iplari', $custom['consultation_image_alt']);
        $this->assertSame(0, Product::count());
    }

    public function test_plain_section_editors_render_and_save_texts_to_the_storefront(): void
    {
        foreach (['atelier-settings', 'gallery-settings', 'craft-process', 'order-steps', 'custom-settings', 'faq-settings', 'footer-settings'] as $resource) {
            $this->get('/admin/'.$resource.'/create')->assertOk()->assertSee('Tarjimalar');
        }
        foreach (['atelier-settings' => 'about', 'custom-settings' => 'custom', 'footer-settings' => 'footer'] as $resource => $section) {
            $payload = ['title' => 'Gulzoda '.$section, 'content' => $section.' uchun yangi matn', 'is_active' => 1];
            if ($section === 'custom') {
                $payload['button'] = 'Naqsh yuborish';
            }
            $payload['translations'] = json_encode(['en' => ['title' => 'Gulzoda '.$section.' EN', 'content' => 'Updated text']], JSON_THROW_ON_ERROR);
            $this->post('/admin/'.$resource, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $data = app(GulzodaStorefront::class)->data('uz');
            $this->assertSame($payload['title'], $data['content'][$section]['title']);
            $this->assertSame($payload['content'], $data['content'][$section]['text']);
            $this->assertSame('Gulzoda '.$section.' EN', app(GulzodaStorefront::class)->data('en')['content'][$section]['title']);
        }
        $this->assertSame('Naqsh yuborish', app(GulzodaStorefront::class)->data('uz')['content']['custom']['button']);
    }

    public function test_plain_card_lists_add_remove_translate_and_disable_public_sections(): void
    {
        foreach (['craft-process' => 'craft_process', 'order-steps' => 'order_steps', 'faq-settings' => 'faq'] as $resource => $section) {
            $first = $section === 'faq' ? ['question' => 'Savol?', 'answer' => 'Aniq javob.'] : ['title' => 'Naqsh tanlash', 'text' => 'Mijoz bilan kelishamiz.'];
            $payload = ['title' => $resource, 'items' => [$first], 'is_active' => 1];
            $this->post('/admin/'.$resource, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $record = ContentBlock::query()->where('key', 'gulzoda-'.str_replace('_', '-', $section))->sole();
            $this->assertSame([$first], app(GulzodaStorefront::class)->data('uz')['content'][$section]);
            $second = $section === 'faq' ? ['question' => 'Ikkinchi savol?', 'answer' => 'Yangi javob.'] : ['title' => 'Kashta tikish', 'text' => 'Tanlangan naqsh ishlanadi.'];
            $payload['items'] = [$first + ['_remove' => '1'], $second];
            $payload['translations'] = json_encode(['en' => ['meta' => ['items' => [$second]]]], JSON_THROW_ON_ERROR);
            $this->put('/admin/'.$resource.'/'.$record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame([$second], app(GulzodaStorefront::class)->data('uz')['content'][$section]);
            $this->assertSame([$second], app(GulzodaStorefront::class)->data('en')['content'][$section]);
            unset($payload['is_active']);
            $this->put('/admin/'.$resource.'/'.$record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertFalse(app(GulzodaStorefront::class)->data('uz')['visibility'][$section]);
        }
    }

    public function test_gallery_editor_preserves_server_owned_images_and_removes_uploaded_files(): void
    {
        Storage::set('public', Storage::fake('admin-content-public-'.getmypid()));
        $payload = ['title' => 'Atelye galereyasi', 'is_active' => 1, 'items' => [
            ['title' => 'Kashta namunasi', 'image' => UploadedFile::fake()->image('kashta.jpg')],
            ['title' => 'Gul naqshi', 'image' => UploadedFile::fake()->image('gul.jpg')],
        ]];
        $this->post('/admin/gallery-settings', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $record = ContentBlock::query()->where('key', 'gulzoda-gallery')->sole();
        $first = $record->meta['items'][0]['image'];
        $second = $record->meta['items'][1]['image'];
        Storage::disk('public')->assertExists([$first, $second]);
        $this->get('/admin/gallery-settings/'.$record->id.'/edit')->assertOk()->assertSee('Karta qo‘shish');
        $payload['items'] = [['title' => 'Yangi nom'], ['title' => 'Gul naqshi', '_remove' => 1]];
        $this->put('/admin/gallery-settings/'.$record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([['title' => 'Yangi nom', 'image' => $first]], $record->fresh()->meta['items']);
        Storage::disk('public')->assertExists($first);
        Storage::disk('public')->assertMissing($second);
        $payload['items'][0]['image'] = '../../private-file';
        $this->put('/admin/gallery-settings/'.$record->id, $payload)->assertSessionHasErrors('items.0.image');
        $this->delete('/admin/gallery-settings/'.$record->id)->assertNotFound();
        Storage::disk('public')->assertExists($first);
        $this->assertDatabaseHas('content_blocks', ['id' => $record->id]);
    }

    public function test_gallery_can_start_from_approved_server_photos_without_reuploading(): void
    {
        $items = collect(config('gulzoda.content.gallery'))->map(fn ($item) => ['title' => $item['title']])->all();
        $this->post('/admin/gallery-settings', ['title' => 'Galereya', 'items' => $items, 'is_active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertCount(4, app(GulzodaStorefront::class)->data('uz')['content']['gallery']);
    }

    public function test_incomplete_malformed_and_scripted_section_inputs_do_not_break_editors(): void
    {
        $this->from('/admin/faq-settings/create')->post('/admin/faq-settings', ['title' => 'Savollar', 'items' => [['question' => 'Savol bor', 'answer' => '']]])->assertSessionHasErrors('items.0.answer');
        $this->get('/admin/faq-settings/create')->assertOk();
        $this->from('/admin/faq-settings/create')->post('/admin/faq-settings', ['title' => 'Savollar', 'items' => ['bad-row']])->assertSessionHasErrors('items.0');
        $this->get('/admin/faq-settings/create')->assertOk();
        $this->post('/admin/faq-settings', ['title' => 'Savollar', 'items' => ['evil-key' => ['question' => 'Q?', 'answer' => 'A.']]])->assertSessionHasErrors('items');
        $this->post('/admin/atelier-settings', ['title' => 'Atelye', 'translations' => '"not-an-object"'])->assertSessionHasErrors('translations');
        $this->post('/admin/banners', [
            'title' => 'Gulzoda', 'key' => 'gulzoda-hero', 'link' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('link');
    }

    public function test_singleton_editors_reuse_existing_records_and_advanced_keys_are_unique(): void
    {
        $record = ContentBlock::query()->create(['type' => ContentBlock::TYPE_ABOUT, 'key' => 'gulzoda-about', 'title' => 'Atelye']);
        $this->get('/admin/atelier-settings/create')->assertRedirect('/admin/atelier-settings/'.$record->id.'/edit');
        $this->get('/admin/atelier-settings')->assertOk()->assertDontSee('Yangi atelye haqida');
        $this->post('/admin/atelier-settings', ['title' => 'Takroriy'])->assertSessionHasErrors('title');
        $this->post('/admin/content-blocks', ['type' => ContentBlock::TYPE_ABOUT, 'key' => 'gulzoda-about', 'title' => 'Takroriy'])->assertSessionHasErrors('key');
        $this->assertDatabaseCount('content_blocks', 1);
    }

    public function test_failed_database_save_keeps_original_photo_and_cleans_the_new_upload(): void
    {
        Storage::set('public', Storage::fake('admin-content-public-'.getmypid()));
        $oldImage = 'admin-uploads/main_image/original.jpg';
        Storage::disk('public')->put($oldImage, 'original');
        $category = Category::query()->create(['name' => 'Sumkalar', 'slug' => 'sumkalar']);
        $product = Product::query()->create(['category_id' => $category->id, 'name' => 'Sumka', 'slug' => 'sumka', 'price' => 100000, 'main_image' => $oldImage]);
        DB::statement("CREATE TRIGGER fail_product_update BEFORE UPDATE ON products BEGIN SELECT RAISE(ABORT, 'Simulated database error'); END");
        $this->put('/admin/products/'.$product->id, [
            'category_id' => $category->id, 'name' => 'Yangi sumka', 'slug' => 'sumka', 'price' => 150000,
            'stock_status' => Product::STOCK_IN, 'availability_mode' => Product::AVAILABILITY_AVAILABLE,
            'main_image' => UploadedFile::fake()->image('new.jpg'),
        ])->assertStatus(500);
        Storage::disk('public')->assertExists($oldImage);
        $this->assertSame([$oldImage], Storage::disk('public')->allFiles());
        $this->assertSame($oldImage, $product->fresh()->main_image);
    }

    public function test_customer_text_is_escaped_and_attachment_links_use_only_internal_ids(): void
    {
        $attack = '<script>alert("client")</script>';
        $order = Order::query()->create(['order_number' => 'GZ-XSS-1', 'customer_name' => $attack, 'phone' => '+998901234567']);
        $order->items()->create(['product_id' => '1', 'product_title' => $attack, 'unit_price' => 100000, 'quantity' => 1, 'total_price' => 100000]);
        $this->get('/admin/orders/'.$order->id.'/edit')->assertOk()->assertSee(e($attack), false)->assertDontSee($attack, false);
        $custom = CustomOrder::query()->create(['order_number' => 'GZ-XSS-2', 'customer_name' => $attack, 'phone' => '+998901234567', 'product_name' => $attack, 'sample_image' => '../../.env']);
        $this->get('/admin/custom-orders/'.$custom->id.'/edit')->assertOk()->assertSee(e($attack), false)->assertDontSee($attack, false)->assertDontSee('../../.env', false)->assertSee('/admin/custom-orders/'.$custom->id.'/sample-image', false);
        $this->get('/admin/custom-orders/'.$custom->id.'/sample-image')->assertNotFound();
    }

    public function test_admin_list_filters_reject_array_inputs_and_unknown_values(): void
    {
        $this->getJson('/admin/orders?search[]=bad')->assertUnprocessable()->assertJsonValidationErrors('search');
        $this->getJson('/admin/orders?status[]=new')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->getJson('/admin/orders?status=unexpected')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->get('/admin/orders?status=new')->assertOk();
    }

    public function test_banner_editor_controls_visible_text_buttons_and_translations(): void
    {
        $this->post('/admin/banners', [
            'key' => 'gulzoda-hero', 'title' => 'Gulzoda kashtachilik', 'subtitle' => 'GULZODA ATELYESI',
            'content' => 'Naqshlar bilan bezatilgan buyumlar.', 'link' => '#katalog', 'is_active' => 1,
            'primary_label' => 'Kolleksiyani ochish', 'secondary_label' => 'Naqsh yuborish', 'secondary_link' => '#buyurtma',
            'translations' => ['en' => ['title' => 'Gulzoda embroidery', 'meta' => ['primary_label' => 'Explore collection', 'secondary_label' => 'Send a pattern']]],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $hero = app(GulzodaStorefront::class)->data('uz')['content']['hero'];
        $this->assertSame('Gulzoda kashtachilik', $hero['title']);
        $this->assertSame('Kolleksiyani ochish', $hero['primary_label']);
        $this->assertSame('#katalog', $hero['primary_link']);
        $this->assertSame('#buyurtma', $hero['secondary_link']);
        $translated = app(GulzodaStorefront::class)->data('en')['content']['hero'];
        $this->assertSame('Gulzoda embroidery', $translated['title']);
        $this->assertSame('Explore collection', $translated['primary_label']);
        $this->assertSame('Send a pattern', $translated['secondary_label']);
    }

    public function test_role_management_routes_cannot_rename_or_delete_the_admin_role(): void
    {
        $role = Role::findByName('admin', 'web');
        $this->get('/admin/roles')->assertNotFound();
        $this->put('/admin/roles/'.$role->id, ['name' => 'renamed-role'])->assertNotFound();
        $this->delete('/admin/roles/'.$role->id)->assertNotFound();
        $this->assertSame('admin', $role->fresh()->name);
        $this->assertTrue(auth()->user()->fresh()->hasRole('admin'));
    }
}
