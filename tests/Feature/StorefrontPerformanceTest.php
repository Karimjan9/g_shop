<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ContentBlock;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Support\GulzodaStorefront;
use Database\Seeders\GulzodaCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class StorefrontPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_query_count_is_bounded_when_more_products_are_added(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $storefront = app(GulzodaStorefront::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $first = $storefront->data('uz');
        $initialQueries = count(DB::getQueryLog());

        $product = Product::where('sku', 'GZ-101')->sole();
        for ($index = 0; $index < 20; $index++) {
            $copy = $product->replicate();
            $copy->sku = 'PERF-'.$index;
            $copy->slug = 'performance-product-'.$index;
            $copy->save();
        }

        DB::flushQueryLog();
        $second = $storefront->data('uz');
        $expandedQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertCount(23, $first['products']);
        $this->assertCount(43, $second['products']);
        $this->assertSame(6, $initialQueries);
        $this->assertSame($initialQueries, $expandedQueries);
    }

    public function test_reused_service_sees_price_stock_contact_locale_and_visibility_edits_immediately(): void
    {
        $this->seed(GulzodaCatalogSeeder::class);
        $storefront = app(GulzodaStorefront::class);
        $product = Product::where('sku', 'GZ-101')->sole();
        $storefront->data('uz');

        $product->update([
            'price' => 921000,
            'stock_quantity' => 0,
            'stock_status' => Product::STOCK_OUT,
            'availability_mode' => Product::AVAILABILITY_AVAILABLE,
            'is_made_to_order' => false,
            'variant_options' => ['material' => [['id' => 'linen', 'label' => 'Zig‘ir', 'translations' => ['en' => 'Linen']]]],
        ]);
        Category::whereKey($product->category_id)->update(['translations' => ['en' => ['name' => 'Fresh clothing']]]);
        SiteSetting::create(['key' => 'gulzoda.phone', 'label' => 'Phone', 'is_public' => true, 'value' => '+998 91 123 45 67']);
        ContentBlock::where('key', 'gulzoda-about')->update(['is_active' => false]);

        $updated = $storefront->data('en');
        $actual = collect($updated['products'])->firstWhere('id', (string) $product->id);
        $this->assertSame(921000, $actual['price']);
        $this->assertFalse($actual['can_order']);
        $this->assertSame('Fresh clothing', $actual['category_name']);
        $this->assertSame('Linen', $actual['variant_options']['material'][0]['label']);
        $this->assertSame('+998 91 123 45 67', $updated['contact']['phone']);
        $this->assertFalse($updated['visibility']['about']);
        $this->assertSame('Zig‘ir', collect($storefront->data('uz')['products'])->firstWhere('id', (string) $product->id)['variant_options']['material'][0]['label']);

        Category::whereKey($product->category_id)->update(['is_active' => false]);
        $this->assertFalse(collect($storefront->data('uz')['products'])->contains('id', (string) $product->id));
    }

    public function test_shared_upload_path_is_checked_once_per_render_and_rechecked_on_the_next_render(): void
    {
        $category = Category::create(['name' => 'Kiyimlar', 'slug' => 'kiyimlar']);
        for ($index = 0; $index < 3; $index++) {
            Product::create([
                'category_id' => $category->id, 'name' => 'Test '.$index, 'slug' => 'test-'.$index,
                'price' => 100000, 'is_active' => true,
                'main_image' => 'admin-uploads/shared.jpg',
                'gallery' => ['admin-uploads/shared.jpg', 'admin-uploads/missing.jpg'],
            ]);
        }

        $disk = Mockery::mock();
        $disk->shouldReceive('exists')->with('admin-uploads/shared.jpg')->twice()->andReturn(true, false);
        $disk->shouldReceive('exists')->with('admin-uploads/missing.jpg')->twice()->andReturnFalse();
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);
        $storefront = app(GulzodaStorefront::class);
        $this->assertCount(3, $storefront->data('uz')['products']);

        $this->assertSame([], $storefront->data('uz')['products']);
    }
}
