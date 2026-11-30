<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_submit_multiple_products_using_server_prices_and_snapshots(): void
    {
        $suzana = $this->product(['name' => 'Anor suzana', 'price' => 1250000, 'material' => 'Paxta', 'main_image' => 'design/gulzoda/assets/suzana.jpg']);
        $pillow = $this->product(['name' => 'Kashtali yostiq', 'price' => 320000]);

        $response = $this->postJson('/orders', $this->payload([
            ['id' => (string) $suzana->id, 'quantity' => 1, 'title' => 'Soxta nom', 'price' => 1, 'material' => 'Soxta material', 'images' => ['https://attacker.test/image.svg']],
            ['id' => (string) $pillow->id, 'quantity' => 2, 'price' => 0],
        ]));

        $response->assertCreated()->assertJsonPath('total_amount', 1890000)->assertJsonPath('total_items', 3)->assertJsonPath('status', 'new')
            ->assertJsonPath('items.0.name', 'Anor suzana')->assertJsonPath('items.0.price', 1250000)->assertJsonPath('items.0.quantity', 1)->assertJsonPath('items.1.total', 640000);
        $this->assertStringStartsWith('GZ-', $response->json('order_number'));
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);
        $this->assertDatabaseHas('customers', ['name' => 'Ali Valiyev', 'phone' => '+998 90 111 22 33']);

        $order = Order::with('items')->firstOrFail();
        $item = $order->items->firstWhere('product_id', (string) $suzana->id);
        $this->assertSame('Anor suzana', $item->product_title);
        $this->assertSame('Paxta', $item->material);
        $this->assertSame(1250000, (int) $item->unit_price);
        $this->assertSame(['design/gulzoda/assets/suzana.jpg'], $item->images);
        $this->assertSame(Order::SHIPPING_PENDING, $order->shipping_status);
        $this->assertNotNull($order->customer_id);
    }

    public function test_missing_product_rolls_back_the_entire_request(): void
    {
        $product = $this->product();

        $this->postJson('/orders', $this->payload([
            ['id' => $product->id, 'quantity' => 1],
            ['id' => 999999, 'quantity' => 1],
        ]))->assertUnprocessable()->assertJsonValidationErrors('items.1.id');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_inactive_product_and_inactive_category_cannot_be_ordered(): void
    {
        $inactive = $this->product(['is_active' => false]);
        $this->postJson('/orders', $this->payload([['id' => $inactive->id, 'quantity' => 1]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.id');

        $active = $this->product();
        $active->category->update(['is_active' => false]);
        $this->postJson('/orders', $this->payload([['id' => $active->id, 'quantity' => 1]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_out_of_stock_and_excessive_quantity_are_rejected(): void
    {
        $product = $this->product(['stock_quantity' => 2]);
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 3]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $product->update(['stock_status' => Product::STOCK_OUT]);
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.quantity');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_made_to_order_product_can_be_requested_without_ready_stock(): void
    {
        $product = $this->product(['stock_quantity' => 0, 'is_made_to_order' => true, 'availability_mode' => Product::AVAILABILITY_MADE_TO_ORDER]);

        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 2]]))->assertCreated();

        $this->assertDatabaseHas('order_items', ['product_id' => (string) $product->id, 'availability' => 'Buyurtma asosida']);
    }

    public function test_repeated_request_id_returns_the_same_order_and_rejects_changed_payload(): void
    {
        $product = $this->product();
        $payload = $this->payload([['id' => (string) $product->id, 'quantity' => 1]]) + ['client_request_id' => (string) Str::uuid()];

        $first = $this->postJson('/orders', $payload)->assertCreated();
        $product->update(['name' => 'Keyin o‘zgargan nom', 'price' => 950000]);
        $this->postJson('/orders', $payload)->assertOk()->assertJsonPath('order_number', $first->json('order_number'))
            ->assertJsonPath('items.0.name', 'Kashtali suzana')->assertJsonPath('items.0.price', 250000)->assertJsonPath('total_amount', 250000);
        $this->postJson('/orders', array_replace($payload, ['phone' => '901234567']))
            ->assertUnprocessable()->assertJsonValidationErrors('client_request_id');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_empty_cart_duplicate_products_and_bad_phone_are_rejected(): void
    {
        $product = $this->product();
        $this->postJson('/orders', $this->payload([]))->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->postJson('/orders', $this->payload([['id' => $product->id, 'quantity' => 1], ['id' => (string) $product->id, 'quantity' => 1]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items.0.id');
        $this->postJson('/orders', array_replace($this->payload([['id' => $product->id, 'quantity' => 1]]), ['phone' => '+1 234 567 8901']))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->assertDatabaseCount('orders', 0);
    }

    private function payload(array $items): array
    {
        return ['customer_name' => 'Ali Valiyev', 'phone' => '+998901112233', 'telegram' => '@ali', 'address' => 'Toshkent', 'items' => $items];
    }

    private function product(array $values = []): Product
    {
        $category = Category::firstOrCreate(['slug' => 'suzanalar'], ['name' => 'Suzanalar', 'is_active' => true]);

        return Product::create(array_replace([
            'category_id' => $category->id,
            'name' => 'Kashtali suzana',
            'slug' => 'suzana-'.Str::random(8),
            'price' => 250000,
            'stock_quantity' => 10,
            'stock_status' => Product::STOCK_IN,
            'is_active' => true,
        ], $values));
    }
}
