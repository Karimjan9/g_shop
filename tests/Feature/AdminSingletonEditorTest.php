<?php

namespace Tests\Feature;

use App\Admin\Support\AdminResourceRegistry;
use App\Models\ContentBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminSingletonEditorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'singleton-editor-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_empty_page_sections_open_their_create_form_without_writing_a_record(): void
    {
        $sections = collect(AdminResourceRegistry::all())->where('singleton', true);
        $this->assertNotEmpty($sections);

        foreach ($sections as $resource) {
            $this->get('/admin/'.$resource['key'])
                ->assertOk()
                ->assertViewIs('admin.resources.form')
                ->assertViewHas('record', null)
                ->assertViewHas('isSingleton', true)
                ->assertViewHas('pageTitle', $resource['label'])
                ->assertSee('action="/admin/'.$resource['key'].'"', false);
        }

        $this->assertDatabaseCount('content_blocks', 0);
    }

    public function test_single_page_opens_its_scoped_record_directly_and_ignores_obsolete_list_filters(): void
    {
        ContentBlock::query()->create(['type' => ContentBlock::TYPE_ABOUT, 'key' => 'other-about', 'title' => 'Boshqa yozuv']);
        $record = $this->atelier();

        $this->get('/admin/atelier-settings?search=not-a-match&is_active=0')
            ->assertOk()
            ->assertViewIs('admin.resources.form')
            ->assertViewHas('record', fn ($value): bool => $value->is($record))
            ->assertViewHas('formData', fn (array $data): bool => $data['title'] === $record->title)
            ->assertSee('action="/admin/atelier-settings/'.$record->id.'"', false)
            ->assertDontSee('class="admin-list-table', false);

        $this->get('/admin/atelier-settings/'.$record->id.'/edit')
            ->assertOk()->assertViewHas('isSingleton', true);
        $this->assertDatabaseCount('content_blocks', 2);
    }

    public function test_creating_and_saving_page_content_returns_to_the_same_direct_editor(): void
    {
        $this->post('/admin/atelier-settings', [
            'title' => 'Kashta atelyesi', 'content' => 'Har bir naqsh o‘ziga xos.', 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/atelier-settings');
        $record = ContentBlock::query()->sole();

        $this->put('/admin/atelier-settings/'.$record->id, [
            'title' => 'Yangilangan atelye', 'content' => 'Yangi matn.',
        ])->assertSessionHasNoErrors()->assertRedirect('/admin/atelier-settings');

        $this->get('/admin/atelier-settings')
            ->assertOk()
            ->assertViewHas('record', fn ($value): bool => $value->is($record))
            ->assertViewHas('formData', fn (array $data): bool => $data['title'] === 'Yangilangan atelye' && $data['is_active'] === false);
        $this->assertDatabaseCount('content_blocks', 1);
    }

    public function test_invalid_content_returns_to_direct_editor_with_input_and_preserves_stored_content(): void
    {
        $record = $this->atelier();

        $this->from('/admin/atelier-settings')->put('/admin/atelier-settings/'.$record->id, [
            'title' => '', 'content' => 'Saqlanmagan yangi matn.', 'is_active' => 1,
        ])->assertRedirect('/admin/atelier-settings')
            ->assertSessionHasErrors('title')
            ->assertSessionHasInput('content', 'Saqlanmagan yangi matn.');

        $this->get('/admin/atelier-settings')
            ->assertOk()->assertSee('Saqlanmagan yangi matn.');
        $this->assertSame('Atelye haqida', $record->fresh()->title);
        $this->assertSame('Asl matn.', $record->fresh()->content);
    }

    public function test_page_sections_use_visibility_instead_of_a_delete_action(): void
    {
        foreach (collect(AdminResourceRegistry::all())->where('singleton', true) as $resource) {
            $this->assertFalse($resource['delete']);
        }

        $record = $this->atelier();
        $this->delete('/admin/atelier-settings/'.$record->id)->assertNotFound();
        $this->assertDatabaseHas('content_blocks', ['id' => $record->id]);
    }

    public function test_collection_resources_still_open_a_searchable_list(): void
    {
        $this->get('/admin/products?search=kashta&is_active=1')
            ->assertOk()->assertViewIs('admin.resources.index')
            ->assertViewHas('records')->assertViewHas('canCreate', true);
        $this->get('/admin/products/create')->assertOk()->assertViewHas('isSingleton', false);
        $this->get('/admin/orders?status=unexpected')->assertSessionHasErrors('status');
    }

    private function atelier(): ContentBlock
    {
        return ContentBlock::query()->create([
            'type' => ContentBlock::TYPE_ABOUT, 'key' => 'gulzoda-about',
            'title' => 'Atelye haqida', 'content' => 'Asl matn.', 'is_active' => true,
        ]);
    }
}
