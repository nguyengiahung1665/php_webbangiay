<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityJournal;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpgradeGovernanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_tracking_deduplicates_refresh_excludes_bots_and_does_not_retain_query(): void
    {
        $this->freezeTime();
        $headers = ['User-Agent' => 'Mozilla/5.0 mobile'];
        $this->get('/san-pham?search=private-example', $headers)->assertOk();
        $this->get('/san-pham?search=private-example', $headers)->assertOk();
        $this->get('/', ['User-Agent' => 'Googlebot'])->assertOk();
        $this->get('/', $headers + ['DNT' => '1'])->assertOk();
        $this->assertSame(1, DB::table('visitor_sessions')->count());
        $this->assertSame(1, DB::table('visitor_page_views')->count());
        $this->assertDatabaseHas('visitor_page_views', ['path' => '/san-pham', 'user_id' => null]);
        $this->assertDatabaseHas('customer_activity', ['action' => 'catalog_filtered', 'metadata' => null]);
    }

    public function test_opt_out_and_retention_remove_expired_sample_traffic(): void
    {
        $response = $this->post('/quyen-rieng-tu', ['opt_out' => '1']);
        $response->assertRedirect('/quyen-rieng-tu')->assertCookie('visit_opt_out');
        $this->withCookie('visit_opt_out', '1')->get('/san-pham', ['User-Agent' => 'Mozilla/5.0'])->assertOk();
        $this->assertSame(0, DB::table('visitor_page_views')->count());

        $id = (string) Str::uuid();
        DB::table('visitor_sessions')->insert(['id' => $id, 'visitor_id' => (string) Str::uuid(),
            'device' => 'desktop', 'started_at' => now()->subDays(91), 'last_seen_at' => now()->subDays(91)]);
        $this->artisan('sneakershop:prune')->assertExitCode(0);
        $this->assertDatabaseMissing('visitor_sessions', ['id' => $id]);
    }

    public function test_admin_audits_price_stock_promotion_and_tier_changes(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $brand = Brand::create(['name' => 'QA', 'slug' => 'audit-brand', 'status' => true]);
        $category = Category::create(['name' => 'QA', 'slug' => 'audit-category', 'status' => true]);
        $product = Product::create(['brand_id' => $brand->id, 'category_id' => $category->id,
            'name' => 'QA giày audit', 'slug' => 'qa-audit-shoe', 'price' => 500000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => 'QA-AUDIT', 'stock' => 5, 'price' => 500000, 'status' => true]);
        $this->actingAs($admin)->post('/admin/san-pham/'.$product->id.'/sua', [
            'brand_id' => $brand->id, 'category_id' => $category->id, 'name' => $product->name,
            'price' => 600000, 'status' => true, 'variants' => [
                ['id' => $variant->id, 'sku' => $variant->sku, 'stock' => 7, 'price' => 610000, 'status' => true],
            ],
        ])->assertRedirect('/admin/san-pham');
        $this->post('/admin/khuyen-mai', ['name' => 'QA audit promotion', 'code' => 'QA-AUDIT',
            'discount_type' => 'percent', 'discount_value' => 5, 'min_order' => 0, 'audience' => 'all', 'active' => 1])->assertRedirect();
        $this->post('/admin/than-thiet', ['name' => 'QA hạng audit', 'priority' => 1, 'min_orders' => 0,
            'min_spend' => 0, 'discount_type' => 'fixed', 'discount_value' => 0, 'active' => 1])->assertRedirect();
        $audit = DB::table('audit_logs')->where('action', 'product_updated')->where('resource_id', $product->id)->firstOrFail();
        $meta = json_decode($audit->metadata, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame([500000, 600000], [(int) $meta['before']['price'], (int) $meta['after']['price']]);
        $this->assertSame([5, 7], [$meta['before']['variants'][0]['stock'], $meta['after']['variants'][0]['stock']]);
        $this->assertTrue(Str::isUuid($audit->request_id));
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'promotion_saved']);
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $admin->id, 'action' => 'tier_saved']);
    }

    public function test_audit_is_restricted_and_participates_in_the_write_transaction(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $customer = User::factory()->create();
        $this->actingAs($customer)->get('/admin/nhat-ky')->assertNotFound();
        $this->actingAs($admin)->post('/admin/nguoi-dung/'.$customer->id.'/khoa', ['locked' => true])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_locked', 'actor_id' => $admin->id, 'resource_id' => $customer->id]);
        $this->get('/admin/nhat-ky?action=account_locked')->assertOk()->assertSee('account_locked');

        DB::beginTransaction();
        app(ActivityJournal::class)->audit($admin, 'rollback_fixture', 'user', $customer->id);
        DB::rollBack();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'rollback_fixture']);
    }
}
