<?php

namespace Tests\Feature;

use App\Models\CustomOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomInquirySubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_inquiry_persists_details_customer_and_private_sample_image(): void
    {
        Storage::fake('local');

        $response = $this->post('/custom-orders', $this->payload() + [
            'sample_image' => UploadedFile::fake()->image('sample.png', 300, 200),
            'size' => '40 x 40 sm',
            'color' => 'Bordo',
            'material' => 'Paxta',
            'budget' => '500000 so‘mgacha',
            'status' => 'completed',
        ], ['Accept' => 'application/json']);

        $response->assertCreated()->assertJsonPath('status', 'new')->assertJsonPath('type', 'custom');
        $this->assertStringStartsWith('GZ-K-', $response->json('order_number'));
        $order = CustomOrder::firstOrFail();
        $this->assertSame('yostiqlar', $order->category_slug);
        $this->assertSame('Bordo', $order->color);
        $this->assertSame('40 x 40 sm', $order->size);
        $this->assertSame('Kashtali yostiq tikish kerak.', $order->description);
        $this->assertSame('+998 90 123 45 67', $order->phone);
        $this->assertNotNull($order->customer_id);
        Storage::disk('local')->assertExists($order->sample_image);
        $this->assertDatabaseHas('customers', ['id' => $order->customer_id, 'phone' => '+998 90 123 45 67']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_consultation_can_be_saved_without_cart_notes_or_sample(): void
    {
        $response = $this->postJson('/custom-orders', [
            'customer_name' => 'Malika',
            'phone' => '90 123 45 67',
            'type' => 'consultation',
        ]);

        $response->assertCreated()->assertJsonPath('type', 'consultation');
        $this->assertDatabaseHas('custom_orders', ['inquiry_type' => 'consultation', 'status' => 'new', 'sample_image' => null]);
    }

    public function test_retries_do_not_create_duplicate_custom_inquiries_or_uploaded_files(): void
    {
        Storage::fake('local');
        $payload = $this->payload() + ['client_request_id' => (string) Str::uuid(), 'sample_image' => UploadedFile::fake()->image('sample.png', 100, 100)];

        $first = $this->post('/custom-orders', $payload, ['Accept' => 'application/json'])->assertCreated();
        $this->post('/custom-orders', $payload, ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('order_number', $first->json('order_number'));
        $this->post('/custom-orders', array_replace($payload, ['notes' => 'Boshqa kashta kerak.']), ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('client_request_id');

        $this->assertDatabaseCount('custom_orders', 1);
        $this->assertCount(1, Storage::disk('local')->allFiles('custom-order-samples'));
    }

    public function test_invalid_category_or_executable_sample_cannot_be_saved(): void
    {
        Storage::fake('local');

        $this->postJson('/custom-orders', array_replace($this->payload(), ['category' => 'other-seller']))
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->post('/custom-orders', $this->payload() + ['sample_image' => UploadedFile::fake()->create('payload.svg', 5, 'image/svg+xml')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('sample_image');
        $this->post('/custom-orders', $this->payload() + ['sample_image' => UploadedFile::fake()->createWithContent('fake.jpg', '<?php echo "not an image";')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('sample_image');
        $this->postJson('/custom-orders', array_replace($this->payload(), ['notes' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('notes');

        $this->assertDatabaseCount('custom_orders', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_oversized_sample_image_is_rejected(): void
    {
        Storage::fake('local');

        $this->post('/custom-orders', $this->payload() + ['sample_image' => UploadedFile::fake()->image('large.jpg')->size(5121)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('sample_image');

        $this->assertDatabaseCount('custom_orders', 0);
    }

    public function test_sample_image_requires_admin_access_and_is_served_as_an_attachment(): void
    {
        Storage::fake('local');
        $imagePath = UploadedFile::fake()->image('sample.png')->store('custom-order-samples', 'local');
        $order = CustomOrder::create([
            'order_number' => 'GZ-K-TEST-001',
            'customer_name' => 'Malika',
            'phone' => '+998 90 123 45 67',
            'product_name' => 'Kashtali yostiq',
            'sample_image' => $imagePath,
        ]);
        $url = '/admin/custom-orders/'.$order->id.'/sample-image';

        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin)->get($url)->assertOk()->assertDownload('GZ-K-TEST-001.png');
    }

    private function payload(): array
    {
        return ['customer_name' => 'Malika', 'phone' => '(90) 123-45-67', 'type' => 'custom', 'category' => 'yostiqlar', 'notes' => 'Kashtali yostiq tikish kerak.'];
    }
}
