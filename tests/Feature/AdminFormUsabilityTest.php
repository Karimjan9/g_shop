<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFormUsabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'form-usability-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_product_form_places_photos_and_price_before_collapsed_translations(): void
    {
        $category = Category::query()->create(['name' => 'Sumkalar', 'slug' => 'sumkalar']);
        $product = Product::query()->create([
            'category_id' => $category->id, 'name' => 'Anor sumka', 'slug' => 'anor-sumka',
            'price' => 320000, 'stock_quantity' => 0, 'stock_status' => 'out_of_stock',
            'availability_mode' => 'made_to_order',
            'translations' => ['ru' => ['name' => 'Сумка с гранатом'], 'en' => ['name' => 'Pomegranate bag']],
        ]);

        $response = $this->get('/admin/products/'.$product->id.'/edit')->assertOk();
        $response->assertSeeInOrder(['id="field-main_image"', 'id="field-price"', 'id="field-translations"'], false);
        $response->assertSee('x-data="{ sectionOpen: false }"', false);
        $response->assertSee('name="translations[ru][name]"', false)->assertSee('Сумка с гранатом');
        $response->assertSee('name="translations[en][name]"', false)->assertSee('Pomegranate bag');
        $response->assertSee('data-admin-edit-form', false)->assertSee('data-admin-save-button', false);
        $response->assertSee('Narx (so‘m)')->assertSee('Ixtiyoriy')->assertSee('Majburiy maydonlar');
        $response->assertSee('aria-label="Tahrirlash bo‘limlari"', false);
    }

    public function test_validation_summary_links_to_the_invalid_field_and_opens_its_translation_section(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag([
            'translations.ru.name' => ['Ruscha nom juda uzun.'],
            'price' => ['Narx musbat son bo‘lishi kerak.'],
        ]));

        $response = $this->withSession(['errors' => $errors])->get('/admin/products/create')->assertOk();
        $response->assertSee('id="admin-form-errors"', false);
        $response->assertSee('href="#field-translations" data-admin-error-link', false);
        $response->assertSee('href="#field-price" data-admin-error-link', false);
        $response->assertSee('x-data="{ sectionOpen: true }"', false);
        $response->assertSee('id="price-error"', false)->assertSee('aria-describedby="price-error"', false);
        $response->assertSee('Ruscha nom juda uzun.')->assertSee('Narx musbat son bo‘lishi kerak.');
        $this->assertSame(1, substr_count($response->getContent(), 'id="admin-form-errors"'));
    }

    public function test_card_editor_keeps_upload_names_and_makes_pending_removal_clear(): void
    {
        $response = $this->get('/admin/gallery-settings/create')->assertOk();
        $response->assertSee('admin-form-card-list', false);
        $response->assertSee('Kartani olib tashlash', false)->assertSee('Qayta tiklash');
        $response->assertSee('Bu karta saqlagandan keyin olib tashlanadi.');
        $response->assertSee('Karta qo‘shish');
        $response->assertSee("'items[' + index + '][image]'", false);
        $response->assertSee("'items[' + index + '][_remove]'", false);
        $response->assertSee('accept="image/jpeg,image/png,image/webp"', false);
    }

    public function test_edit_user_password_remains_optional_while_new_user_password_is_required(): void
    {
        $viewer = User::factory()->create(['login' => 'form-usability-viewer']);
        $create = $this->get('/admin/users/create')->assertOk()->getContent();
        $edit = $this->get('/admin/users/'.$viewer->id.'/edit')->assertOk()->getContent();
        preg_match('/<input\s+id="password"[^>]*>/s', $create, $newPassword);
        preg_match('/<input\s+id="password"[^>]*>/s', $edit, $existingPassword);
        $this->assertArrayHasKey(0, $newPassword);
        $this->assertArrayHasKey(0, $existingPassword);
        $this->assertMatchesRegularExpression('/\brequired\b/', $newPassword[0]);
        $this->assertDoesNotMatchRegularExpression('/\brequired\b/', $existingPassword[0]);
    }
}
