<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Models\User;
use App\Support\GulzodaStorefront;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminBannerSimplicityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'banner-simplicity-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_editor_uses_plain_fields_and_section_choices_without_technical_settings(): void
    {
        $response = $this->get('/admin/banners')->assertOk();
        $response->assertSee('Sarlavha')->assertSee('Qisqa matn')->assertSee('Banner rasmi');
        $response->assertSee('Tugmalar va kichik yozuv')->assertSee('Tarjimalar');
        $response->assertDontSee('Tartib raqami')->assertDontSee('Texnik sozlamalar');

        $xpath = $this->editorXpath($response->getContent());
        foreach (['type', 'key', 'sort_order', 'meta'] as $field) {
            $this->assertSame(0, $xpath->query('//*[@data-admin-edit-form]//*[@name="'.$field.'"]')->length);
        }
        foreach (['link', 'secondary_link'] as $field) {
            $this->assertSame(1, $xpath->query('//*[@data-admin-edit-form]//select[@name="'.$field.'"]')->length);
            $this->assertSame(0, $xpath->query('//*[@data-admin-edit-form]//input[@name="'.$field.'"]')->length);
        }
        $this->assertDatabaseCount('content_blocks', 0);
    }

    public function test_minimal_first_save_creates_the_single_banner_with_server_owned_identity_and_defaults(): void
    {
        $this->post('/admin/banners', $this->simplePayload())
            ->assertSessionHasNoErrors()->assertRedirect('/admin/banners');

        $record = ContentBlock::query()->sole();
        $this->assertSame(ContentBlock::TYPE_BANNER, $record->type);
        $this->assertSame('gulzoda-hero', $record->key);
        $this->assertSame(1, (int) $record->sort_order);
        $this->assertTrue($record->is_active);
        $this->assertTrue($record->meta['gulzoda']);
        $hero = app(GulzodaStorefront::class)->data('uz')['content']['hero'];
        $this->assertSame('Yangi kashta kolleksiyasi', $hero['title']);
        $this->assertSame('Qo‘lda bezatilgan buyumlar.', $hero['text']);
        $this->assertSame('#katalog', $hero['primary_link']);
        $this->assertSame('#maxsus-kashta', $hero['secondary_link']);
        $this->assertDatabaseCount('content_blocks', 1);
    }

    public function test_simple_text_save_preserves_the_existing_photo_order_buttons_metadata_and_translations(): void
    {
        Storage::set('public', Storage::fake('banner-simplicity-public-'.getmypid()));
        $record = $this->banner();
        Storage::disk('public')->put($record->image, 'existing-photo');
        $original = $record->only(['image', 'sort_order', 'subtitle', 'link', 'translations']);
        $meta = $record->meta;

        $this->put('/admin/banners/'.$record->id, $this->simplePayload())
            ->assertSessionHasNoErrors()->assertRedirect('/admin/banners');

        $record->refresh();
        $this->assertSame($original, $record->only(array_keys($original)));
        foreach ($meta as $key => $value) {
            $this->assertSame($value, $record->meta[$key]);
        }
        $this->assertSame('Yangi kashta kolleksiyasi', $record->title);
        $this->assertSame('Qo‘lda bezatilgan buyumlar.', $record->content);
        Storage::disk('public')->assertExists($record->image);
        $this->assertSame([$record->image], Storage::disk('public')->allFiles());
    }

    public function test_section_choices_change_real_button_destinations_and_reject_unsafe_links(): void
    {
        $record = $this->banner();
        $record->update(['link' => '#mavjud-qism']);
        $response = $this->get('/admin/banners')->assertOk();
        $xpath = $this->editorXpath($response->getContent());
        $this->assertSame(1, $xpath->query('//select[@name="link"]/option[@value="#mavjud-qism" and @selected]')->length);

        $this->put('/admin/banners/'.$record->id, $this->simplePayload() + [
            'primary_label' => 'Buyumlarni tanlash', 'link' => '#katalog',
            'secondary_label' => 'Buyurtma berish', 'secondary_link' => '#buyurtma',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/banners');

        $hero = app(GulzodaStorefront::class)->data('uz')['content']['hero'];
        $this->assertSame('Buyumlarni tanlash', $hero['primary_label']);
        $this->assertSame('#katalog', $hero['primary_link']);
        $this->assertSame('Buyurtma berish', $hero['secondary_label']);
        $this->assertSame('#buyurtma', $hero['secondary_link']);

        $this->from('/admin/banners')->put('/admin/banners/'.$record->id, $this->simplePayload() + [
            'link' => 'javascript:alert(1)', 'secondary_link' => 'https://example.com/',
        ])->assertRedirect('/admin/banners')->assertSessionHasErrors(['link', 'secondary_link']);
        $this->assertSame('#katalog', $record->fresh()->link);
        $this->assertSame('#buyurtma', $record->fresh()->meta['secondary_link']);
    }

    public function test_visibility_can_be_turned_off_without_removing_the_banner_or_its_content(): void
    {
        $record = $this->banner();
        $payload = $this->simplePayload();
        unset($payload['is_active']);

        $this->put('/admin/banners/'.$record->id, $payload)
            ->assertSessionHasNoErrors()->assertRedirect('/admin/banners');

        $this->assertFalse($record->fresh()->is_active);
        $this->assertFalse(app(GulzodaStorefront::class)->data('uz')['visibility']['hero']);
        $this->assertSame('Yangi kashta kolleksiyasi', $record->fresh()->title);
        $this->assertDatabaseCount('content_blocks', 1);
        $this->delete('/admin/banners/'.$record->id)->assertNotFound();
    }

    public function test_partial_translation_edit_clears_only_explicit_blanks_and_retains_unknown_locale_data(): void
    {
        $record = $this->banner();
        $original = $record->translations;

        $this->put('/admin/banners/'.$record->id, $this->simplePayload() + [
            'translations' => ['ru' => [
                'title' => 'Новая коллекция вышивки', 'subtitle' => '',
                'meta' => ['primary_label' => ''],
            ]],
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/banners');

        $translations = $record->fresh()->translations;
        $this->assertSame('Новая коллекция вышивки', $translations['ru']['title']);
        $this->assertTrue(blank(data_get($translations, 'ru.subtitle')));
        $this->assertTrue(blank(data_get($translations, 'ru.meta.primary_label')));
        $this->assertSame($original['ru']['content'], $translations['ru']['content']);
        $this->assertSame($original['ru']['meta']['secondary_label'], $translations['ru']['meta']['secondary_label']);
        $this->assertSame($original['ru']['meta']['presentation_note'], $translations['ru']['meta']['presentation_note']);
        $this->assertSame($original['ru']['custom_note'], $translations['ru']['custom_note']);
        $this->assertSame($original['en'], $translations['en']);
        $this->assertSame($original['fr'], $translations['fr']);

        $hero = app(GulzodaStorefront::class)->data('ru')['content']['hero'];
        $this->assertSame('Новая коллекция вышивки', $hero['title']);
        $this->assertSame('GULZODA ATELYESI', $hero['eyebrow']);
        $this->assertSame('Kolleksiyani ochish', $hero['primary_label']);
        $this->assertSame('Индивидуальный заказ', $hero['secondary_label']);
    }

    public function test_invalid_save_retains_draft_text_and_unchecked_visibility_without_changing_stored_banner(): void
    {
        $record = $this->banner();
        $original = $record->fresh()->getAttributes();
        $draft = 'Saqlanmagan yangi banner matni.';

        $this->from('/admin/banners')->put('/admin/banners/'.$record->id, [
            'title' => '', 'content' => $draft,
        ])->assertRedirect('/admin/banners')
            ->assertSessionHasErrors('title')
            ->assertSessionHasInput('content', $draft);

        $response = $this->get('/admin/banners')->assertOk()->assertSee($draft);
        $xpath = $this->editorXpath($response->getContent());
        $this->assertSame(1, $xpath->query('//*[@data-admin-edit-form]//input[@name="is_active" and not(@checked)]')->length);
        $this->assertSame($draft, $xpath->query('//*[@data-admin-edit-form]//textarea[@name="content"]')->item(0)->textContent);
        $this->assertSame(1, $xpath->query('//*[@data-banner-hidden and not(@hidden)]')->length);
        $this->assertSame($original, $record->fresh()->getAttributes());
        $this->assertTrue($record->fresh()->is_active);
        $this->assertDatabaseCount('content_blocks', 1);
    }

    private function simplePayload(): array
    {
        return [
            'title' => 'Yangi kashta kolleksiyasi',
            'content' => 'Qo‘lda bezatilgan buyumlar.',
            'is_active' => 1,
        ];
    }

    private function banner(): ContentBlock
    {
        return ContentBlock::query()->create([
            'type' => ContentBlock::TYPE_BANNER, 'key' => 'gulzoda-hero',
            'title' => 'Asl sarlavha', 'subtitle' => 'GULZODA ATELYESI',
            'content' => 'Asl kirish matni.', 'link' => '#ishlarimiz',
            'image' => 'admin-uploads/image/existing-banner.jpg', 'sort_order' => 37, 'is_active' => true,
            'meta' => [
                'gulzoda' => true, 'primary_label' => 'Kolleksiyani ochish',
                'secondary_label' => 'Naqsh yuborish', 'secondary_link' => '#aloqa',
                'hero_main_title' => 'Mavjud qo‘shimcha sarlavha',
                'presentation_note' => ['source' => 'admin', 'keep' => true],
            ],
            'translations' => [
                'ru' => [
                    'title' => 'Коллекция Gulzoda', 'subtitle' => 'АТЕЛЬЕ GULZODA',
                    'content' => 'Сохранённый вводный текст.', 'custom_note' => 'Неизвестное поле',
                    'meta' => [
                        'primary_label' => 'Открыть коллекцию', 'secondary_label' => 'Индивидуальный заказ',
                        'presentation_note' => ['keep' => 'данные'],
                    ],
                ],
                'en' => ['title' => 'Gulzoda collection', 'meta' => ['secondary_label' => 'Custom embroidery']],
                'fr' => ['title' => 'Collection Gulzoda', 'meta' => ['custom_note' => 'preserved']],
            ],
        ]);
    }

    private function editorXpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="utf-8" ?>'.$html);

        return new DOMXPath($document);
    }
}
