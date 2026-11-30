<?php

namespace Tests\Feature;

use App\Models\ContentBlock;
use App\Support\GulzodaStorefront;
use Database\Seeders\GulzodaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GulzodaTelegramBotTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_bot_is_available_while_other_contacts_remain_demo(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        config(['gulzoda.telegram_bot_username' => 'gulzoda_shop_bot']);
        foreach (['uz', 'ru', 'en'] as $locale) {
            $contact = app(GulzodaStorefront::class)->data($locale)['contact'];
            $this->assertTrue($contact['demo']);
            $this->assertTrue($contact['telegram_is_bot']);
            $this->assertSame('@gulzoda_shop_bot', $contact['telegram']);
            $this->assertSame('https://t.me/gulzoda_shop_bot', $contact['telegram_url']);
            $this->assertNull($contact['instagram_url']);
            $this->assertNull($contact['phone_url']);
        }
    }

    public function test_invalid_bot_usernames_do_not_create_live_links(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        foreach (['', 'https://t.me/gulzoda_shop_bot', '@gulzoda_shop_bot', 'other/path_bot', "gulzoda_shop_bot\n", 'not_a_bot/user', str_repeat('a', 33).'bot'] as $username) {
            config(['gulzoda.telegram_bot_username' => $username]);
            $contact = app(GulzodaStorefront::class)->data('uz')['contact'];
            $this->assertFalse($contact['telegram_is_bot']);
            $this->assertNull($contact['telegram_url']);
        }
    }

    public function test_existing_real_telegram_contact_keeps_its_admin_value(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        config(['gulzoda.telegram_bot_username' => 'gulzoda_shop_bot']);
        $block = ContentBlock::where('key', 'gulzoda-contact')->sole();
        $block->update(['meta' => array_replace($block->meta, [
            'is_demo' => false, 'telegram_value' => '@real_atelier', 'telegram_url' => 'https://t.me/real_atelier',
        ])]);
        $contact = app(GulzodaStorefront::class)->data('uz')['contact'];
        $this->assertFalse($contact['telegram_is_bot']);
        $this->assertSame('https://t.me/real_atelier', $contact['telegram_url']);
    }
}
