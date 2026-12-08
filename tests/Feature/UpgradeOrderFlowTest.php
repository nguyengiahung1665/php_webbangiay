<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpgradeOrderFlowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_completion_requires_shop_and_owner_and_is_idempotent(): void
    {
        [$order] = $this->order();
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = $order->user;
        $other = User::factory()->create();
        $statusUrl = '/admin/don-hang/'.$order->id.'/cap-nhat';
        $receipt = '/don-hang/'.$order->id.'/da-nhan';

        $this->actingAs($admin)->postJson($statusUrl, ['status' => 'completed'])->assertUnprocessable();
        $this->postJson($receipt)->assertForbidden();
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $status) {
            $this->post($statusUrl, ['status' => $status])->assertRedirect();
            $this->assertSame($status, $order->fresh()->status);
        }
        $this->assertNotNull($order->fresh()->shop_delivered_at);
        $this->assertNull($order->fresh()->completed_at);
        $this->actingAs($other)->postJson($receipt)->assertNotFound();
        $this->actingAs($owner)->get('/don-hang/'.$order->id)->assertOk()->assertSee('Tôi đã nhận được hàng');
        $this->post($receipt)->assertRedirect();
        $this->post($receipt)->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(1, $order->events()->where('action', 'completed')->count());
        $this->get('/don-hang?tab=delivered')->assertOk()->assertSee($order->order_code);
        $this->actingAs($admin)->postJson($statusUrl, ['status' => 'pending'])->assertUnprocessable();
    }

    public function test_early_customer_confirmation_waits_for_shop(): void
    {
        [$order] = $this->order();
        $admin = User::factory()->create(['is_admin' => true]);
        $url = '/admin/don-hang/'.$order->id.'/cap-nhat';
        foreach (['confirmed', 'processing', 'shipping'] as $status) {
            $this->actingAs($admin)->post($url, ['status' => $status])->assertRedirect();
        }
        $this->actingAs($order->user)->post('/don-hang/'.$order->id.'/da-nhan')->assertRedirect();
        $this->assertSame('shipping', $order->fresh()->status);
        $this->assertNull($order->fresh()->completed_at);
        $this->actingAs($admin)->post($url, ['status' => 'delivered'])->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_cancel_validates_restocks_once_and_reorder_preserves_cart(): void
    {
        [$order, $variant] = $this->order();
        $owner = $order->user;
        $url = '/don-hang/'.$order->id.'/huy';
        $this->assertSame(8, $variant->fresh()->stock);
        $this->actingAs($owner)->postJson($url, ['reason' => 'other'])->assertUnprocessable();
        $this->post($url, ['reason' => 'other', 'details' => '<b>Đặt nhầm</b>'])->assertRedirect();
        $this->post($url, ['reason' => 'other', 'details' => 'Lặp'])->assertRedirect();
        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(1, $order->events()->where('action', 'cancelled')->count());
        $this->get('/don-hang?tab=cancelled')->assertOk()->assertSee('<b>Đặt nhầm</b>')->assertDontSee('<b>Đặt nhầm</b>', false);
        $variant->update(['price' => 550000]);
        app(CartService::class)->add($owner, $variant->product_id, $variant->id, 1);
        $this->post('/don-hang/'.$order->id.'/mua-lai')->assertRedirect('/gio-hang');
        $this->assertSame(3, (int) $owner->cartItems()->sum('quantity'));
        $this->assertSame(1, $owner->orders()->count());
        $this->get('/gio-hang')->assertOk()->assertSee('550,000');
    }

    public function test_legacy_completed_stays_visible_but_is_excluded_from_two_side_totals(): void
    {
        [$order] = $this->order();
        $order->update(['status' => 'completed']);
        $this->actingAs($order->user)->get('/don-hang')->assertOk()->assertSee($order->order_code);
        $this->get('/don-hang?tab=delivered')->assertOk()->assertDontSee($order->order_code);
        $this->assertSame(0, Order::confirmedCompletion()->whereKey($order->id)->count());
        $this->assertDatabaseMissing('loyalty_ledger', ['order_id' => $order->id]);
    }

    public function test_cancel_rejects_orders_in_delivery_or_finished(): void
    {
        [$order, $variant] = $this->order();
        $this->actingAs($order->user);
        foreach (['shipping', 'delivered', 'completed'] as $status) {
            $order->update(['status' => $status]);
            $this->postJson('/don-hang/'.$order->id.'/huy', ['reason' => 'changed_mind'])->assertUnprocessable();
            $this->assertSame($status, $order->fresh()->status);
        }
        $this->assertSame(8, $variant->fresh()->stock);
    }

    public function test_reorder_reports_sold_out_and_removed_variants_without_losing_available_items(): void
    {
        [$order, $available] = $this->order();
        $owner = $order->user;
        $this->actingAs($owner)->post('/don-hang/'.$order->id.'/huy', ['reason' => 'changed_mind'])->assertRedirect();
        foreach (['Hết hàng' => false, 'Đã xóa' => true] as $color => $delete) {
            $variant = $available->product->variants()->create(['sku' => (string) Str::uuid(),
                'size' => '42', 'color_name' => $color, 'stock' => 0, 'price' => 500000, 'status' => true]);
            $order->items()->create(['product_id' => $variant->product_id, 'product_variant_id' => $variant->id,
                'variant_sku' => $variant->sku, 'variant_size' => $variant->size, 'variant_color_name' => $color,
                'product_name' => $available->product->name, 'product_price' => 500000, 'quantity' => 1]);
            if ($delete) {
                $variant->delete();
            }
        }
        $order->forceFill(['pricing_snapshot' => ['code' => 'QA-ENDED']])->save();
        $this->post('/don-hang/'.$order->id.'/mua-lai')->assertRedirect('/gio-hang')
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'Hết hàng') && str_contains($message, 'Đã xóa'))
            ->assertSessionMissing('checkout_coupon');
        $this->assertSame([$available->id], $owner->cartItems()->pluck('product_variant_id')->all());
    }

    private function order(): array
    {
        $suffix = Str::lower(Str::random(10));
        $brand = Brand::create(['name' => 'QA', 'slug' => 'brand-'.$suffix, 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'cat-'.$suffix, 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id, 'name' => 'QA giày', 'slug' => 'qa-'.$suffix, 'price' => 500000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => 'SKU-'.$suffix, 'size' => '42', 'color_name' => 'Black', 'stock' => 10, 'price' => 500000, 'status' => true]);
        $user = User::factory()->create();
        app(CartService::class)->add($user, $product->id, $variant->id, 2);
        $order = app(OrderService::class)->createFromCart($user, ['full_name' => $user->name, 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA']);
        return [$order, $variant];
    }
}
