<?php

namespace Tests\Feature;

use App\Models\CustomOrder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomOrderAttachmentLifecycleTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::set('local', Storage::fake('commerce-custom-lifecycle-'.getmypid()));
    }

    public function test_sample_is_removed_only_after_the_outermost_delete_transaction_commits(): void
    {
        $path = 'custom-order-samples/'.Str::random(40).'.png';
        Storage::disk('local')->put($path, 'private sample');
        $order = $this->order($path);

        DB::beginTransaction();
        DB::beginTransaction();
        $order->delete();
        Storage::disk('local')->assertExists($path);
        DB::commit();
        Storage::disk('local')->assertExists($path);
        DB::commit();

        $this->assertDatabaseMissing('custom_orders', ['id' => $order->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_rolled_back_delete_preserves_the_order_and_its_private_sample(): void
    {
        $path = 'custom-order-samples/'.Str::random(40).'.webp';
        Storage::disk('local')->put($path, 'private sample');
        $order = $this->order($path);

        DB::beginTransaction();
        $order->delete();
        Storage::disk('local')->assertExists($path);
        DB::rollBack();

        $this->assertDatabaseHas('custom_orders', ['id' => $order->id]);
        Storage::disk('local')->assertExists($path);

        DB::transaction(static function (): void {});
        Storage::disk('local')->assertExists($path);
    }

    public function test_autocommitted_delete_also_cleans_its_sample(): void
    {
        $path = 'custom-order-samples/'.Str::random(40).'.jpg';
        Storage::disk('local')->put($path, 'private sample');
        $order = $this->order($path);

        $order->delete();

        Storage::disk('local')->assertMissing($path);
        $this->assertDatabaseMissing('custom_orders', ['id' => $order->id]);
    }

    public function test_unsafe_or_foreign_paths_are_never_deleted(): void
    {
        Storage::disk('local')->put('keep.png', 'another private document');
        Storage::disk('local')->put('other-private/keep.png', 'another private document');
        Storage::disk('local')->put('custom-order-samples/keep.svg', 'another file');

        foreach (['custom-order-samples/../keep.png', 'custom-order-samples\\..\\keep.png', 'other-private/keep.png', 'custom-order-samples/keep.svg', '/keep.png', null] as $path) {
            $order = $this->order($path);
            $order->delete();
            $this->assertDatabaseMissing('custom_orders', ['id' => $order->id]);
        }

        Storage::disk('local')->assertExists('keep.png');
        Storage::disk('local')->assertExists('other-private/keep.png');
        Storage::disk('local')->assertExists('custom-order-samples/keep.svg');
    }

    private function order(?string $path): CustomOrder
    {
        return CustomOrder::create([
            'order_number' => 'GZ-K-LIFECYCLE-'.Str::random(8),
            'customer_name' => 'Test customer',
            'phone' => '+998 90 123 45 67',
            'product_name' => 'Kashta namunasi',
            'sample_image' => $path,
        ]);
    }
}
