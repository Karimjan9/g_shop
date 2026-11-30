<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Customer;
use App\Models\CustomOrder;
use App\Models\Feedback;
use App\Models\Product;
use App\Support\GulzodaStorefront;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicSubmissionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unverified_order_cannot_replace_an_existing_customers_contact_details(): void
    {
        $customer = $this->customer();
        $category = Category::create(['name' => 'Suzanalar', 'slug' => 'suzanalar', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id, 'name' => 'Suzana', 'slug' => 'security-suzana',
            'price' => 250000, 'is_active' => true, 'is_made_to_order' => true,
        ]);
        $payload = [
            'client_request_id' => (string) Str::uuid(),
            'customer_name' => 'Unverified name', 'phone' => '901234567',
            'telegram' => '@unverified', 'instagram' => '@unverified',
            'items' => [['id' => $product->id, 'quantity' => 1]],
        ];

        $response = $this->postJson('/orders', $payload)->assertCreated();
        $response->assertJsonMissingPath('customer_id')->assertJsonMissingPath('phone')
            ->assertJsonMissingPath('telegram')->assertJsonMissingPath('address');
        $this->assertCustomerUnchanged($customer);
        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id, 'customer_name' => 'Unverified name',
            'telegram' => '@unverified', 'instagram' => '@unverified',
        ]);

        $this->postJson('/orders', array_replace($payload, ['customer_name' => 'Another claim']))
            ->assertUnprocessable()->assertJsonValidationErrors('client_request_id')
            ->assertJsonMissingPath('order_number')->assertJsonMissingPath('items');
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_an_unverified_custom_request_cannot_replace_an_existing_customer_profile(): void
    {
        $customer = $this->customer();

        $this->postJson('/custom-orders', [
            'customer_name' => 'Unverified name', 'phone' => '+998901234567',
            'telegram' => '@unverified', 'type' => 'consultation',
        ])->assertCreated()->assertJsonMissingPath('customer_id')->assertJsonMissingPath('phone');

        $this->assertCustomerUnchanged($customer);
        $this->assertSame('Unverified name', CustomOrder::sole()->customer_name);
        $this->assertSame('@unverified', CustomOrder::sole()->telegram);
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_social_links_reject_browser_parser_escapes_credentials_and_unsafe_schemes(): void
    {
        config(['gulzoda.telegram_bot_username' => '']);
        $contact = ContentBlock::create([
            'key' => 'gulzoda-contact', 'type' => 'contact', 'title' => 'Gulzoda', 'is_active' => true,
            'meta' => ['is_demo' => false, 'telegram_value' => '@real_atelier', 'instagram_value' => '@real_atelier'],
        ]);
        $invalid = [
            'https://evil.test\\@t.me/channel',
            'https://evil.test\\@www.instagram.com/account',
            'https://someone:password@t.me/channel',
            'https://t.me:8443/channel',
            "https://t.me/\nchannel",
            'javascript:alert(1)',
            '//t.me/channel',
            'https://t.me.evil.test/channel',
        ];

        foreach ($invalid as $url) {
            $contact->update(['meta' => array_replace($contact->meta, ['telegram_url' => $url, 'instagram_url' => $url])]);
            $data = app(GulzodaStorefront::class)->data();
            $this->assertNull($data['contact']['telegram_url'], $url);
            $this->assertNull($data['contact']['instagram_url'], $url);
        }

        $contact->update(['meta' => array_replace($contact->meta, [
            'telegram_url' => 'https://t.me/real_atelier?start=shop',
            'instagram_url' => 'https://www.instagram.com/real_atelier/',
        ])]);
        $data = app(GulzodaStorefront::class)->data();
        $this->assertSame('https://t.me/real_atelier?start=shop', $data['contact']['telegram_url']);
        $this->assertSame('https://www.instagram.com/real_atelier/', $data['contact']['instagram_url']);
    }

    public function test_feedback_stays_private_and_bootstrap_json_cannot_break_out_of_its_script(): void
    {
        $html = '</script><img src=x onerror=alert(document.domain)>';
        $this->postJson('/feedback', [
            'customer_name' => $html, 'content' => $html, 'rating' => 5,
            'is_approved' => true, 'is_featured' => true,
        ])->assertCreated();

        $feedback = Feedback::sole();
        $this->assertFalse($feedback->is_approved);
        $this->assertFalse(collect(app(GulzodaStorefront::class)->data()['reviews'])->contains('name', $html));
        $feedback->update(['is_approved' => true, 'published_at' => now()]);

        $this->get('/')->assertOk()->assertDontSee($html, false);
        $this->assertSame($html, collect(app(GulzodaStorefront::class)->data()['reviews'])->firstWhere('name', $html)['quote']);
    }

    private function customer(): Customer
    {
        return Customer::create([
            'name' => 'Verified by administrator', 'phone' => '+998 90 123 45 67',
            'telegram' => '@established', 'instagram' => '@established', 'notes' => 'Private administrator note',
        ]);
    }

    private function assertCustomerUnchanged(Customer $customer): void
    {
        $customer->refresh();
        $this->assertSame('Verified by administrator', $customer->name);
        $this->assertSame('@established', $customer->telegram);
        $this->assertSame('@established', $customer->instagram);
        $this->assertSame('Private administrator note', $customer->notes);
    }
}
