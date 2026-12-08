<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\SupportConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UpgradeInteractionTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_wishlist_merges_without_duplicates_and_stays_private_after_logout(): void
    {
        $user = User::factory()->create();
        $brand = Brand::create(['name' => 'QA', 'slug' => 'wishlist-brand', 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'wishlist-cat', 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id, 'name' => 'QA yêu thích', 'slug' => 'qa-wish', 'price' => 500000, 'status' => true]);
        $user->wishlists()->create(['product_id' => $product->id]);
        $this->postJson('/yeu-thich/toggle/'.$product->id)->assertOk()->assertJson(['wished' => true]);
        $this->get('/yeu-thich')->assertOk()->assertSee($product->name);
        $response = $this->post('/dang-nhap', ['email' => $user->email, 'password' => 'password']);
        $response->assertRedirect('/');
        $this->assertSame(1, $user->wishlists()->count());
        $this->post('/dang-xuat')->assertRedirect('/');
        $this->get('/yeu-thich')->assertOk()->assertDontSee($product->name);
    }

    public function test_guest_chat_is_claimed_and_only_owner_and_admin_can_read(): void
    {
        $result = $this->post('/ho-tro/chat', ['message' => '<b>Kiểm tra</b>']);
        $result->assertRedirect();
        $conversation = SupportConversation::whereNotNull('guest_key')->latest('id')->firstOrFail();
        $url = '/ho-tro/chat/'.$conversation->code;
        $this->get($url)->assertOk()->assertSee('<b>Kiểm tra</b>')->assertDontSee('<b>Kiểm tra</b>', false);
        $owner = User::factory()->create();
        $this->post('/dang-nhap', ['email' => $owner->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertSame($owner->id, $conversation->fresh()->user_id);
        $this->getJson($url.'/tin-moi')->assertOk()->assertJsonPath('messages.0.body', '<b>Kiểm tra</b>');
        $other = User::factory()->create();
        $this->actingAs($other)->getJson($url.'/tin-moi')->assertNotFound();
        $this->postJson($url, ['message' => 'Không được'])->assertNotFound();
        $admin = User::factory()->create(['is_admin' => true]);
        $adminUrl = '/admin/ho-tro/'.$conversation->code;
        $this->actingAs($admin)->post($adminUrl, ['message' => 'Đã thấy'])->assertRedirect();
        $this->post($adminUrl.'/da-doc')->assertRedirect();
        $this->post($adminUrl.'/giai-quyet')->assertRedirect();
        $this->actingAs($owner)->getJson($url.'/tin-moi')->assertOk()->assertJsonPath('resolved', true);
    }

    public function test_admin_account_protected_and_customer_lock_revokes_token_and_login(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $token = $customer->createToken('qa')->plainTextToken;
        $this->actingAs($customer)->get('/admin/nguoi-dung')->assertNotFound();
        $this->actingAs($admin)->postJson('/admin/nguoi-dung/'.$admin->id.'/khoa', ['locked' => true])->assertForbidden();
        $this->post('/admin/nguoi-dung/'.$customer->id.'/khoa', ['locked' => true])->assertRedirect();
        $this->assertNotNull($customer->fresh()->locked_at);
        $this->assertSame(0, $customer->tokens()->count());
        $this->post('/dang-xuat');
        $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'password'])->assertUnprocessable();
    }

    public function test_guest_can_remove_favorite_and_keeps_state_on_reload(): void
    {
        $brand = Brand::create(['name' => 'QA', 'slug' => 'guest-favorite-brand', 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'guest-favorite-cat', 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id,
            'name' => 'QA Giữ yêu thích', 'slug' => 'qa-guest-favorite', 'price' => 500000, 'status' => true]);
        $url = '/yeu-thich/toggle/'.$product->id;
        $this->postJson($url)->assertOk()->assertJson(['wished' => true]);
        $this->get('/yeu-thich')->assertOk()->assertSee($product->name);
        $this->get('/yeu-thich')->assertOk()->assertSee($product->name);
        $this->postJson($url)->assertOk()->assertJson(['wished' => false, 'count' => 0]);
        $this->get('/yeu-thich')->assertOk()->assertDontSee($product->name);
    }

    public function test_admin_can_filter_unread_and_open_conversations(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($a)->post('/ho-tro/chat', ['message' => 'Tin A'])->assertRedirect();
        $this->actingAs($b)->post('/ho-tro/chat', ['message' => 'Tin B'])->assertRedirect();
        $codeA = SupportConversation::where('user_id', $a->id)->value('code');
        $codeB = SupportConversation::where('user_id', $b->id)->value('code');
        $this->actingAs($admin)->get('/admin/ho-tro?status=unread')->assertOk()->assertSee($codeA)->assertSee($codeB);
        $this->post('/admin/ho-tro/'.$codeA.'/da-doc')->assertRedirect();
        $this->get('/admin/ho-tro?status=unread')->assertOk()->assertDontSee($codeA)->assertSee($codeB);
        $this->post('/admin/ho-tro/'.$codeB.'/giai-quyet')->assertRedirect();
        $this->get('/admin/ho-tro?status=open')->assertOk()->assertSee($codeA)->assertDontSee($codeB);
        $this->get('/admin/ho-tro?status=resolved&q='.$codeB)->assertOk()->assertSee($codeB)->assertDontSee($codeA);
    }

    public function test_chat_enforces_message_rate_limit(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->post('/ho-tro/chat', ['message' => 'Tin thử '.$i])->assertRedirect();
        }
        $this->postJson('/ho-tro/chat', ['message' => 'Vượt giới hạn'])->assertTooManyRequests();
        $this->assertSame(20, SupportConversation::latest('id')->firstOrFail()->messages()->count());
    }

    public function test_admin_can_filter_and_unlock_customer_account(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create(['name' => 'QA Locked Customer']);
        $customer->forceFill(['locked_at' => now()])->save();
        $this->actingAs($admin)->get('/admin/nguoi-dung?state=locked&q=Locked')->assertOk()
            ->assertSee('QA Locked Customer')->assertSee('Đã khóa');
        $this->get('/admin/nguoi-dung/'.$customer->id)->assertOk()->assertSee('Lịch sử mua hàng')->assertSee('Mở khóa tài khoản');
        $this->post('/admin/nguoi-dung/'.$customer->id.'/khoa', ['locked' => false])->assertRedirect();
        $this->assertNull($customer->fresh()->locked_at);
        $this->postJson('/api/login', ['email' => $customer->email, 'password' => 'password'])->assertOk();
    }

    public function test_chat_redacts_known_credential_shapes(): void
    {
        $this->post('/ho-tro/chat', ['message' => 'Password: fixture-value, Bearer synthetic-credential-98765'])
            ->assertRedirect();
        $conversation = SupportConversation::latest('id')->firstOrFail();
        $body = $conversation->messages()->value('body');
        $this->assertStringContainsString('[đã ẩn]', $body);
        $this->assertStringNotContainsString('fixture-value', $body);
        $this->assertStringNotContainsString('synthetic-credential-98765', $body);
    }

    public function test_ai_faq_marks_source_and_offers_handoff_for_unknown_policy(): void
    {
        config(['services.gemini.key' => null]);
        $this->postJson('/chatbot/message', ['message' => 'Cách hủy đơn?', 'support' => true])
            ->assertOk()->assertJson(['mode' => 'faq', 'handoff' => false]);
        $this->postJson('/chatbot/message', ['message' => 'Chính sách đổi trả?', 'support' => true])
            ->assertOk()->assertJson(['mode' => 'faq', 'handoff' => true]);
        $this->assertDatabaseHas('support_ai_questions', ['topic' => 'Đổi trả', 'result' => 'handoff']);
    }
}
