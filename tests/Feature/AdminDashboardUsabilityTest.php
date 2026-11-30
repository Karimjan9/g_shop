<?php

namespace Tests\Feature;

use App\Livewire\Admin\DashboardOverview;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\Feedback;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardUsabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $admin = User::factory()->create(['login' => 'dashboard-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));
        $this->actingAs($admin);
    }

    public function test_attention_counts_and_links_open_the_matching_work_queues(): void
    {
        $newOrder = $this->order('GZ-DASH-NEW', Order::STATUS_NEW);
        $this->order('GZ-DASH-DONE', Order::STATUS_DELIVERED);
        $newRequest = $this->customOrder('GZ-DASH-CUSTOM-NEW', CustomOrder::STATUS_NEW);
        $reviewing = $this->customOrder('GZ-DASH-CUSTOM-REVIEW', CustomOrder::STATUS_REVIEWING);
        $this->customOrder('GZ-DASH-CUSTOM-DONE', CustomOrder::STATUS_COMPLETED);
        $pending = Feedback::query()->create(['customer_name' => 'Kutilayotgan mijoz', 'content' => 'Ko‘rib chiqish uchun.', 'rating' => 5, 'is_approved' => false]);
        Feedback::query()->create(['customer_name' => 'Tasdiqlangan mijoz', 'content' => 'Tasdiqlangan fikr.', 'rating' => 5, 'is_approved' => true]);

        Livewire::test(DashboardOverview::class)
            ->assertViewHas('newOrdersCount', 1)
            ->assertViewHas('newCustomOrdersCount', 1)
            ->assertViewHas('reviewingCustomOrdersCount', 1)
            ->assertViewHas('pendingFeedbackCount', 1);
        $this->get('/admin')->assertOk()
            ->assertSee('href="/admin/orders?status=new"', false)
            ->assertSee('href="/admin/custom-orders?status=new"', false)
            ->assertSee('href="/admin/custom-orders?status=reviewing"', false)
            ->assertSee('href="/admin/feedback?is_approved=0"', false);
        $this->get('/admin/orders?status=new')->assertOk()->assertSee($newOrder->order_number)->assertDontSee('GZ-DASH-DONE');
        $this->get('/admin/custom-orders?status=new')->assertOk()->assertSee($newRequest->order_number)->assertDontSee($reviewing->order_number);
        $this->get('/admin/custom-orders?status=reviewing')->assertOk()->assertSee($reviewing->order_number)->assertDontSee($newRequest->order_number);
        $this->get('/admin/feedback?is_approved=0')->assertOk()->assertSee($pending->customer_name)->assertDontSee('Tasdiqlangan mijoz');
    }

    public function test_statistics_use_real_dates_and_exclude_cancelled_orders_from_value(): void
    {
        $this->travelTo(Carbon::parse('2026-11-29 10:00:00'));
        $this->order('GZ-DASH-TODAY', Order::STATUS_NEW, 320000);
        $this->order('GZ-DASH-CONFIRMED', Order::STATUS_CONFIRMED, 180000);
        $this->order('GZ-DASH-CANCELLED', Order::STATUS_CANCELLED, 999000);
        $old = $this->order('GZ-DASH-LAST-MONTH', Order::STATUS_NEW, 90000);
        $old->forceFill(['created_at' => now()->subMonth()])->save();
        Customer::query()->create(['name' => 'Mijoz', 'phone' => '+998901111111']);
        Product::query()->create(['name' => 'Faol sumka', 'slug' => 'faol-sumka', 'is_active' => true]);
        Product::query()->create(['name' => 'Yashirilgan sumka', 'slug' => 'yashirilgan-sumka', 'is_active' => false]);

        Livewire::test(DashboardOverview::class)->assertViewHas('statCards', function (array $cards): bool {
            $values = collect($cards)->pluck('value', 'label');

            return $values->get('Oylik buyurtmalar qiymati') === '500 000 so‘m'
                && $values->get('Bugungi buyurtmalar') === '3 ta'
                && $values->get('Mijozlar bazasi') === '1 ta'
                && $values->get('Faol katalog') === '1 ta';
        });
        $this->get('/admin')->assertOk()->assertSee('bu to‘langan tushum emas.')->assertSee('500 000 so‘m')->assertDontSee('1 499 000 so‘m');
    }

    public function test_overview_links_to_real_records_and_uses_featured_photos_without_invented_view_counts(): void
    {
        $order = $this->order('GZ-DASH-LINK', Order::STATUS_NEW);
        $product = Product::query()->create([
            'name' => 'Saralangan kashtali sumka', 'slug' => 'saralangan-sumka', 'price' => 320000,
            'is_active' => true, 'is_featured' => true, 'main_image' => 'admin-uploads/products/sumka.jpg', 'view_count' => 123456,
        ]);
        Product::query()->create(['name' => 'Faol bo‘lmagan saralangan buyum', 'slug' => 'inactive-featured', 'is_active' => false, 'is_featured' => true]);
        $done = $this->customOrder('GZ-DASH-ONLY-COMPLETED', CustomOrder::STATUS_COMPLETED);

        $this->get('/admin')->assertOk()
            ->assertSee('href="/admin/products/create"', false)
            ->assertSee('href="/admin/orders/'.$order->id.'/edit"', false)
            ->assertSee('href="/admin/products/'.$product->id.'/edit"', false)
            ->assertSee('src="/storage/admin-uploads/products/sumka.jpg"', false)
            ->assertSee($product->name)->assertDontSee('Faol bo‘lmagan saralangan buyum')
            ->assertDontSee($done->order_number)->assertDontSee('Ko‘p ko‘rilgan mahsulotlar')
            ->assertDontSee('123456 ko‘rish')->assertDontSee('data-admin-swiper', false);
    }

    public function test_empty_workspace_keeps_navigation_and_clear_next_actions(): void
    {
        $this->get('/admin')->assertOk()->assertSee('Hali buyurtma kelmagan.')
            ->assertSee('Saralangan mahsulot hali yo‘q.')
            ->assertSee('Hozircha ko‘rib chiqiladigan so‘rov yo‘q.')
            ->assertSee('href="/#katalog"', false)->assertSee('href="/#maxsus-kashta"', false)
            ->assertSee('width: 0%', false);
    }

    public function test_site_editor_provides_direct_plain_links_and_requires_admin_access(): void
    {
        $response = $this->get('/admin/site-pages')->assertOk()->assertSee('Qaysi qismni o‘zgartirmoqchisiz?');
        foreach (['banners', 'atelier-settings', 'gallery-settings', 'craft-process', 'craft-gallery', 'order-steps', 'custom-settings', 'faq-settings', 'footer-settings', 'contact-settings', 'delivery-settings'] as $resource) {
            $response->assertSee('href="/admin/'.$resource.'"', false);
        }
        $this->get('/admin')->assertOk()->assertSee('href="/admin/site-pages"', false)
            ->assertSee('Mahsulot qo‘shish')->assertSee('Buyurtmalarni ko‘rish')->assertSee('Saytni tahrirlash');
        $this->actingAs(User::factory()->create())->get('/admin/site-pages')->assertForbidden();
        auth()->logout();
        $this->get('/admin/site-pages')->assertRedirect('/login');
    }

    private function order(string $number, string $status, int $total = 320000): Order
    {
        return Order::query()->create(['order_number' => $number, 'customer_name' => 'Sinov mijoz', 'phone' => '+998901234567', 'status' => $status, 'total_amount' => $total]);
    }

    private function customOrder(string $number, string $status): CustomOrder
    {
        return CustomOrder::query()->create(['order_number' => $number, 'customer_name' => 'Kashta mijozi', 'phone' => '+998901234567', 'product_name' => 'Sumka', 'status' => $status]);
    }
}
