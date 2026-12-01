<?php

namespace Tests\Feature;

use App\Admin\Support\AdminResourceRegistry;
use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminResourceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_pages_and_mutations_require_an_admin_role(): void
    {
        $this->get('/admin/products')->assertRedirect('/login');
        $user = User::factory()->create(['login' => 'viewer-user']);
        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->post('/admin/products', [])->assertForbidden();

        $admin = $this->administrator();
        foreach (array_keys(AdminResourceRegistry::all()) as $key) {
            $this->actingAs($admin)->get('/admin/'.$key)->assertOk();
        }
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Gulzoda atelyesi')->assertDontSee('Suzani Shop');
    }

    public function test_product_editor_creates_updates_and_clears_managed_photos(): void
    {
        Storage::set('public', Storage::fake('admin-management-public-'.getmypid()));
        $admin = $this->administrator();
        $category = $this->category();
        $payload = $this->productPayload($category) + [
            'main_image' => UploadedFile::fake()->image('kashtali-sumka.jpg'),
            'gallery' => [UploadedFile::fake()->image('sumka-detali.jpg')],
            'is_featured' => '1',
        ];
        $this->actingAs($admin)->post('/admin/products', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::query()->sole();
        $originalImage = $product->main_image;
        $originalGallery = $product->gallery;
        Storage::disk('public')->assertExists($originalImage);
        Storage::disk('public')->assertExists($originalGallery);
        $this->assertTrue($product->is_featured);

        $updated = $this->productPayload($category);
        $updated['price'] = 375000;
        $updated['main_image'] = UploadedFile::fake()->image('yangi-sumka.jpg');
        $updated['clear_gallery'] = '1';
        $this->put('/admin/products/'.$product->id, $updated)->assertSessionHasNoErrors()->assertRedirect();
        $product->refresh();
        $this->assertEquals(375000, $product->price);
        $this->assertFalse($product->is_featured);
        $this->assertSame([], $product->gallery);
        Storage::disk('public')->assertMissing($originalImage);
        Storage::disk('public')->assertMissing($originalGallery);
        Storage::disk('public')->assertExists($product->main_image);
        $this->delete('/admin/products/'.$product->id)->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($product->main_image);
    }

    public function test_catalog_rejects_an_unapproved_category_and_preserves_the_five_category_structure(): void
    {
        $this->actingAs($this->administrator());
        $foreign = Category::query()->create(['name' => 'Boshqa sotuvchi', 'slug' => 'boshqa-sotuvchi']);
        $this->post('/admin/products', $this->productPayload($foreign))->assertSessionHasErrors('category_id');
        $this->post('/admin/categories', ['name' => 'Boshqa', 'slug' => 'boshqa', 'is_active' => 1])->assertSessionHasErrors('slug');
        $this->post('/admin/categories', ['name' => 'Noto‘g‘ri nom', 'slug' => 'kiyimlar', 'is_active' => 1])->assertSessionHasNoErrors()->assertRedirect();
        $category = Category::query()->where('slug', 'kiyimlar')->firstOrFail();
        $this->assertSame('Kiyimlar', $category->name);
        $this->delete('/admin/categories/'.$category->id)->assertNotFound();
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_order_detail_preserves_line_item_snapshot_when_admin_changes_status(): void
    {
        $this->actingAs($this->administrator());
        $order = Order::query()->create([
            'order_number' => 'GZ-ADMIN-101', 'customer_name' => 'Sinov mijoz', 'phone' => '+998901234567',
            'status' => 'new', 'shipping_status' => 'pending', 'total_items' => 2, 'total_amount' => 640000,
        ]);
        $order->items()->create([
            'product_id' => 'GZ401', 'product_title' => 'Buyurtmadagi asl sumka', 'category_label' => 'Sumkalar',
            'unit_price' => 320000, 'quantity' => 2, 'total_price' => 640000, 'material' => 'Paxta',
        ]);
        $this->get('/admin/orders/'.$order->id.'/edit')->assertOk()->assertSee('Buyurtmadagi asl sumka')->assertSee('640 000')->assertSee('Paxta');
        $this->put('/admin/orders/'.$order->id, [
            'customer_name' => $order->customer_name, 'phone' => $order->phone, 'status' => 'confirmed',
            'shipping_status' => 'packing', 'admin_notes' => 'Mijoz bilan kelishildi.',
            'total_amount' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $order->refresh();
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('packing', $order->shipping_status);
        $this->assertEquals(640000, $order->total_amount);
        $this->assertSame('Buyurtmadagi asl sumka', $order->items()->sole()->product_title);
    }

    public function test_feedback_can_be_approved_and_unpublished_without_changing_customer_content(): void
    {
        $this->actingAs($this->administrator());
        $feedback = Feedback::query()->create(['customer_name' => 'Sinov mijoz', 'content' => 'Kashta chiroyli.', 'rating' => 5]);
        $payload = ['customer_name' => $feedback->customer_name, 'content' => $feedback->content, 'rating' => 5, 'is_approved' => 1, 'is_featured' => 1];
        $this->put('/admin/feedback/'.$feedback->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertTrue($feedback->fresh()->is_approved);
        unset($payload['is_approved'], $payload['is_featured']);
        $this->put('/admin/feedback/'.$feedback->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($feedback->fresh()->is_approved);
        $this->assertSame('Kashta chiroyli.', $feedback->fresh()->content);
    }

    public function test_contact_editor_saves_real_contacts_and_validates_coordinates_and_urls(): void
    {
        $this->actingAs($this->administrator());
        $payload = [
            'title' => 'Gulzoda bilan bog‘laning', 'subtitle' => 'Aloqa', 'is_active' => 1,
            'phone_value' => '+998901234567', 'telegram_value' => '@gulzoda', 'telegram_url' => 'https://t.me/gulzoda',
            'map_latitude' => 41.31, 'map_longitude' => 69.24, 'map_zoom' => 13,
            'map_query' => 'Savrak MFY, Shofirkon, Buxoro, Uzbekistan',
        ];
        $this->post('/admin/contact-settings', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $contact = ContentBlock::query()->where('key', 'gulzoda-contact')->sole();
        $this->assertFalse($contact->meta['is_demo']);
        $this->assertTrue($contact->meta['gulzoda']);
        $this->assertSame('+998901234567', $contact->meta['phone_value']);
        $this->assertSame($payload['map_query'], $contact->meta['map_query']);
        $payload['telegram_url'] = '';
        $this->put('/admin/contact-settings/'.$contact->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($contact->fresh()->meta['telegram_url']);
        $payload['map_latitude'] = 100;
        $payload['telegram_url'] = 'javascript:alert(1)';
        $payload['map_query'] = str_repeat('x', 501);
        $this->put('/admin/contact-settings/'.$contact->id, $payload)->assertSessionHasErrors(['map_latitude', 'telegram_url', 'map_query']);
    }

    public function test_user_editor_validates_roles_and_prevents_self_lockout(): void
    {
        $admin = $this->administrator();
        Role::findOrCreate('viewer', 'web');
        $this->actingAs($admin)->delete('/admin/users/'.$admin->id)->assertSessionHasErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $payload = ['name' => $admin->name, 'login' => $admin->login, 'email' => $admin->email, 'role' => 'viewer'];
        $this->put('/admin/users/'.$admin->id, $payload)->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $payload['role'] = 'nonexistent-role';
        $this->put('/admin/users/'.$admin->id, $payload)->assertSessionHasErrors('role');
    }

    public function test_delivery_cards_are_managed_without_editing_json(): void
    {
        $this->actingAs($this->administrator());
        $payload = ['title' => 'Yetkazish va to‘lov', 'is_active' => 1];
        foreach (config('gulzoda.content.delivery') as $index => $item) {
            $payload['delivery_title_'.$index] = $item['title'];
            $payload['delivery_text_'.$index] = $item['text'];
        }
        $this->post('/admin/delivery-settings', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $delivery = ContentBlock::query()->where('key', 'gulzoda-delivery')->sole();
        $this->assertCount(3, $delivery->meta['items']);
        $this->assertTrue($delivery->meta['gulzoda']);
        $payload['delivery_text_1'] = 'Hudud va muddat mijoz bilan kelishiladi.';
        $this->put('/admin/delivery-settings/'.$delivery->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($payload['delivery_text_1'], $delivery->fresh()->meta['items'][1]['text']);
        $this->post('/admin/delivery-settings', $payload)->assertSessionHasErrors('title');
        $this->assertDatabaseCount('content_blocks', 1);
    }

    public function test_empty_dashboard_and_monthly_order_value_do_not_claim_paid_revenue(): void
    {
        $this->actingAs($this->administrator());
        $this->get('/admin')->assertOk()->assertSee('Oylik buyurtmalar qiymati')->assertSee('Hali buyurtma kelmagan.')->assertSee('width: 0%', false);
        Order::query()->create(['order_number' => 'GZ-SUM-1', 'customer_name' => 'Mijoz', 'phone' => '+998901234567', 'status' => 'new', 'total_amount' => 320000]);
        Order::query()->create(['order_number' => 'GZ-SUM-2', 'customer_name' => 'Mijoz', 'phone' => '+998901234567', 'status' => 'cancelled', 'total_amount' => 999000]);
        $this->get('/admin')->assertOk()->assertSee('320 000 so‘m')->assertSee('bu to‘langan tushum emas.')->assertDontSee('1 319 000 so‘m');
    }

    public function test_settings_editor_validates_json_and_unique_keys(): void
    {
        $this->actingAs($this->administrator());
        $payload = ['group' => 'gulzoda', 'key' => 'gulzoda_delivery', 'label' => 'Yetkazish', 'type' => 'json', 'value' => '{invalid'];
        $this->post('/admin/site-settings', $payload)->assertSessionHasErrors('value');
        $payload['value'] = '[{"title":"Atelyedan olish","text":"Kelishiladi."}]';
        $this->post('/admin/site-settings', $payload)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('site_settings', 1);
        $this->post('/admin/site-settings', $payload)->assertSessionHasErrors('key');
        $this->assertSame($payload['value'], SiteSetting::query()->sole()->value);
    }

    private function administrator(): User
    {
        $user = User::factory()->create(['login' => 'admin-'.fake()->unique()->numberBetween(1000, 999999)]);
        $user->assignRole(Role::findOrCreate('admin', 'web'));

        return $user;
    }

    private function category(): Category
    {
        return Category::query()->create(['name' => 'Sumkalar', 'slug' => 'sumkalar', 'is_active' => true]);
    }

    private function productPayload(Category $category): array
    {
        return [
            'category_id' => $category->id, 'name' => 'Kashtali sumka', 'slug' => 'kashtali-sumka', 'price' => 320000,
            'stock_status' => Product::STOCK_IN, 'availability_mode' => Product::AVAILABILITY_AVAILABLE,
            'stock_quantity' => 3, 'is_active' => 1,
        ];
    }
}
