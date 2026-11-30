<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPageTranslationEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'page-translation-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_text_editor_uses_human_fields_and_preserves_unedited_translation_metadata(): void
    {
        $translations = [
            'ru' => ['title' => 'Об ателье', 'meta' => ['image_note' => 'Образец', 'private_label' => ['keep' => true]]],
            'en' => ['content' => 'Embroidery atelier.', 'extra' => 'Keep this value'],
        ];
        $record = ContentBlock::query()->create([
            'key' => 'gulzoda-about', 'type' => ContentBlock::TYPE_ABOUT,
            'title' => 'Atelye', 'translations' => $translations,
        ]);

        $response = $this->get('/admin/atelier-settings')->assertOk()
            ->assertSee('data-admin-page-translations', false)
            ->assertSee('translation-ru-title')->assertSee('translation-en-content')
            ->assertDontSee('<textarea id="translations"', false)
            ->assertDontSee('RU / EN JSON');
        $payload = $this->translationPayload($response->getContent());
        $this->assertSame($translations, json_decode($payload, true, 512, JSON_THROW_ON_ERROR));

        $this->put('/admin/atelier-settings/'.$record->id, [
            'title' => 'Yangilangan atelye', 'is_active' => 1, 'translations' => $payload,
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/atelier-settings');
        $this->assertSame($translations, $record->fresh()->translations);
    }

    public function test_malformed_old_translation_input_recovers_saved_values_without_exposing_technical_json(): void
    {
        $saved = ['ru' => ['title' => 'Сохранённый заголовок']];
        ContentBlock::query()->create([
            'key' => 'gulzoda-about', 'type' => ContentBlock::TYPE_ABOUT,
            'title' => 'Atelye', 'translations' => $saved,
        ]);

        $response = $this->withSession(['_old_input' => ['translations' => '{invalid']])
            ->get('/admin/atelier-settings')->assertOk()
            ->assertSee('Saqlangan tarjimalar ochildi');
        $this->assertSame($saved, json_decode($this->translationPayload($response->getContent()), true, 512, JSON_THROW_ON_ERROR));
    }

    public function test_empty_translations_remain_optional_and_user_text_is_escaped(): void
    {
        $response = $this->get('/admin/footer-settings')->assertOk();
        $this->assertSame('{}', $this->translationPayload($response->getContent()));

        $attack = '</script><img onerror="alert(1)" src=x>';
        ContentBlock::query()->create([
            'key' => 'gulzoda-about', 'type' => ContentBlock::TYPE_ABOUT,
            'title' => 'Atelye', 'translations' => ['en' => ['content' => $attack]],
        ]);
        $response = $this->get('/admin/atelier-settings')->assertOk()->assertDontSee($attack, false);
        $this->assertSame($attack, json_decode($this->translationPayload($response->getContent()), true)['en']['content']);
    }

    public function test_translated_cards_keep_current_uploaded_photos_and_fall_back_to_original_text(): void
    {
        Storage::set('public', Storage::fake('page-translation-public-'.getmypid()));
        $translations = [
            'ru' => ['meta' => ['unchanged' => ['source' => 'keep'], 'items' => [
                ['title' => 'Красный узор', 'image' => 'https://example.test/old.jpg', 'caption_meta' => ['keep' => true]],
                ['title' => ''],
            ]]],
            'en' => ['meta' => ['unchanged' => 'Preserved without item translations']],
        ];

        $this->post('/admin/gallery-settings', [
            'title' => 'Galereya', 'is_active' => 1,
            'items' => [
                ['title' => 'Qizil naqsh', 'image' => UploadedFile::fake()->image('red.jpg')],
                ['title' => 'Oq naqsh', 'image' => UploadedFile::fake()->image('white.jpg')],
            ],
            'translations' => json_encode($translations, JSON_THROW_ON_ERROR),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/gallery-settings');
        $record = ContentBlock::query()->sole();
        $this->assertSame('Красный узор', $record->translations['ru']['meta']['items'][0]['title']);
        $this->assertSame('Oq naqsh', $record->translations['ru']['meta']['items'][1]['title']);
        foreach ($record->meta['items'] as $index => $item) {
            $this->assertSame($item['image'], $record->translations['ru']['meta']['items'][$index]['image']);
        }
        $this->assertSame(['keep' => true], $record->translations['ru']['meta']['items'][0]['caption_meta']);
        $this->assertSame(['source' => 'keep'], $record->translations['ru']['meta']['unchanged']);
        $this->assertSame($translations['en'], $record->translations['en']);

        $this->put('/admin/gallery-settings/'.$record->id, [
            'title' => 'Galereya', 'is_active' => 1,
            'items' => [
                ['title' => 'Yangi naqsh', 'image' => UploadedFile::fake()->image('new-red.jpg')],
                ['title' => 'Oq naqsh'],
            ],
            'translations' => json_encode($record->translations, JSON_THROW_ON_ERROR),
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/gallery-settings');
        $record->refresh();
        $this->assertSame($record->meta['items'][0]['image'], $record->translations['ru']['meta']['items'][0]['image']);
    }

    public function test_failed_card_save_restores_translation_to_original_row_after_a_removal(): void
    {
        $items = [
            ['question' => 'Birinchi savol?', 'answer' => 'Birinchi javob.'],
            ['question' => 'Ikkinchi savol?', 'answer' => 'Ikkinchi javob.'],
            ['question' => 'Uchinchi savol?', 'answer' => 'Uchinchi javob.'],
        ];
        ContentBlock::query()->create([
            'key' => 'gulzoda-faq', 'type' => ContentBlock::TYPE_HOME_TEXT,
            'title' => 'Savollar', 'meta' => ['items' => $items],
        ]);
        $translations = ['en' => ['meta' => ['items' => [
            ['question' => 'Second question?', 'answer' => 'Second answer.'],
            ['question' => 'Third question?', 'answer' => 'Third answer.'],
        ]]]];
        $items[0]['_remove'] = '1';
        $items[2]['answer'] = '';

        $response = $this->withSession(['_old_input' => [
            'items' => $items, 'translations' => json_encode($translations), 'translations_item_indices' => '[1,2]',
        ]])->get('/admin/faq-settings')->assertOk();
        $restored = json_decode($this->translationPayload($response->getContent()), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([1, 2], array_keys($restored['en']['meta']['items']));
        $this->assertSame('Second question?', $restored['en']['meta']['items'][1]['question']);
        $this->assertSame('Third question?', $restored['en']['meta']['items'][2]['question']);
    }

    private function translationPayload(string $html): string
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $input = (new DOMXPath($document))->query('//input[@type="hidden" and @name="translations"]')->item(0);
        $this->assertNotNull($input);

        return $input->getAttribute('value');
    }
}
