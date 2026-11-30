<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\PortfolioItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminAutomaticSlugTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_can_create_products_and_portfolio_without_typing_a_slug(): void
    {
        $this->actingAs($this->administrator());

        foreach ($this->resources() as $resource => [$model, $payload]) {
            $this->post('/admin/'.$resource, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $first = $model::query()->sole();
            $this->assertSame('gul-kashtasi', $first->slug);

            $this->post('/admin/'.$resource, [...$payload, 'slug' => '   '])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame(['gul-kashtasi', 'gul-kashtasi-2'], $model::query()->orderBy('id')->pluck('slug')->all());
        }
    }

    public function test_generated_slugs_and_duplicate_suffixes_fit_the_database_limit(): void
    {
        $this->actingAs($this->administrator());

        foreach ($this->resources() as $resource => [$model, $payload]) {
            $titleField = $resource === 'products' ? 'name' : 'title';
            $payload[$titleField] = str_repeat('a', 255);
            $this->post('/admin/'.$resource, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $this->post('/admin/'.$resource, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $slugs = $model::query()->orderBy('id')->pluck('slug')->all();
            $this->assertSame([str_repeat('a', 255), str_repeat('a', 253).'-2'], $slugs);
        }
    }

    public function test_editing_a_name_preserves_the_existing_slug_until_the_admin_explicitly_changes_it(): void
    {
        $this->actingAs($this->administrator());

        foreach ($this->resources() as $resource => [$model, $payload]) {
            $this->post('/admin/'.$resource, [...$payload, 'slug' => 'oldingi-havola'])->assertSessionHasNoErrors();
            $record = $model::query()->sole();
            $titleField = $resource === 'products' ? 'name' : 'title';
            $payload[$titleField] = 'Yangi kashta';

            $this->put('/admin/'.$resource.'/'.$record->id, $payload)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame('oldingi-havola', $record->fresh()->slug);
            $this->put('/admin/'.$resource.'/'.$record->id, [...$payload, 'slug' => ''])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame('oldingi-havola', $record->fresh()->slug);
            $this->put('/admin/'.$resource.'/'.$record->id, [...$payload, 'slug' => 'admin-tanlagan-havola'])->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSame('admin-tanlagan-havola', $record->fresh()->slug);
        }
    }

    public function test_explicit_duplicate_or_array_slugs_are_rejected_and_never_silently_replaced(): void
    {
        $this->actingAs($this->administrator());

        foreach ($this->resources() as $resource => [$model, $payload]) {
            $this->post('/admin/'.$resource, [...$payload, 'slug' => 'band-havola'])->assertSessionHasNoErrors();
            $record = $model::query()->sole();
            $this->post('/admin/'.$resource, [...$payload, 'slug' => 'band-havola'])->assertSessionHasErrors('slug');
            $this->post('/admin/'.$resource, [...$payload, 'slug' => ['not-a-string']])->assertSessionHasErrors('slug');
            $this->put('/admin/'.$resource.'/'.$record->id, [...$payload, 'slug' => ['not-a-string']])->assertSessionHasErrors('slug');
            $this->assertSame('band-havola', $record->fresh()->slug);
            $this->assertSame(1, $model::query()->count());

            $titleField = $resource === 'products' ? 'name' : 'title';
            $this->post('/admin/'.$resource, [...$payload, $titleField => ['not-a-string']])->assertSessionHasErrors([$titleField, 'slug']);
            $this->assertSame(1, $model::query()->count());
        }
    }

    public function test_automatic_slugs_do_not_allow_guests_or_non_admins_to_create_records(): void
    {
        $resources = $this->resources();
        foreach ($resources as $resource => [$model, $payload]) {
            $this->post('/admin/'.$resource, $payload)->assertRedirect('/login');
        }

        $this->actingAs(User::factory()->create(['login' => 'slug-viewer']));
        foreach ($resources as $resource => [$model, $payload]) {
            $this->post('/admin/'.$resource, $payload)->assertForbidden();
            $this->assertSame(0, $model::query()->count());
        }
    }

    private function resources(): array
    {
        $category = Category::query()->create(['name' => 'Sumkalar', 'slug' => 'sumkalar', 'is_active' => true]);

        return [
            'products' => [Product::class, [
                'category_id' => $category->id,
                'name' => 'Gul kashtasi',
                'price' => 320000,
                'stock_status' => Product::STOCK_OUT,
                'availability_mode' => Product::AVAILABILITY_MADE_TO_ORDER,
                'stock_quantity' => 0,
                'is_active' => 1,
            ]],
            'portfolio-items' => [PortfolioItem::class, ['title' => 'Gul kashtasi', 'is_active' => 1]],
        ];
    }

    private function administrator(): User
    {
        $admin = User::factory()->create(['login' => 'automatic-slug-admin']);
        $admin->assignRole(Role::findOrCreate('admin', 'web'));

        return $admin;
    }
}
