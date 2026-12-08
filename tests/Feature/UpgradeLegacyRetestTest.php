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
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpgradeLegacyRetestTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_logout_resets_private_route_access(): void
    {
        $user = User::factory()->create();
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->get('/thong-tin')->assertOk();
        $this->post('/dang-xuat')->assertRedirect('/');
        $this->get('/thong-tin')->assertRedirect('/dang-nhap');
    }

    public function test_legacy_password_reset_rejects_fake_and_used_tokens(): void
    {
        $user = User::factory()->create();
        $data = ['email' => $user->email, 'password' => 'new-approved-password', 'password_confirmation' => 'new-approved-password'];
        $this->from('/quen-mat-khau')->post('/dat-lai-mat-khau', $data + ['token' => 'qa-fake-token'])
            ->assertRedirect()->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $token = Password::broker()->createToken($user);
        $this->post('/dat-lai-mat-khau', $data + ['token' => $token])->assertRedirect('/');
        $this->assertTrue(Hash::check('new-approved-password', $user->fresh()->password));
        $this->post('/dang-xuat')->assertRedirect('/');
        $this->from('/quen-mat-khau')->post('/dat-lai-mat-khau', [
            'email' => $user->email, 'password' => 'do-not-apply-this', 'password_confirmation' => 'do-not-apply-this', 'token' => $token,
        ])->assertRedirect()->assertSessionHasErrors('email');
        $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'new-approved-password'])->assertRedirect('/');
        $this->get('/thong-tin')->assertOk();
    }

    public function test_legacy_stale_cart_rolls_back_all_lines_and_keeps_cart_contents(): void
    {
        [$available, $first] = $this->fixture();
        [$stale, $second] = $this->fixture();
        $user = User::factory()->create();
        app(CartService::class)->add($user, $available->id, $first->id, 1);
        app(CartService::class)->add($user, $stale->id, $second->id, 1);
        $second->update(['stock' => 0]);
        $this->actingAs($user, 'sanctum')->postJson('/api/orders', [
            'full_name' => $user->name, 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA',
        ])->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->assertSame(0, $user->orders()->count());
        $this->assertSame(5, $first->fresh()->stock);
        $this->assertSame(0, $second->fresh()->stock);
        $this->assertSame(2, $user->cartItems()->count());
    }

    public function test_legacy_api_token_and_profile_contract(): void
    {
        $email = Str::uuid().'@example.test';
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->withToken('qa-invalid')->getJson('/api/profile')->assertUnauthorized();
        $registration = $this->postJson('/api/register', ['name' => 'QA API', 'email' => $email,
            'password' => 'password', 'password_confirmation' => 'password']);
        $registration->assertCreated()->assertJsonStructure(['token', 'user'])->assertJsonMissingPath('user.password');
        Auth::forgetGuards();
        $this->withToken($registration->json('token'))->getJson('/api/profile')->assertOk()
            ->assertJsonPath('data.email', $email)->assertJsonMissingPath('data.password');

        $invalid = $this->postJson('/api/login', ['email' => $email, 'password' => 'sai-mat-khau']);
        $invalid->assertUnprocessable()->assertJsonMissingPath('token');
        $valid = $this->postJson('/api/login', ['email' => $email, 'password' => 'password']);
        $valid->assertOk()->assertJsonStructure(['token']);
        Auth::forgetGuards();
        $this->withToken($valid->json('token'))->putJson('/api/profile', ['name' => 'QA thay đổi'])->assertOk();
        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.name', 'QA thay đổi');
        $this->putJson('/api/profile', ['phone' => '0912345678'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.name', 'QA thay đổi');
        $this->putJson('/api/profile/password', ['current_password' => 'wrong', 'new_password' => 'qa-new-password',
            'new_password_confirmation' => 'qa-new-password'])->assertUnprocessable();
        $this->putJson('/api/profile/password', ['current_password' => 'password', 'new_password' => 'qa-new-password',
            'new_password_confirmation' => 'qa-new-password'])->assertOk();
        $this->postJson('/api/login', ['email' => $email, 'password' => 'qa-new-password'])->assertOk();
        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_legacy_catalog_api_taxonomy_and_inactive_identifiers(): void
    {
        [$product, $variant] = $this->fixture();
        $this->getJson('/api/products/'.$product->slug)->assertOk()
            ->assertJsonPath('data.id', $product->id)->assertJsonPath('data.variants.0.id', $variant->id);
        $product->update(['status' => false]);
        $this->getJson('/api/products/'.$product->slug)->assertNotFound();
        $this->getJson('/api/products/qa-product-missing')->assertNotFound();

        foreach (['categories' => $product->category, 'brands' => $product->brand] as $path => $entry) {
            $this->getJson('/api/'.$path)->assertOk()->assertJsonFragment(['slug' => $entry->slug]);
            $this->getJson('/api/'.$path.'/'.$entry->slug)->assertOk()->assertJsonFragment(['slug' => $entry->slug]);
            $this->getJson('/api/'.$path.'/qa-taxonomy-missing')->assertNotFound();
            $entry->update(['status' => false]);
            $this->getJson('/api/'.$path)->assertOk()->assertJsonMissing(['slug' => $entry->slug]);
            $this->getJson('/api/'.$path.'/'.$entry->slug)->assertNotFound();
        }
    }

    public function test_legacy_wishlist_order_ownership_and_checkout_contract(): void
    {
        [$product, $variant] = $this->fixture(sale: 499999);
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->getJson('/api/wishlist')->assertUnauthorized();
        $this->actingAs($a, 'sanctum')->postJson('/api/wishlist/'.$product->id)->assertOk()->assertJsonPath('wished', true);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonPath('data.0.id', $product->id);
        $this->actingAs($b, 'sanctum')->getJson('/api/wishlist')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($a, 'sanctum')->postJson('/api/wishlist/'.$product->id)->assertOk()->assertJsonPath('wished', false);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonCount(0, 'data');

        $shipping = ['full_name' => 'Đơn QA riêng', 'email' => $a->email, 'phone' => '0912345678', 'address' => 'Địa chỉ QA'];
        $this->postJson('/api/orders', [])->assertUnprocessable()->assertJsonValidationErrors('full_name');
        $this->postJson('/api/orders', $shipping)->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->assertSame(0, $a->orders()->count());
        $cart = ['product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1];
        $this->postJson('/api/cart', $cart)->assertCreated();
        $order = $this->postJson('/api/orders', $shipping)->assertCreated()
            ->assertJsonPath('data.total_price', 529999)->assertJsonPath('data.shipping_fee', 30000);
        $id = $order->json('data.id');
        $this->getJson('/api/orders')->assertOk()->assertJsonPath('data.0.id', $id);
        $this->getJson('/api/orders/'.$id)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertSame(0, $a->cartItems()->count());
        $this->assertSame(4, $variant->fresh()->stock);
        $this->actingAs($b, 'sanctum')->getJson('/api/orders/'.$id)->assertNotFound()->assertDontSee($a->email);
        $this->actingAs($b)->get('/don-hang/'.$id)->assertNotFound()->assertDontSee($a->email);
        $this->get('/don-hang/999999999')->assertNotFound();
    }

    public function test_legacy_admin_cancellation_releases_exact_quantity_once(): void
    {
        [$product, $variant] = $this->fixture();
        $user = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        app(CartService::class)->add($user, $product->id, $variant->id, 2);
        $order = app(OrderService::class)->createFromCart($user, ['full_name' => 'QA', 'email' => $user->email,
            'phone' => '0912345678', 'address' => 'QA']);
        $this->assertSame(3, $variant->fresh()->stock);
        $url = '/admin/don-hang/'.$order->id.'/cap-nhat';
        $this->actingAs($admin)->post($url, ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame(5, $variant->fresh()->stock);
        $this->post($url, ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame(5, $variant->fresh()->stock);
    }

    public function test_legacy_dashboard_links_to_five_most_recent_orders(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $owner = User::factory()->create();
        $this->freezeTime();
        $recent = collect();
        foreach (range(1, 6) as $index) {
            $recent->prepend(Order::create(['user_id' => $owner->id, 'order_code' => 'QA-RECENT-'.$index,
                'full_name' => $owner->name, 'email' => $owner->email, 'phone' => '0912345678',
                'address' => 'QA', 'shipping_fee' => 0, 'total_price' => 500000, 'status' => 'pending', 'payment_method' => 'cod']));
        }
        $result = $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertSame($recent->take(5)->pluck('id')->all(), $result->viewData('recentOrders')->pluck('id')->all());
        foreach ($recent->take(5) as $order) {
            $result->assertSee(route('admin.orders.show', $order));
        }
        $result->assertDontSee('QA-RECENT-1');
        $this->get(route('admin.orders.show', $recent->first()))->assertOk()->assertSee('QA-RECENT-6');
    }

    public function test_legacy_artisan_inspire_prints_a_quote(): void
    {
        $exitCode = Artisan::call('inspire', ['--no-ansi' => true]);
        $this->assertSame(0, $exitCode);
        $this->assertNotSame('', trim(Artisan::output()));
    }

    private function fixture(?int $sale = null): array
    {
        $suffix = Str::lower(Str::random(10));
        $brand = Brand::create(['name' => 'QA', 'slug' => 'legacy-brand-'.$suffix, 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'legacy-cat-'.$suffix, 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id,
            'name' => 'QA giày', 'slug' => 'legacy-qa-'.$suffix, 'price' => 500000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => 'LEGACY-'.$suffix, 'stock' => 5,
            'price' => 500000, 'sale_price' => $sale, 'status' => true]);
        return [$product, $variant];
    }
}
