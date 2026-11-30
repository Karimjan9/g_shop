<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Support\CustomerContact;
use App\Support\GulzodaStorefront;
use App\Support\SubmissionKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductOptionSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_distinct_option_lines_save_canonical_snapshots_and_ignore_client_labels_or_prices(): void
    {
        $product = $this->product();
        $response = $this->postJson('/orders', $this->payload([
            ['id' => $product->id, 'quantity' => 1, 'options' => $this->choices(), 'price' => 1, 'material' => 'Fake', 'selected_options' => ['color' => ['id' => 'burgundy', 'label' => 'Injected']]],
            ['id' => (string) $product->id, 'quantity' => 2, 'options' => $this->choices(['size' => 'l', 'color' => 'cream'])],
        ]));

        $response->assertCreated()->assertJsonPath('total_amount', 750000)->assertJsonPath('total_items', 3)
            ->assertJsonPath('items.0.price', 250000)->assertJsonPath('items.0.selected_options.color', ['id' => 'burgundy', 'label' => 'Bordo'])
            ->assertJsonPath('items.1.selected_options.size', ['id' => 'l', 'label' => 'L']);
        $items = Order::firstOrFail()->items;
        $this->assertCount(2, $items);
        $this->assertSame('Paxta', $items[0]->material);
        $this->assertSame('M', $items[0]->size);
        $this->assertSame('Bordo', $items[0]->color);
        $this->assertSame('Qo‘l kashtasi', $items[0]->selected_options['method']['label']);
        $this->assertSame('Krem', $items[1]->color);
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_all_configured_groups_are_required_and_unknown_choices_are_rejected_atomically(): void
    {
        $product = $this->product();
        $missing = $this->choices();
        unset($missing['color']);

        foreach ([$missing, $this->choices(['color' => 'purple'])] as $options) {
            $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1, 'options' => $options]]))
                ->assertUnprocessable()->assertJsonValidationErrors('items.0.options.color');
        }
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1, 'options' => $this->choices() + ['price' => 'free']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.options');
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1, 'options' => $this->choices(['color' => ['id' => 'burgundy', 'label' => 'Injected']])]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.options.color');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_quantities_are_aggregated_across_options_for_available_stock_and_the_product_limit(): void
    {
        $product = $this->product(['stock_quantity' => 3]);
        $this->postJson('/orders', $this->payload([
            ['id' => $product->id, 'quantity' => 2, 'options' => $this->choices()],
            ['id' => $product->id, 'quantity' => 2, 'options' => $this->choices(['color' => 'cream'])],
        ]))->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $product->update(['stock_quantity' => 0, 'is_made_to_order' => true]);
        $this->postJson('/orders', $this->payload([
            ['id' => $product->id, 'quantity' => 50, 'options' => $this->choices()],
            ['id' => $product->id, 'quantity' => 50, 'options' => $this->choices(['color' => 'cream'])],
        ]))->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_identical_option_lines_cannot_bypass_duplicate_detection_by_reordering_groups(): void
    {
        $product = $this->product();
        $this->postJson('/orders', $this->payload([
            ['id' => $product->id, 'quantity' => 1, 'options' => $this->choices()],
            ['id' => (string) $product->id, 'quantity' => 1, 'options' => array_reverse($this->choices(), true)],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['items.0.id', 'items.1.id']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_retries_are_stable_across_cart_permutations_and_later_product_option_changes(): void
    {
        $product = $this->product();
        $payload = $this->payload([
            ['id' => $product->id, 'quantity' => 1, 'options' => $this->choices()],
            ['id' => (string) $product->id, 'quantity' => 2, 'options' => $this->choices(['color' => 'cream'])],
        ]) + ['client_request_id' => (string) Str::uuid()];
        $first = $this->postJson('/orders', $payload)->assertCreated();
        $product->update(['variant_options' => null, 'is_active' => false, 'price' => 900000]);
        $retry = $payload;
        $retry['items'] = array_reverse(array_map(function (array $item): array {
            $item['options'] = array_reverse($item['options'], true);

            return $item;
        }, $retry['items']));

        $this->postJson('/orders', $retry)->assertOk()->assertJsonPath('order_number', $first->json('order_number'))
            ->assertJsonPath('items', $first->json('items'))->assertJsonPath('total_amount', 750000);
        $changed = $payload;
        $changed['items'][0]['options']['size'] = 'l';
        $this->postJson('/orders', $changed)->assertUnprocessable()->assertJsonValidationErrors('client_request_id');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
    }

    public function test_legacy_no_option_fingerprints_and_existing_receipts_remain_compatible(): void
    {
        $product = $this->product(['variant_options' => null]);
        $payload = $this->payload([['id' => $product->id, 'quantity' => 1]]) + ['client_request_id' => (string) Str::uuid()];
        $first = $this->postJson('/orders', $payload)->assertCreated()->assertJsonPath('items.0.selected_options', []);
        $canonical = $payload;
        $canonical['phone'] = CustomerContact::normalizePhone($canonical['phone']);
        $this->assertSame(SubmissionKey::fingerprint($canonical), Order::firstOrFail()->request_hash);
        $product->update(['variant_options' => $this->configuration()]);
        $payload['items'][0]['options'] = [];
        $this->postJson('/orders', $payload)->assertOk()->assertJsonPath('order_number', $first->json('order_number'));

        unset($payload['client_request_id']);
        $this->postJson('/orders', $payload)->assertUnprocessable()->assertJsonValidationErrors('items.0.options.material');
    }

    public function test_storefront_publishes_translated_options_and_hides_malformed_configuration(): void
    {
        $product = $this->product();
        $data = app(GulzodaStorefront::class)->data('ru');
        $this->assertSame(['id' => 'cotton', 'label' => 'Хлопок'], $data['products'][0]['variant_options']['material'][0]);
        $this->assertSame('#800027', $data['products'][0]['variant_options']['color'][0]['swatch']);
        $this->assertSame('M', app(GulzodaStorefront::class)->data('en')['products'][0]['variant_options']['size'][0]['label']);
        $product->update(['variant_options' => ['price' => []]]);

        $this->assertSame([], app(GulzodaStorefront::class)->data()['products']);
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.options');
    }

    public function test_products_without_choices_reject_invented_options(): void
    {
        $product = $this->product(['variant_options' => null]);
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1, 'options' => ['material' => 'cotton']]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.options');

        $this->assertDatabaseCount('orders', 0);
    }

    private function choices(array $overrides = []): array
    {
        return array_replace(['material' => 'cotton', 'size' => 'm', 'color' => 'burgundy', 'method' => 'hand'], $overrides);
    }

    private function configuration(): array
    {
        return [
            'material' => [['id' => 'cotton', 'label' => 'Paxta', 'translations' => ['ru' => 'Хлопок', 'en' => 'Cotton']]],
            'size' => [['id' => 'm', 'label' => 'M'], ['id' => 'l', 'label' => 'L']],
            'color' => [['id' => 'burgundy', 'label' => 'Bordo', 'swatch' => '#800027'], ['id' => 'cream', 'label' => 'Krem', 'swatch' => '#fff7ef']],
            'method' => [['id' => 'hand', 'label' => 'Qo‘l kashtasi'], ['id' => 'machine', 'label' => 'Mashina kashtasi']],
        ];
    }

    private function payload(array $items): array
    {
        return ['customer_name' => 'Ali Valiyev', 'phone' => '+998901112233', 'items' => $items];
    }

    private function product(array $values = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'suzanalar'], ['name' => 'Suzanalar', 'is_active' => true]);

        return Product::create(array_replace([
            'category_id' => $category->id, 'name' => 'Kashtali suzana', 'slug' => 'suzana-'.Str::random(8),
            'price' => 250000, 'stock_quantity' => 10, 'stock_status' => Product::STOCK_IN,
            'is_active' => true, 'variant_options' => $this->configuration(),
            'main_image' => '/design/gulzoda/assets/suzana-och-rang-anor-va-gul-naqshli.jpg',
        ], $values));
    }
}
