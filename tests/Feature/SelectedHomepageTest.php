<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelectedHomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_loads_the_chosen_design_with_managed_bootstrap_and_real_submission_endpoints(): void
    {
        $response = $this->get('/')
            ->assertOk()
            ->assertSee('Gulzoda — Liboslar va kashtali buyumlar')
            ->assertSee('data-variant="1" data-selected="true"', false)
            ->assertSee('/build/assets/storefront-', false)
            ->assertSee('window.GULZODA_STOREFRONT =', false)
            ->assertSee('custom-orders', false)
            ->assertSee('csrf-token', false)
            ->assertViewHas('storefront', fn (array $data) => $data['products'] === [] && count($data['categories']) === 5)
            ->assertDontSee('/design/gulzoda/app.js', false)
            ->assertDontSee('Suzani Shop');

        $this->assertMatchesRegularExpression('~<link[^>]+href="[^"]*/build/assets/storefront-[^"]+\.css"~', $response->getContent());
        $this->assertMatchesRegularExpression('~<script[^>]+src="[^"]*/build/assets/storefront-[^"]+\.js"~', $response->getContent());
    }

    public function test_matching_admin_products_with_available_images_are_passed_to_the_storefront(): void
    {
        $category = Category::create(['name' => 'Kiyimlar', 'slug' => 'kiyimlar']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Atelye jaketi',
            'slug' => 'atelye-jaketi',
            'price' => 680000,
            'main_image' => '/design/gulzoda/assets/jaket-och-rang-gul-kashtali-modelda.jpg',
            'is_active' => true,
            'is_featured' => true,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Rasmi yoq buyum',
            'slug' => 'rasmi-yoq-buyum',
            'price' => 100000,
            'main_image' => '/images/this-file-does-not-exist.jpg',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('window.GULZODA_STOREFRONT =', false)
            ->assertSee('Atelye jaketi', false)
            ->assertSee('kiyimlar', false)
            ->assertSee('jaket-och-rang-gul-kashtali-modelda.jpg', false)
            ->assertDontSee('Rasmi yoq buyum', false);
    }

    public function test_legacy_categories_are_excluded_without_falling_back_to_static_inventory(): void
    {
        $category = Category::create(['name' => 'Stol bezaklari', 'slug' => 'table']);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Eski stol bezagi',
            'slug' => 'eski-stol-bezagi',
            'price' => 100000,
            'main_image' => '/design/gulzoda/assets/suzana-romb-va-gul-naqshli-devorda.jpg',
            'is_active' => true,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('storefront', fn (array $data) => $data['products'] === [])
            ->assertDontSee('Eski stol bezagi', false);
    }
}
