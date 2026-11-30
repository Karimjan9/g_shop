<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\CustomOrder;
use App\Models\Product;
use App\Models\User;
use App\Support\UploadedMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UploadSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::set('public', Storage::fake('security-public-'.getmypid()));
        Storage::set('local', Storage::fake('security-private-'.getmypid()));
    }

    public function test_admin_rejects_active_disguised_and_unsupported_image_uploads_before_writing_files(): void
    {
        $this->actingAs($this->administrator());
        $payload = $this->productPayload();
        $files = [
            UploadedFile::fake()->createWithContent('script.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            UploadedFile::fake()->createWithContent('photo.jpg', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->createWithContent('photo.png', '<?php echo "not a photo";'),
            UploadedFile::fake()->image('animated.gif'),
            UploadedFile::fake()->image('image.bmp'),
            UploadedFile::fake()->image('oversized.jpg', 10001, 1),
        ];

        foreach ($files as $file) {
            $this->post('/admin/products', $payload + ['main_image' => $file])->assertSessionHasErrors('main_image');
        }

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_gallery_uploads_have_a_count_limit_and_each_file_is_checked(): void
    {
        $this->actingAs($this->administrator());
        $payload = $this->productPayload();
        $this->post('/admin/products', $payload + ['gallery' => array_map(
            fn (int $index) => UploadedFile::fake()->image('detail-'.$index.'.jpg'), range(1, 21),
        )])->assertSessionHasErrors('gallery');

        $this->post('/admin/products', $payload + ['gallery' => [
            UploadedFile::fake()->image('real.jpg'),
            UploadedFile::fake()->createWithContent('detail.jpg', '<svg onload="alert(1)"/>'),
        ]])->assertSessionHasErrors('gallery.1');

        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_nested_page_images_receive_the_same_restrictions(): void
    {
        $this->actingAs($this->administrator());
        $this->post('/admin/craft-gallery', [
            'title' => 'Kashta jarayoni', 'is_active' => 1,
            'items' => [['title' => 'Jarayon', 'image' => UploadedFile::fake()->image('detail.gif')]],
        ])->assertSessionHasErrors('items.0.image');

        $this->assertDatabaseCount('content_blocks', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_invalid_public_samples_do_not_create_requests_or_store_files(): void
    {
        foreach ([
            UploadedFile::fake()->createWithContent('reference.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'),
            UploadedFile::fake()->createWithContent('reference.jpg', '<?php echo "disguised";'),
            UploadedFile::fake()->image('reference.gif'),
            UploadedFile::fake()->image('reference.jpg', 10001, 1),
        ] as $file) {
            $this->postJson('/custom-orders', $this->customPayload() + ['sample_image' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('sample_image');
        }

        $this->assertDatabaseCount('custom_orders', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_valid_sample_stays_private_and_download_requires_an_admin(): void
    {
        $this->postJson('/custom-orders', $this->customPayload() + [
            'sample_image' => UploadedFile::fake()->image('kashta-reference.PNG', 100, 100),
            'status' => 'completed', 'admin_notes' => 'forged admin field',
        ])->assertCreated();

        $order = CustomOrder::query()->sole();
        Storage::disk('local')->assertExists($order->sample_image);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertMatchesRegularExpression('~\Acustom-order-samples/[a-zA-Z0-9]+\.png\z~', $order->sample_image);
        $this->assertSame('new', $order->status);
        $this->assertNull($order->admin_notes);
        $url = '/admin/custom-orders/'.$order->id.'/sample-image';
        $this->get($url)->assertRedirect('/login');
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->administrator())->get($url)->assertOk()
            ->assertHeader('content-type', 'application/octet-stream')
            ->assertHeader('x-content-type-options', 'nosniff')
            ->assertHeader('content-disposition', 'attachment; filename='.$order->order_number.'.png');
        $response = $this->get($url);
        $this->assertStringContainsString('no-store', $response->headers->get('cache-control'));
    }

    public function test_download_rejects_traversal_and_foreign_paths_even_when_the_file_exists(): void
    {
        $this->actingAs($this->administrator());
        Storage::disk('local')->put('keep.png', 'private document');
        foreach (['custom-order-samples/../keep.png', 'custom-order-samples\\..\\keep.png', 'keep.png', '/keep.png', 'custom-order-samples/keep.svg'] as $path) {
            $order = CustomOrder::create([
                'order_number' => 'GZ-K-'.Str::random(8), 'customer_name' => 'Mijoz',
                'phone' => '+998901234567', 'product_name' => 'Kashta', 'sample_image' => $path,
            ]);
            $this->get('/admin/custom-orders/'.$order->id.'/sample-image')->assertNotFound();
        }
        Storage::disk('local')->assertExists('keep.png');
    }

    public function test_singleton_edit_cannot_target_a_different_section_id(): void
    {
        $this->actingAs($this->administrator());
        $about = ContentBlock::create(['type' => ContentBlock::TYPE_ABOUT, 'key' => 'gulzoda-about', 'title' => 'Preserved title']);
        $this->get('/admin/banners/'.$about->id.'/edit')->assertNotFound();
        $this->put('/admin/banners/'.$about->id, ['title' => 'Injected title', 'is_active' => 1])->assertNotFound();
        $this->assertSame('Preserved title', $about->fresh()->title);
    }

    public function test_media_previews_never_emit_active_remote_or_traversing_urls(): void
    {
        foreach ([
            'data:image/svg+xml,<svg onload="alert(1)"/>', 'javascript:alert(1)',
            'https://example.com/photo.jpg', '//example.com/photo.jpg',
            '/%2fexample.com/photo.jpg', '/storage/%2e%2e/private.png',
            '/storage/%252e%252e/private.png', 'admin-uploads/../keep.png',
            'admin-uploads\\..\\keep.png', "admin-uploads/image\0.png", '/image.png?source=private',
        ] as $path) {
            $this->assertNull(UploadedMedia::url($path), $path);
            $this->assertFalse(UploadedMedia::isManaged($path), $path);
        }
        $this->assertSame('/storage/admin-uploads/main_image/photo.jpg', UploadedMedia::url('admin-uploads/main_image/photo.jpg'));
        $this->assertSame('/design/gulzoda/assets/photo.jpg', UploadedMedia::url('/design/gulzoda/assets/photo.jpg'));
        $this->assertTrue(UploadedMedia::isManaged('admin-uploads/main_image/photo.jpg'));
    }

    public function test_user_editor_rejects_an_unbounded_password_before_hashing(): void
    {
        $this->actingAs($this->administrator());
        $this->post('/admin/users', [
            'name' => 'New administrator', 'login' => 'new-administrator', 'email' => 'new-admin@example.test',
            'role' => 'admin', 'password' => str_repeat('a', 1025),
        ])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_delete_controls_use_the_csp_compatible_confirmation_listener(): void
    {
        $this->actingAs($this->administrator());
        Product::create($this->productPayload());
        $this->get('/admin/products')->assertOk()
            ->assertSee('data-confirm-message=', false)
            ->assertDontSee('onsubmit=', false);
    }

    public function test_database_failure_cleans_new_public_and_private_uploads(): void
    {
        $this->withoutExceptionHandling();
        $this->actingAs($this->administrator());
        Product::creating(static function (): void {
            throw new RuntimeException('Simulated product storage failure');
        });

        try {
            $this->post('/admin/products', $this->productPayload() + ['main_image' => UploadedFile::fake()->image('sample.jpg')]);
            $this->fail('The simulated database failure did not occur.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated product storage failure', $exception->getMessage());
        }

        CustomOrder::creating(static function (): void {
            throw new RuntimeException('Simulated custom request storage failure');
        });
        try {
            $this->postJson('/custom-orders', $this->customPayload() + ['sample_image' => UploadedFile::fake()->image('sample.png')]);
            $this->fail('The simulated database failure did not occur.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated custom request storage failure', $exception->getMessage());
        }

        $this->assertDatabaseCount('products', 0);
        $this->assertDatabaseCount('custom_orders', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function administrator(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function productPayload(): array
    {
        $category = Category::create(['name' => 'Sumkalar', 'slug' => 'sumkalar', 'is_active' => true]);

        return [
            'category_id' => $category->id, 'name' => 'Kashtali sumka', 'slug' => 'kashtali-sumka', 'price' => 320000,
            'stock_status' => Product::STOCK_IN, 'availability_mode' => Product::AVAILABILITY_AVAILABLE,
            'stock_quantity' => 3, 'is_active' => 1,
        ];
    }

    private function customPayload(): array
    {
        return ['customer_name' => 'Mijoz', 'phone' => '+998901234567', 'type' => 'custom', 'notes' => 'Kashta namunasi bo‘yicha buyurtma'];
    }
}
