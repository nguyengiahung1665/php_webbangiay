<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\ReviewService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AfterFixRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        $key = bin2hex(random_bytes(6));
        $category = Category::create(['name' => "QA Category {$key}", 'slug' => "after-cat-{$key}", 'status' => true]);
        $brand = Brand::create(['name' => "QA Brand {$key}", 'slug' => "after-brand-{$key}", 'status' => true]);
        $product = Product::create(['name' => "QA Sneaker {$key}", 'slug' => "after-shoe-{$key}",
            'category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 500000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => "AF-{$key}", 'size' => '42', 'color_name' => 'Black',
            'color_code' => '#000000', 'stock' => 5, 'price' => 650000, 'status' => true]);

        return [$product, $variant, $category, $brand];
    }

    public function test_checkout_rejects_invalid_phones_without_changing_cart_stock_or_orders(): void
    {
        [$product, $variant] = $this->fixture();
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        Sanctum::actingAs($buyer);
        CartItem::create(['user_id' => $buyer->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
        $location = json_decode(file_get_contents(resource_path('data/vietnam-addresses.json')), true, flags: JSON_THROW_ON_ERROR)[0];
        $recipient = ['full_name' => 'QA Receiver', 'email' => $buyer->email, 'address' => 'QA Address',
            'province_code' => $location['code'], 'ward_code' => $location['wards'][0]['code'], 'address_detail' => 'QA Address'];

        foreach (['/dat-hang', '/api/orders'] as $route) {
            foreach (['', 'abc0901234567', '0912', '090123456789', ['0901234567']] as $phone) {
                $this->postJson($route, $recipient + ['phone' => $phone])
                    ->assertUnprocessable()->assertJsonValidationErrors('phone');
                $this->assertSame(0, $buyer->orders()->count());
                $this->assertSame(5, $variant->fresh()->stock);
                $this->assertSame(1, $buyer->cartItems()->count());
            }
        }

        $this->postJson('/api/orders', $recipient + ['phone' => '+84901234567'])
            ->assertCreated();
        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertSame(1, $buyer->orders()->count());
    }

    public function test_catalog_rejects_non_scalar_filters_and_keeps_repeated_scalar_contract(): void
    {
        [$product, $variant, $category, $brand] = $this->fixture();
        foreach (['search[]=sku-price' => 'search', 'search[operator]=eq' => 'search', 'size[]=42' => 'size',
                  'color[hint]=Black' => 'color', 'min_price=not-a-number' => 'min_price',
                  'brand[]='.$brand->slug => 'brand', 'page[]=1' => 'page', 'sale[]=1' => 'sale'] as $query => $field) {
            $this->getJson('/api/products?'.$query)->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $this->getJson('/api/products?search=&size=')->assertOk();
        $this->getJson('/api/products?search=other&search='.rawurlencode($product->name).'&size=42&color=Black')
            ->assertOk()->assertJsonPath('data.0.id', $product->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/products?brand='.$brand->slug.'&min_price=499999&max_price=500001')
            ->assertOk()->assertJsonPath('data.0.id', $product->id);
    }

    public function test_duplicate_taxonomy_slug_returns_field_validation_for_create_and_edit(): void
    {
        [, , $category, $brand] = $this->fixture();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ([[$category, 'danh-muc'], [$brand, 'thuong-hieu']] as [$first, $path]) {
            $second = $first->replicate();
            $second->name .= ' other';
            $second->slug .= '-other';
            $second->save();
            $name = strtolower($first->name).'!';
            // The fixture intentionally uses a generated route slug. First persist the normalized value.
            $this->postJson("/admin/{$path}/{$first->id}/sua", ['name' => $first->name, 'status' => 1])->assertRedirect();
            $this->postJson("/admin/{$path}", ['name' => $name, 'status' => 1])
                ->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->postJson("/admin/{$path}/{$second->id}/sua", ['name' => $name, 'status' => 1])
                ->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->assertStringEndsWith('-other', $second->fresh()->slug);
        }
    }

    public function test_product_precision_slug_collision_and_variant_combo_are_controlled(): void
    {
        [$product, $variant, $category, $brand] = $this->fixture();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->freezeTime();
        $input = ['category_id' => $category->id, 'brand_id' => $brand->id,
            'name' => $product->name.' Price', 'price' => 999999999999, 'status' => 1];
        $this->postJson('/admin/san-pham', array_replace($input, ['price' => 1000000000000]))
            ->assertUnprocessable()->assertJsonValidationErrors('price');
        $this->postJson('/admin/san-pham', $input)->assertRedirect();
        $this->postJson('/admin/san-pham', $input)->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->assertSame(1, Product::where('name', $input['name'])->count());
        $this->postJson('/admin/san-pham/'.$product->id.'/sua', $input + ['variants' => [
            ['id' => $variant->id, 'sku' => $variant->sku,'size' => '42','color_name' => 'Black','stock' => 9,'price' => 650000],
            ['sku' => $variant->sku.'-same','size' => '42','color_name' => 'black','stock' => 1,'price' => 650000],
        ]])->assertUnprocessable()->assertJsonValidationErrors('variants.1.color_name');
        $this->assertSame(1, $product->variants()->count());
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_reviews_remain_unique_and_wishlist_hides_soft_deleted_products(): void
    {
        [$product] = $this->fixture();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $reviews = app(ReviewService::class);
        $this->assertNotNull($reviews->create($a, $product->id, ['rating' => 4]));
        $this->assertNull($reviews->create($a, $product->id, ['rating' => 1]));
        try {
            Review::create(['user_id' => $a->id, 'product_id' => $product->id, 'rating' => 1]);
            $this->fail('Cần có ràng buộc duy nhất tại MySQL.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(1, $a->reviews()->count());
        }
        $this->assertNotNull($reviews->create($b, $product->id, ['rating' => 2]));
        $this->assertSame(3.0, $product->fresh()->avg_rating);
        $this->actingAs($a);
        Sanctum::actingAs($a);
        $this->postJson('/api/wishlist/'.$product->id)->assertOk()->assertJsonPath('wished', true);
        $this->postJson('/yeu-thich/toggle/'.$product->id)->assertOk()->assertJsonPath('wished', false);
        $this->postJson('/api/wishlist/'.$product->id)->assertOk()->assertJsonPath('wished', true);
        $product->delete();
        $this->get('/yeu-thich')->assertOk()->assertDontSee($product->name);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonCount(0, 'data');
        $this->postJson('/api/wishlist/'.$product->id)->assertNotFound();
        $this->assertSame(0, $b->wishlists()->count());
    }

    public function test_skechers_falls_back_without_hiding_the_samba_image_on_its_own_product(): void
    {
        [$product] = $this->fixture();
        Storage::fake('public');
        Storage::disk('public')->put('products/adidas-samba-og.jpg', 'fixture');
        Storage::disk('public')->put('products/skechers-verified.jpg', 'fixture');
        $product->forceFill(['slug' => 'skechers-uno-stand-on-air', 'thumbnail' => 'products/adidas-samba-og.jpg']);
        $this->assertStringEndsWith('product-placeholder.svg', $product->thumbnail_url);
        $product->thumbnail = 'products/skechers-verified.jpg';
        $this->assertStringEndsWith('skechers-verified.jpg', $product->thumbnail_url);
        $product->forceFill(['slug' => 'adidas-samba-og', 'thumbnail' => 'products/adidas-samba-og.jpg']);
        $this->assertStringEndsWith('adidas-samba-og.jpg', $product->thumbnail_url);
    }
}
