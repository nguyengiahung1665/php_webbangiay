<?php

namespace Tests\Feature;

use App\Models\LoyaltyTier;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MembershipProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_profile_is_private_and_the_earned_tier_controls_vip(): void
    {
        $this->get('/thong-tin')->assertRedirect('/dang-nhap');
        $customer = User::factory()->create();
        $this->actingAs($customer)->get('/thong-tin')->assertOk()->assertDontSee('membership-banner--vip', false);
        LoyaltyTier::create(['name' => 'Cấp VIP QA', 'priority' => 9901, 'min_orders' => 0, 'min_spend' => 0, 'is_vip' => true]);
        $this->get('/thong-tin')->assertOk()->assertSee($customer->email)->assertSee('Cấp VIP QA')->assertSee('membership-banner--vip', false);
    }

    public function test_avatar_is_reencoded_private_replaceable_and_removable(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $route = '/thong-tin/anh-dai-dien';
        $this->actingAs($customer)->post($route, ['avatar' => UploadedFile::fake()->image('portrait.png'), 'user_id' => $other->id])->assertRedirect();
        $path = $customer->fresh()->avatar_path;
        Storage::disk('local')->assertExists($path);
        $this->assertNull($other->fresh()->avatar_path);
        $this->get($route)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($other)->get($route)->assertNotFound();
        $this->actingAs($customer)->post($route, ['avatar' => UploadedFile::fake()->image('new.jpg')])->assertRedirect();
        $this->assertNotSame($path, $customer->fresh()->avatar_path);
        $this->delete($route)->assertRedirect();
        $this->get($route)->assertNotFound();
    }

    public function test_avatar_rejects_invalid_content_and_size(): void
    {
        $this->actingAs(User::factory()->create());
        $this->postJson('/thong-tin/anh-dai-dien', ['avatar' => UploadedFile::fake()->createWithContent('wrong.png', '<svg/>')])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        $this->postJson('/thong-tin/anh-dai-dien', ['avatar' => UploadedFile::fake()->image('large.jpg')->size(3073)])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_profile_counts_owned_orders_and_only_eligible_spending(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        foreach ([[$customer, 'completed'], [$customer, 'cancelled'], [$customer, 'processing'], [$other, 'completed']] as [$owner, $status]) {
            $order = $owner->orders()->create([
                'order_code' => fake()->unique()->uuid(), 'full_name' => $owner->name, 'email' => $owner->email,
                'phone' => '0912345678', 'address' => 'Địa chỉ QA', 'status' => $status,
                'total_price' => 850000, 'shipping_fee' => 30000, 'payment_method' => Order::COD,
            ]);
            if ($status === 'completed') {
                $order->forceFill(['completed_at' => now(), 'shop_delivered_at' => now(), 'customer_received_at' => now()])->save();
                DB::table('loyalty_ledger')->insert([
                    'user_id' => $owner->id, 'order_id' => $order->id, 'event_key' => "order:{$order->id}:completed",
                    'event_type' => 'completion', 'orders_delta' => 1, 'spend_delta' => 820000, 'created_at' => now(),
                ]);
            }
        }

        $this->actingAs($customer)->get('/thong-tin')->assertOk()
            ->assertViewHas('completed', 1)->assertViewHas('processing', 1)
            ->assertViewHas('stats', fn ($stats) => (int) $stats->spend === 820000)
            ->assertDontSee($other->email);
    }
}
