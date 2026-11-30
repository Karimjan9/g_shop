<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProductVariantsTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'variants-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
        $this->category = Category::query()->create(['name' => 'Sumkalar', 'slug' => 'sumkalar', 'is_active' => true]);
    }

    public function test_editor_renders_four_plain_groups_and_keeps_advanced_ids_out_of_the_merchants_form(): void
    {
        $product = $this->product();
        $response = $this->get('/admin/products/'.$product->id.'/edit')->assertOk();
        foreach (['material', 'size', 'color', 'method'] as $group) {
            $response->assertSee('data-variant-group="'.$group.'"', false);
        }
        $response->assertSee('O‘lcham, rang va boshqa tanlovlar')->assertSee('Variant qo‘shish')->assertSee('Guruhni bo‘shatish');
        $response->assertSee('productVariantEditor(', false)->assertSee('name="variant_options_present"', false);
        $response->assertSee('Ruscha va inglizcha nomlar')->assertSee('Rang namunasi');
        $response->assertSee('Paxta')->assertSee('Cotton');
        $response->assertDontSee('<textarea id="variant_options"', false);
        $response->assertSeeInOrder(['id="field-price"', 'id="field-variant_options"', 'id="field-translations"'], false);
    }

    public function test_admin_creates_normalized_choices_and_optional_color_sample(): void
    {
        $payload = $this->payload() + [
            'variant_options_present' => 1,
            'variant_options' => [
                'material' => [
                    ['id' => 'cotton', 'label' => ' Paxta ', 'translations' => ['ru' => ' Хлопок ', 'en' => ' Cotton ']],
                    ['id' => '', 'label' => 'Ipak', 'translations' => ['ru' => '', 'en' => '']],
                    ['id' => '', 'label' => '', 'translations' => ['ru' => '', 'en' => '']],
                ],
                'size' => [['id' => 'medium', 'label' => 'M']],
                'color' => [['id' => 'ivory', 'label' => 'Krem', 'swatch' => '#fff']],
                'method' => [['id' => 'hand', 'label' => 'Qo‘l kashtasi']],
            ],
        ];

        $this->post('/admin/products', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::query()->sole();
        $this->assertSame([
            ['id' => 'cotton', 'label' => 'Paxta', 'translations' => ['ru' => 'Хлопок', 'en' => 'Cotton']],
            ['id' => 'ipak', 'label' => 'Ipak'],
        ], $product->variant_options['material']);
        $this->assertSame([['id' => 'ivory', 'label' => 'Krem', 'swatch' => '#FFFFFF']], $product->variant_options['color']);
        $this->assertSame('medium', $product->variant_options['size'][0]['id']);
        $this->assertSame('hand', $product->variant_options['method'][0]['id']);
        $this->assertEquals(320000, $product->price);
    }

    public function test_renaming_a_choice_preserves_its_stable_id_and_removed_rows_can_be_replaced(): void
    {
        $product = $this->product();
        $variants = $this->choices();
        $variants['material'][0]['label'] = 'Tabiiy paxta';
        $variants['material'][] = ['id' => 'obsolete', 'label' => 'Eski mato', '_remove' => 1];
        $variants['material'][] = ['id' => 'silk', 'label' => 'Ipak'];
        $this->put('/admin/products/'.$product->id, $this->payload() + ['variant_options' => $variants])->assertSessionHasNoErrors()->assertRedirect();

        $saved = $product->fresh()->variant_options;
        $this->assertSame(['cotton', 'silk'], array_column($saved['material'], 'id'));
        $this->assertSame('Tabiiy paxta', $saved['material'][0]['label']);
        $this->assertArrayNotHasKey('_remove', $saved['material'][0]);
        $this->assertSame([0, 1], array_keys($saved['material']));
    }

    public function test_unrelated_update_keeps_choices_but_explicit_empty_editor_clears_them(): void
    {
        $product = $this->product();
        $this->put('/admin/products/'.$product->id, $this->payload())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($this->choices(), $product->fresh()->variant_options);

        $this->put('/admin/products/'.$product->id, $this->payload() + ['variant_options_present' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame([], $product->fresh()->variant_options);
    }

    public function test_invalid_codes_labels_duplicates_and_color_values_are_rejected_without_changing_the_product(): void
    {
        $product = $this->product();
        $invalid = [
            [['material' => [['id' => 'bad code', 'label' => 'Paxta']]], 'variant_options.material.0.id'],
            [['size' => [['id' => 'medium', 'label' => str_repeat('a', 81)]]], 'variant_options.size.0.label'],
            [['color' => [['id' => 'red', 'label' => 'Qizil', 'swatch' => 'red']]], 'variant_options.color.0.swatch'],
            [['material' => [['id' => 'cotton', 'label' => 'Paxta', 'swatch' => '#ffffff']]], 'variant_options.material.0.swatch'],
            [['material' => [['id' => 'cotton', 'label' => 'Paxta'], ['id' => 'cotton', 'label' => 'Boshqa paxta']]], 'variant_options.material.1.id'],
            [['unknown' => [['id' => 'new', 'label' => 'Boshqa']]], 'variant_options'],
            [['material' => [['id' => 'cotton', 'label' => 'Paxta', 'translations' => ['fr' => 'Coton']]]], 'variant_options.material.0.translations'],
        ];
        foreach ($invalid as [$variants, $errorKey]) {
            $this->put('/admin/products/'.$product->id, $this->payload() + ['variant_options' => $variants])->assertSessionHasErrors($errorKey);
            $this->assertSame($this->choices(), $product->fresh()->variant_options);
        }
    }

    public function test_validation_keeps_draft_values_and_expands_the_group_that_needs_correction(): void
    {
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['variant_options.color.0.translations.en' => ['English nomi 80 belgidan oshmasin.']]));
        $response = $this->withSession([
            'errors' => $errors,
            '_old_input' => ['variant_options' => ['color' => [['id' => 'red', 'label' => 'Yangi qizil', 'translations' => ['en' => 'Draft English'], 'swatch' => '#800827']]]],
        ])->get('/admin/products/create')->assertOk();
        $response->assertSee('Yangi qizil')->assertSee('Draft English')->assertSee('English nomi 80 belgidan oshmasin.');
        $this->assertMatchesRegularExpression('/<details[^>]*data-variant-group="color"[^>]*\bopen\b/', $response->getContent());
        $response->assertSee('href="#field-variant_options" data-admin-error-link', false);
        $response->assertSee('rowHasTranslationError(', false);
    }

    public function test_validation_points_to_the_original_row_after_an_earlier_choice_was_removed(): void
    {
        $product = $this->product();
        $this->put('/admin/products/'.$product->id, $this->payload() + [
            'variant_options' => ['material' => [
                ['id' => 'old', 'label' => 'Olib tashlangan mato', '_remove' => 1],
                ['id' => 'cotton', 'label' => ''],
            ]],
        ])->assertSessionHasErrors('variant_options.material.1.label');
        $this->assertSame($this->choices(), $product->fresh()->variant_options);
    }

    public function test_order_summary_uses_purchased_choice_labels_after_catalogue_options_change(): void
    {
        $product = $this->product();
        $order = Order::query()->create([
            'order_number' => 'GZ-VARIANT-ADMIN', 'customer_name' => 'Sinov mijoz', 'phone' => '+998901234567',
            'status' => 'new', 'total_items' => 1, 'total_amount' => 320000,
        ]);
        $order->items()->create([
            'product_id' => (string) $product->id, 'product_title' => $product->name, 'category_label' => 'Sumkalar',
            'unit_price' => 320000, 'quantity' => 1, 'total_price' => 320000,
            'selected_options' => ['material' => ['id' => 'cotton', 'label' => 'Buyurtmadagi paxta'], 'size' => ['id' => 'medium', 'label' => 'M — buyurtmadagi o‘lcham']],
        ]);
        $product->update(['variant_options' => ['material' => [['id' => 'cotton', 'label' => 'Keyin almashtirilgan katalog nomi']]]]);

        $this->get('/admin/orders/'.$order->id.'/edit')->assertOk()
            ->assertSee('aria-label="Xaridor tanlagan variantlar"', false)
            ->assertSee('Buyurtmadagi paxta')->assertSee('M — buyurtmadagi o‘lcham')
            ->assertDontSee('Keyin almashtirilgan katalog nomi')->assertSee('320 000');
    }

    private function choices(): array
    {
        return ['material' => [['id' => 'cotton', 'label' => 'Paxta', 'translations' => ['ru' => 'Хлопок', 'en' => 'Cotton']]]];
    }

    private function payload(): array
    {
        return [
            'category_id' => $this->category->id, 'name' => 'Variantli sumka', 'slug' => 'variantli-sumka',
            'price' => 320000, 'stock_quantity' => 0, 'stock_status' => Product::STOCK_OUT,
            'availability_mode' => Product::AVAILABILITY_MADE_TO_ORDER, 'is_made_to_order' => 1, 'is_active' => 1,
        ];
    }

    private function product(): Product
    {
        return Product::query()->create($this->payload() + ['variant_options' => $this->choices()]);
    }
}
