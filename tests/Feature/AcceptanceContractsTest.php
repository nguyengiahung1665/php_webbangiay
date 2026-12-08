<?php

namespace Tests\Feature;

use App\Events\NewOrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AcceptanceContractsTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        Mail::fake();
        Event::fake([NewOrderPlaced::class, OrderStatusUpdated::class]);
        $category = Category::create(['name' => 'Contract category', 'slug' => uniqid('cat'), 'status' => true]);
        $brand = Brand::create(['name' => 'Contract brand', 'slug' => uniqid('brand'), 'status' => true]);
        $product = Product::create(['name' => 'Contract shoe', 'slug' => uniqid('shoe'), 'category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 800000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => uniqid('SKU'), 'size' => '42', 'color_name' => 'Black', 'price' => 500000, 'stock' => 5, 'status' => true]);

        return [$product, $variant];
    }

    public function test_tc_aa_001_002_003_004_005_real_token_lifecycle_and_profile(): void
    {
        $email = uniqid('qa').'@example.com';
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->withToken('invalid-qa-token')->getJson('/api/profile')->assertUnauthorized();
        $registration = $this->postJson('/api/register', ['name' => 'QA API', 'email' => $email, 'password' => 'old-pass', 'password_confirmation' => 'old-pass'])->assertCreated()->assertJsonStructure(['token', 'user']);
        $this->postJson('/api/login', ['email' => $email, 'password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('email');
        $login = $this->postJson('/api/login', ['email' => $email, 'password' => 'old-pass'])->assertOk()->assertJsonStructure(['token']);
        Auth::forgetGuards();
        $this->withToken($login->json('token'))->putJson('/api/profile', ['name' => 'QA changed', 'phone' => '0912345678', 'address' => 'QA address'])->assertOk()->assertJsonPath('data.name', 'QA changed');
        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.address', 'QA address');
        $this->putJson('/api/profile/password', ['current_password' => 'wrong', 'new_password' => 'new-pass', 'new_password_confirmation' => 'new-pass'])->assertUnprocessable();
        $this->putJson('/api/profile/password', ['current_password' => 'old-pass', 'new_password' => 'new-pass', 'new_password_confirmation' => 'new-pass'])->assertOk();
        $this->assertTrue(Hash::check('new-pass', User::where('email', $email)->firstOrFail()->password));
        $this->postJson('/api/logout')->assertOk();
        Auth::forgetGuards();
        $this->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_tc_acat_001_004_public_catalog_and_hidden_slug(): void
    {
        [$p,$v] = $this->fixture();
        $this->getJson('/api/products?search=Contract+shoe&size=42&color=Black')->assertOk()->assertJsonPath('data.0.id', $p->id);
        $this->getJson('/api/products/'.$p->slug)->assertOk()->assertJsonPath('data.variants.0.sku', $v->sku);
        $this->getJson('/api/categories')->assertOk()->assertJsonFragment(['slug' => $p->category->slug]);
        $this->getJson('/api/categories/'.$p->category->slug)->assertOk();
        $this->getJson('/api/brands')->assertOk()->assertJsonFragment(['slug' => $p->brand->slug]);
        $this->getJson('/api/brands/'.$p->brand->slug)->assertOk();
        $p->update(['status' => false]);
        $this->getJson('/api/products/'.$p->slug)->assertNotFound();
        $this->get('/san-pham/'.$p->slug)->assertNotFound();
        $this->getJson('/api/products/qa-does-not-exist')->assertNotFound();
    }

    public function test_tc_acart_001_002_aw_001_002_order_ownership_and_empty_cart(): void
    {
        [$p,$v] = $this->fixture();
        [$other,$foreign] = $this->fixture();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->actingAs($a, 'sanctum')->postJson('/api/cart', ['product_id' => $p->id, 'product_variant_id' => $foreign->id, 'quantity' => 1])->assertUnprocessable();
        $this->postJson('/api/cart', ['product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 6])->assertUnprocessable();
        $cart = $this->postJson('/api/cart', ['product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 1])->assertCreated();
        $this->getJson('/api/cart')->assertOk()->assertJsonPath('meta.subtotal', 500000);
        $this->putJson('/api/cart/'.$cart->json('data.id'), ['quantity' => 2])->assertOk()->assertJsonPath('data.quantity', 2);
        $this->postJson('/api/wishlist/'.$p->id)->assertOk()->assertJsonPath('wished', true);
        $this->getJson('/api/wishlist')->assertOk()->assertJsonPath('data.0.id', $p->id);
        $this->actingAs($b, 'sanctum')->getJson('/api/wishlist')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($a, 'sanctum')->postJson('/api/wishlist/'.$p->id)->assertOk()->assertJsonPath('wished', false);
        $order = $this->postJson('/api/orders', ['full_name' => 'QA', 'email' => $a->email, 'phone' => '0912345678', 'address' => 'QA'])->assertCreated();
        $id = $order->json('data.id');
        $this->getJson('/api/orders')->assertOk()->assertJsonFragment(['id' => $id]);
        $this->getJson('/api/orders/'.$id)->assertOk();
        $this->postJson('/api/orders', [])->assertUnprocessable()->assertJsonValidationErrors('full_name');
        $this->postJson('/api/orders', ['full_name' => 'QA', 'email' => $a->email, 'phone' => '0912345678', 'address' => 'QA'])->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->actingAs($b, 'sanctum')->getJson('/api/orders/'.$id)->assertNotFound();
        $this->actingAs($b)->get('/don-hang/'.$id)->assertNotFound();
        $this->get('/dat-hang/thanh-cong/'.$id)->assertNotFound();
        $this->get('/don-hang/999999999')->assertNotFound();
        $this->actingAs($a, 'sanctum');
        $new = $this->postJson('/api/cart', ['product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 1])->assertCreated();
        $this->deleteJson('/api/cart/'.$new->json('data.id'))->assertOk()->assertJsonPath('data', null);
    }

    public function test_tc_ar_001_002_rev_004_rating_and_comment_boundaries(): void
    {
        [$p,$v] = $this->fixture();
        $a = User::factory()->create();
        $this->actingAs($a, 'sanctum')->postJson('/api/products/'.$p->slug.'/reviews', ['rating' => 5])->assertForbidden();
        CartItem::create(['user_id' => $a->id, 'product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 1]);
        app(OrderService::class)->createFromCart($a, ['full_name' => 'QA', 'email' => $a->email, 'phone' => '0912345678', 'address' => 'QA']);
        foreach ([0, 6] as $rating) {
            $this->postJson('/api/products/'.$p->slug.'/reviews', ['rating' => $rating])->assertUnprocessable()->assertJsonValidationErrors('rating');
        }
        $this->postJson('/api/products/'.$p->slug.'/reviews', ['rating' => 5, 'comment' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->postJson('/api/products/'.$p->slug.'/reviews', ['rating' => 5, 'comment' => str_repeat('a', 500)])->assertCreated()->assertJsonPath('data.rating', 5);
        $this->postJson('/api/products/'.$p->slug.'/reviews', ['rating' => 5])->assertUnprocessable();
        $this->assertSame(1, $a->reviews()->count());
    }

    public function test_tc_ao_003_005_007_and_admin_acl(): void
    {
        [$p,$v] = $this->fixture();
        $a = User::factory()->create();
        $this->actingAs($a)->get('/admin')->assertNotFound();
        CartItem::create(['user_id' => $a->id, 'product_id' => $p->id, 'product_variant_id' => $v->id, 'quantity' => 2]);
        $order = app(OrderService::class)->createFromCart($a, ['full_name' => 'QA', 'email' => $a->email, 'phone' => '0912345678', 'address' => 'QA']);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $url = '/admin/don-hang/'.$order->id.'/cap-nhat';
        $this->postJson($url, ['status' => 'processing'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertSame('pending', $order->fresh()->status);
        foreach (['confirmed', 'processing', 'cancelled'] as $status) {
            $this->post($url, ['status' => $status])->assertRedirect();
            $this->assertSame($status, $order->fresh()->status);
            $this->assertSame($status === 'cancelled' ? 5 : 3, $v->fresh()->stock);
        }
        foreach (['pending', 'processing', 'completed'] as $status) {
            $this->postJson($url, ['status' => $status])->assertUnprocessable()->assertJsonValidationErrors('status');
            $this->assertSame('cancelled', $order->fresh()->status);
            $this->assertSame(5, $v->fresh()->stock);
        }
        $this->patchJson($url, ['status' => 'pending'])->assertMethodNotAllowed();
        $this->post($url, ['status' => 'invalid'])->assertSessionHasErrors('status');
        $this->post('/admin/don-hang/999999999/cap-nhat', ['status' => 'processing'])->assertNotFound();
        $this->assertSame(5, $v->fresh()->stock);
    }

    public function test_tc_reg_003_004_reset_003_004_and_password_change(): void
    {
        $a = User::factory()->create(['password' => 'old-pass']);
        $this->post('/dang-ky', ['name' => 'QA', 'email' => $a->email, 'password' => '123456', 'password_confirmation' => '123456'])->assertSessionHasErrors('email');
        $this->post('/dang-ky', ['name' => 'QA', 'email' => 'boundary@qa.example', 'password' => '12345', 'password_confirmation' => '12345'])->assertSessionHasErrors('password');
        $this->post('/dang-ky', ['name' => 'QA', 'email' => 'boundary@qa.example', 'password' => '123456', 'password_confirmation' => 'different'])->assertSessionHasErrors('password');
        $this->post('/quen-mat-khau', ['email' => 'not-email'])->assertSessionHasErrors('email');
        $this->post('/dat-lai-mat-khau', ['email' => $a->email, 'token' => 'fake', 'password' => 'new-pass', 'password_confirmation' => 'new-pass'])->assertSessionHasErrors('email');
        $token = Password::createToken($a);
        $this->post('/dat-lai-mat-khau', ['email' => $a->email, 'token' => $token, 'password' => 'new-pass', 'password_confirmation' => 'new-pass'])->assertRedirect('/');
        $this->assertTrue(Hash::check('new-pass', $a->fresh()->password));
        Auth::logout();
        $this->post('/dat-lai-mat-khau', ['email' => $a->email, 'token' => $token, 'password' => 'next-pass', 'password_confirmation' => 'next-pass'])->assertSessionHasErrors('email');
        $this->actingAs($a->fresh())->post('/thong-tin/doi-mat-khau', ['current_password' => 'bad', 'new_password' => 'changed-pass', 'new_password_confirmation' => 'changed-pass'])->assertSessionHasErrors('current_password');
        $this->post('/thong-tin/doi-mat-khau', ['current_password' => 'new-pass', 'new_password' => 'changed-pass', 'new_password_confirmation' => 'bad'])->assertSessionHasErrors('new_password');
        $this->post('/thong-tin/doi-mat-khau',['current_password' => 'new-pass', 'new_password' => 'changed-pass', 'new_password_confirmation' => 'changed-pass'])->assertSessionHas('success');
        $this->assertTrue(Hash::check('changed-pass',$a->fresh()->password));
    }
}
