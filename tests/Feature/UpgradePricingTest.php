<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\LoyaltyTier;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class UpgradePricingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_coupon_is_capped_snapshotted_idempotent_and_cannot_exceed_limit(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        $promotion = Promotion::create(['name' => 'QA', 'code' => 'QA10', 'discount_type' => 'percent',
            'discount_value' => 10, 'max_discount' => 40000, 'usage_limit' => 1, 'active' => true]);
        $key = (string) Str::uuid();
        $service = app(OrderService::class);
        $order = $service->createFromCart($user, $shipping, 'qa10', $key);
        $this->assertSame(500000, $order->order_subtotal);
        $this->assertSame(460000, $order->total_price);
        $this->assertSame('QA10', $order->pricing_snapshot['code']);
        $this->assertSame($order->id, $service->createFromCart($user, $shipping, 'qa10', $key)->id);
        $this->assertSame(1, (int) $promotion->fresh()->redeemed_count);
        $this->assertSame(9, $variant->fresh()->stock);
        [$other, $otherVariant] = $this->cart();
        try {
            $service->createFromCart($other, $shipping, 'qa10');
            $this->fail('Expected exhausted coupon.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon', $exception->errors());
        }
        $this->assertSame(10, $otherVariant->fresh()->stock);
        $this->assertSame(1, $other->cartItems()->count());
        $promotion->update(['discount_value' => 50]);
        $this->assertSame(10, $order->fresh()->pricing_snapshot['value']);
    }

    public function test_loyalty_accrues_once_after_both_sides_and_applies_next_order(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        LoyaltyTier::create(['name' => 'QA Bạc', 'priority' => 1, 'min_orders' => 1, 'min_spend' => 500000,
            'discount_type' => 'percent', 'discount_value' => 5, 'active' => true]);
        $orders = app(OrderService::class);
        $statuses = app(OrderStatusService::class);
        $admin = User::factory()->create(['is_admin' => true]);
        $order = $orders->createFromCart($user, $shipping);
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $status) {
            $statuses->update($order->id, $status, $admin);
        }
        $this->assertDatabaseMissing('loyalty_ledger', ['order_id' => $order->id]);
        app(\App\Services\OrderPaymentService::class)->verify($order->id, $admin, $order->total_price, null, null);
        $statuses->confirmReceipt($order->id, $user);
        $statuses->confirmReceipt($order->id, $user);
        $this->assertDatabaseHas('loyalty_ledger', ['order_id' => $order->id, 'spend_delta' => 500000,
            'tier_before' => 'Thành viên', 'tier_after' => 'QA Bạc']);
        app(CartService::class)->add($user, $variant->product_id, $variant->id, 1);
        $next = $orders->createFromCart($user, $shipping);
        $this->assertSame(25000, $next->discount_total);
        $this->assertSame('loyalty', $next->pricing_snapshot['source']);
        $this->actingAs($user)->get('/khach-hang-than-thiet')->assertOk()->assertSee('QA Bạc');
    }

    public function test_coupon_enforces_scope_minimum_and_customer_limit(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        [$other, $outOfScope] = $this->cart();
        $code = 'QA-SCOPE';
        $rule = Promotion::create(['name' => 'QA scope', 'code' => $code, 'discount_type' => 'fixed', 'discount_value' => 10000,
            'min_order' => 1000000, 'customer_limit' => 1, 'brand_ids' => [$variant->product->brand_id]]);
        $orders = app(OrderService::class);

        $tryInvalid = function (User $owner) use ($orders, $shipping, $code) {
            try {
                $orders->createFromCart($owner, $shipping, $code);
                $this->fail('Expected coupon to fail.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('coupon', $error->errors());
            }
        };
        $tryInvalid($user);
        app(CartService::class)->add($other, $outOfScope->product_id, $outOfScope->id, 1);
        $tryInvalid($other);
        app(CartService::class)->add($user, $variant->product_id, $variant->id, 1);
        $this->assertSame(10000, $orders->createFromCart($user, $shipping, $code)->discount_total);
        app(CartService::class)->add($user, $variant->product_id, $variant->id, 2);
        $tryInvalid($user);
        $this->assertSame(1, (int) $rule->fresh()->redeemed_count);
    }

    public function test_coupon_rejects_missing_expired_and_future_promotions(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        Promotion::create(['name' => 'QA expired', 'code' => 'QA-EXPIRED', 'discount_type' => 'fixed', 'discount_value' => 5000, 'ends_at' => now()->subDay()]);
        Promotion::create(['name' => 'QA future', 'code' => 'QA-FUTURE', 'discount_type' => 'fixed', 'discount_value' => 5000, 'starts_at' => now()->addDay()]);
        foreach (['QA-MISSING', 'QA-EXPIRED', 'QA-FUTURE'] as $code) {
            try {
                app(OrderService::class)->createFromCart($user, $shipping, $code);
                $this->fail('Expected unavailable coupon.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('coupon', $error->errors());
            }
        }
        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(0, $user->orders()->count());
    }

    public function test_auto_discount_competes_with_loyalty_and_entered_code_takes_priority(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        $variant->update(['sale_price' => 400000]);
        LoyaltyTier::create(['name' => 'QA 5%', 'priority' => 1, 'discount_type' => 'percent', 'discount_value' => 5]);
        Promotion::create(['name' => 'QA auto', 'discount_type' => 'percent', 'discount_value' => 10]);
        Promotion::create(['name' => 'QA code', 'code' => 'QASMALL', 'discount_type' => 'fixed', 'discount_value' => 5000]);
        $orders = app(OrderService::class);
        $automatic = $orders->createFromCart($user, $shipping);
        $this->assertSame(400000, $automatic->order_subtotal);
        $this->assertSame(40000, $automatic->discount_total);
        $this->assertSame('promotion', $automatic->pricing_snapshot['source']);
        $this->assertSame(390000, $automatic->total_price);
        app(CartService::class)->add($user, $variant->product_id, $variant->id, 1);
        $withCode = $orders->createFromCart($user, $shipping, 'QASMALL');
        $this->assertSame(5000, $withCode->discount_total);
        $this->assertSame('coupon', $withCode->pricing_snapshot['source']);
    }

    public function test_cancelled_and_historical_orders_do_not_accrue_loyalty(): void
    {
        [$user, $variant, $shipping] = $this->cart();
        $orders = app(OrderService::class);
        $cancelled = $orders->createFromCart($user, $shipping);
        app(OrderStatusService::class)->cancelByCustomer($cancelled->id, $user, 'QA');
        app(CartService::class)->add($user, $variant->product_id, $variant->id, 1);
        $legacy = $orders->createFromCart($user, $shipping);
        $legacy->update(['status' => 'completed']);
        $stats = app(\App\Services\LoyaltyService::class)->stats($user);
        $this->assertSame(0, (int) $stats->orders);
        $this->assertSame(0, (int) $stats->spend);
        $this->assertDatabaseMissing('loyalty_ledger', ['user_id' => $user->id]);
    }

    public function test_admin_activates_a_tier_by_schedule_and_spend_threshold(): void
    {
        [$user, , $shipping] = $this->cart();
        $order = app(OrderService::class)->createFromCart($user, $shipping);
        $admin = User::factory()->create(['is_admin' => true]);
        $orders = app(OrderStatusService::class);
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $status) {
            $orders->update($order->id, $status, $admin);
        }
        app(\App\Services\OrderPaymentService::class)->verify($order->id, $admin, $order->total_price, null, null);
        $orders->confirmReceipt($order->id, $user);
        $this->actingAs($admin)->post('/admin/than-thiet', [
            'name' => 'QA Hạng giới hạn', 'priority' => 1, 'min_orders' => 1, 'min_spend' => 500001,
            'discount_type' => 'percent', 'discount_value' => 4, 'max_discount' => 20000, 'active' => 1,
            'starts_at' => now('Asia/Ho_Chi_Minh')->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $tier = LoyaltyTier::where('name', 'QA Hạng giới hạn')->firstOrFail();
        $loyalty = app(\App\Services\LoyaltyService::class);
        $this->assertNull($loyalty->tierFor($loyalty->stats($user)));
        $this->post('/admin/than-thiet/'.$tier->id, [
            'name' => $tier->name, 'priority' => 1, 'min_orders' => 1, 'min_spend' => 500000,
            'discount_type' => 'percent', 'discount_value' => 4, 'max_discount' => 20000, 'active' => 1,
            'starts_at' => now('Asia/Ho_Chi_Minh')->subDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $this->assertSame($tier->id, $loyalty->tierFor($loyalty->stats($user))->id);
        $this->actingAs($user)->get('/khach-hang-than-thiet')->assertOk()->assertSee('20,000');
    }

    private function cart(): array
    {
        $suffix = Str::lower(Str::random(10));
        $brand = Brand::create(['name' => 'QA', 'slug' => 'brand-'.$suffix, 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'cat-'.$suffix, 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id, 'name' => 'QA giày', 'slug' => 'qa-'.$suffix, 'price' => 500000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => 'QA-'.$suffix, 'stock' => 10, 'price' => 500000, 'status' => true]);
        $user = User::factory()->create();
        app(CartService::class)->add($user, $product->id, $variant->id, 1);
        return [$user, $variant, ['full_name' => $user->name, 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA']];
    }
}
