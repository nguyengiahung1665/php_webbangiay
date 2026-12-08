<?php

namespace Tests\Feature;

use App\Events\NewOrderPlaced;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcceptanceRegressionTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(int $price = 499999, ?int $sale = null): array
    {
        Mail::fake();
        Event::fake([NewOrderPlaced::class]);
        $user = User::factory()->create();
        $category = Category::create(['name' => 'QA category', 'slug' => uniqid('cat'), 'status' => true]);
        $brand = Brand::create(['name' => 'QA brand', 'slug' => uniqid('brand'), 'status' => true]);
        $product = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'name' => 'QA shoe', 'slug' => uniqid('shoe'), 'price' => 900000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => uniqid('QA-'), 'size' => '42', 'color_name' => 'Black', 'price' => $price, 'sale_price' => $sale, 'stock' => 5, 'status' => true]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);

        return [$user, $product, $variant];
    }

    private function shipping(User $user): array
    {
        $province = json_decode(file_get_contents(resource_path('data/vietnam-addresses.json')), true)[0];

        return ['full_name' => 'QA <b>Customer</b>', 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA address', 'province_code' => $province['code'], 'ward_code' => $province['wards'][0]['code'], 'address_detail' => '12 QA'];
    }

    public function test_tc_cart_009_chk_005_web_uses_sku_sale_price_and_shipping_boundary(): void
    {
        [$user,$product,$variant] = $this->fixture(700000, 499999);
        $this->actingAs($user)->get('/gio-hang')->assertOk()->assertSee('499,999');
        $this->get('/dat-hang')->assertOk()->assertViewHas('subtotal', 499999)->assertViewHas('shippingFee', 30000);
        $this->post('/dat-hang', $this->shipping($user))->assertSessionHasNoErrors();
        $order = $user->orders()->firstOrFail();
        $this->assertEquals(529999, $order->total_price);
        $this->assertEquals(499999, $order->items->first()->product_price);
        $this->assertSame($variant->sku, $order->items->first()->variant_sku);
        $this->assertSame(4, $variant->fresh()->stock);
        $this->post('/dat-hang', $this->shipping($user));
        $this->assertSame(1, $user->orders()->count());
        $this->assertSame(4, $variant->fresh()->stock);
        $sku = $variant->sku;
        $variant->update(['sku' => uniqid('changed'), 'size' => '43', 'color_name' => 'White']);
        $this->getJson('/api/orders/'.$order->id)->assertOk()->assertJsonPath('data.items.0.sku', $sku)->assertJsonPath('data.items.0.size', '42')->assertJsonPath('data.items.0.color', 'Black');
    }

    public function test_tc_chk_006_api_500000_free_shipping_and_immutable_snapshot(): void
    {
        [$user,$product,$variant] = $this->fixture(500000);
        $response = $this->actingAs($user, 'sanctum')->postJson('/api/orders', $this->shipping($user))->assertCreated()
            ->assertJsonPath('data.shipping_fee', 0)->assertJsonPath('data.items.0.sku', $variant->sku);
        $variant->update(['sku' => 'QA-CHANGED', 'size' => '43', 'color_name' => 'White']);
        $this->getJson('/api/orders/'.$response->json('data.id'))->assertOk()
            ->assertJsonPath('data.items.0.sku', $response->json('data.items.0.sku'))
            ->assertJsonPath('data.items.0.size', '42')->assertJsonPath('data.items.0.color', 'Black');
    }

    public function test_tc_chk_007_008_rejects_unavailable_cart_without_partial_inventory(): void
    {
        foreach (['inactive', 'stock', 'hidden', 'deleted'] as $condition) {
            foreach (['web', 'api'] as $channel) {
                [$user,$product,$variant] = $this->fixture();
                match ($condition) {
                    'inactive' => $variant->update(['status' => false]),
                    'stock' => $variant->update(['stock' => 0]),
                    'hidden' => $product->update(['status' => false]),
                    'deleted' => $product->delete(),
                };
                $stock = $variant->fresh()->stock;
                if ($channel === 'api') {
                    $this->actingAs($user, 'sanctum')->postJson('/api/orders', $this->shipping($user))->assertUnprocessable();
                } else {
                    $this->actingAs($user)->post('/dat-hang', $this->shipping($user))->assertRedirect()->assertSessionHasErrors('cart');
                }
                $this->assertSame(0, $user->orders()->count(), "$condition $channel");
                $this->assertSame($stock, $variant->fresh()->stock);
            }
        }
    }

    public function test_tc_ao_006_cancel_is_final_and_restocks_each_line_once(): void
    {
        [$user,$product,$variant] = $this->fixture();
        $other = $product->variants()->create(['sku' => uniqid('QA-'), 'price' => 10, 'stock' => 2, 'status' => true]);
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $other->id, 'quantity' => 2]);
        $order = app(OrderService::class)->createFromCart($user, $this->shipping($user));
        $admin = User::factory()->create(['is_admin' => true]);
        $url = '/admin/don-hang/'.$order->id.'/cap-nhat';
        $this->actingAs($admin)->post($url, ['status' => 'cancelled'])->assertRedirect();
        $this->post($url, ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame(5, $variant->fresh()->stock);
        $other->update(['stock' => 1]);
        $this->postJson($url, ['status' => 'processing'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(1, $other->fresh()->stock);
    }

    public function test_tc_chk_008_queue_failure_after_commit_keeps_success_response(): void
    {
        [$user] = $this->fixture();
        [$apiUser] = $this->fixture();
        // Exercise a real commit; an outer test transaction would mask post-commit rollback bugs.
        DB::commit();
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('QA queue unavailable'));
        $response = $this->actingAs($user)->post('/dat-hang', $this->shipping($user));
        $order = $user->orders()->firstOrFail();
        $response->assertRedirect('/dat-hang/thanh-cong/'.$order->id);
        $this->assertSame(1, $user->orders()->count());
        $this->actingAs($apiUser, 'sanctum')->postJson('/api/orders', $this->shipping($apiUser))->assertCreated();
        $this->assertSame(1, $apiUser->orders()->count());
    }

    public function test_tc_chk_005_both_shipping_boundaries_on_both_checkout_channels(): void
    {
        foreach ([499999 => 30000, 500000 => 0] as $price => $fee) {
            foreach (['web', 'api'] as $channel) {
                [$user] = $this->fixture($price);
                if ($channel === 'web') {
                    $this->actingAs($user)->get('/dat-hang')->assertOk()->assertViewHas('subtotal', $price)->assertViewHas('shippingFee', $fee);
                    $this->post('/dat-hang', $this->shipping($user))->assertRedirect();
                } else {
                    $this->actingAs($user, 'sanctum')->postJson('/api/orders', $this->shipping($user))->assertCreated()->assertJsonPath('data.shipping_fee', $fee);
                }
                $order = $user->orders()->firstOrFail();
                $this->assertSame($fee, $order->shipping_fee);
                $this->assertSame($price + $fee, $order->total_price);
            }
        }
    }

    public function test_tc_ap_009_foreign_variant_after_valid_row_is_atomic_including_files(): void
    {
        Storage::fake('public');
        [$user,$product,$variant] = $this->fixture();
        [,,$foreign] = $this->fixture();
        Storage::disk('public')->put('products/old.png', 'original');
        $product->update(['thumbnail' => 'products/old.png']);
        $admin = User::factory()->create(['is_admin' => true]);
        $data = ['name' => 'SHOULD ROLLBACK', 'category_id' => $product->category_id, 'brand_id' => $product->brand_id, 'price' => 50, 'thumbnail' => UploadedFile::fake()->image('new.png'), 'variants' => [
            ['id' => $variant->id, 'sku' => $variant->sku, 'price' => 5, 'stock' => 1],
            ['id' => $foreign->id, 'sku' => $foreign->sku, 'price' => 5, 'stock' => 1],
        ]];
        $this->actingAs($admin)->post('/admin/san-pham/'.$product->id.'/sua', $data)->assertSessionHasErrors('variants.1.id');
        $this->assertSame('QA shoe', $product->fresh()->name);
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(['products/old.png'], Storage::disk('public')->allFiles('products'));
    }

    public function test_tc_ac_005_ab_005_soft_deleted_products_preserve_orders_and_images(): void
    {
        Storage::fake('public');
        [$user,$product,$variant] = $this->fixture();
        Storage::disk('public')->put('products/kept.png', 'history');
        $product->update(['thumbnail' => 'products/kept.png']);
        $order = app(OrderService::class)->createFromCart($user, $this->shipping($user));
        $this->actingAs(User::factory()->create(['is_admin' => true]))->post('/admin/san-pham/'.$product->id.'/xoa')->assertRedirect();
        $this->post('/admin/danh-muc/'.$product->category_id.'/xoa')->assertSessionHas('error');
        $this->post('/admin/thuong-hieu/'.$product->brand_id.'/xoa')->assertSessionHas('error');
        $this->assertSame(1, $order->items()->count());
        Storage::disk('public')->assertExists('products/kept.png');
        $this->assertNotNull($order->items()->first()->product);
    }

    public function test_tc_rev_005_guest_is_redirected_to_login(): void
    {
        [,$product] = $this->fixture();
        $this->post('/san-pham/'.$product->slug.'/danh-gia', ['rating' => 5])->assertRedirect('/dang-nhap');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_tc_bot_003_006_validation_is_json_and_off_topic_uses_handoff(): void
    {
        $this->postJson('/chatbot/message', ['message' => str_repeat('a', 500)])->assertOk()
            ->assertJsonPath('handoff', true)->assertJsonCount(0, 'products');
        $this->postJson('/chatbot/message', ['message' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('message');
    }

    public function test_tc_bot_007_dev_route_is_not_public(): void
    {
        $this->get('/chatbot-test')->assertNotFound();
        $this->get('/')->assertOk()->assertSee('sneaker-chat-toggle');
    }
}
