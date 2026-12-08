<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UpgradeCatalogTest extends TestCase
{
    use DatabaseTransactions;

    public function test_color_alias_filters_same_sku_and_keeps_conflicting_color_code(): void
    {
        $brand = Brand::create(['name' => 'QA', 'slug' => 'qa-colors', 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'qa-colors', 'status' => true]);
        foreach ([
            ['black-match', 'Black', '#000000', '42'],
            ['den-match', 'Đen', '#000000', '42'],
            ['den-white-code', 'Đen', '#FFFFFF', '42'],
            ['black-different-size', 'Black', '#000000', '40'],
        ] as [$slug, $name, $hex, $size]) {
            $product = Product::create(['name' => $slug, 'slug' => $slug, 'brand_id' => $brand->id, 'category_id' => $category->id, 'price' => 500000, 'status' => true]);
            $product->variants()->create(['sku' => $slug, 'size' => $size, 'color_name' => $name, 'color_code' => $hex, 'status' => true, 'stock' => 3, 'price' => 500000]);
        }
        $response = $this->get('/san-pham?size=42&color=alias%3Ablack')->assertOk();
        $this->assertEqualsCanonicalizing(['black-match', 'den-match'], $response->viewData('products')->pluck('slug')->all());
        $this->assertSame(2, $response->viewData('products')->total());
        $this->assertCount(2, $response->viewData('colors'));
        $this->assertContains('shade:#FFFFFF:Đen', $response->viewData('colors')->pluck('value'));
        $this->get('/san-pham?size=42&color=shade%3A%23FFFFFF%3A%C4%90en')->assertOk()
            ->assertSee('den-white-code')->assertDontSee('den-match');
    }
}
