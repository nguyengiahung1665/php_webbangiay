<?php

namespace Tests\Feature;

use App\Events\NewOrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\CacheService;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AcceptanceValidationTest extends TestCase
{
    use DatabaseTransactions;

    private function fixture(): array
    {
        Mail::fake();
        Event::fake([NewOrderPlaced::class, OrderStatusUpdated::class]);
        $category = Category::create(['name' => 'QA', 'slug' => uniqid('cat'), 'status' => true]);
        $brand = Brand::create(['name' => 'QA', 'slug' => uniqid('brand'), 'status' => true]);
        $product = Product::create(['name' => 'QA original', 'slug' => uniqid('prod'), 'category_id' => $category->id, 'brand_id' => $brand->id, 'price' => 900000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => uniqid('QA'), 'price' => 700000, 'sale_price' => 499999, 'size' => '42', 'color_name' => 'Black', 'stock' => 5, 'status' => true]);

        return [$product, $variant];
    }

    public function test_tc_ap_005_duplicate_sku_and_negative_fractional_stock_are_atomic(): void
    {
        [$product,$variant] = $this->fixture();
        [, $foreign] = $this->fixture();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['duplicate', 'foreign-sku', 'negative', 'fractional'] as $scenario) {
            $row = ['id' => $variant->id, 'sku' => $variant->sku, 'price' => 10, 'stock' => 3];
            $rows = [$row];
            if ($scenario === 'duplicate') {
                $rows[] = array_merge($row, ['id' => null]);
            }
            if ($scenario === 'foreign-sku') {
                $rows[0]['sku'] = $foreign->sku;
            }
            if ($scenario === 'negative') {
                $rows[0]['stock'] = -1;
            }
            if ($scenario === 'fractional') {
                $rows[0]['stock'] = 1.5;
            }
            $data = ['name' => 'REJECTED', 'category_id' => $product->category_id, 'brand_id' => $product->brand_id, 'price' => 10, 'variants' => $rows];
            $this->post('/admin/san-pham/'.$product->id.'/sua', $data)->assertSessionHasErrors();
            $this->assertSame('QA original', $product->fresh()->name);
            $this->assertSame(5, $variant->fresh()->stock);
            $this->assertSame(700000, $variant->fresh()->price);
        }
    }

    public function test_tc_ap_007_failed_gallery_insert_cleans_new_files_and_keeps_old_files(): void
    {
        Storage::fake('public');
        [$product,$variant] = $this->fixture();
        Storage::disk('public')->put('products/old.png', 'old');
        $product->update(['thumbnail' => 'products/old.png']);
        ProductImage::creating(fn () => throw new \RuntimeException('QA induced insert failure'));
        try {
            $this->actingAs(User::factory()->create(['is_admin' => true]))->post('/admin/san-pham/'.$product->id.'/sua', [
                'name' => 'REJECTED', 'category_id' => $product->category_id, 'brand_id' => $product->brand_id, 'price' => 10,
                'thumbnail' => UploadedFile::fake()->image('new.png'), 'images' => [UploadedFile::fake()->image('gallery.png')],
            ])->assertServerError();
            $this->assertSame('QA original', $product->fresh()->name);
            $this->assertSame('products/old.png', $product->fresh()->thumbnail);
            $this->assertSame(['products/old.png'], Storage::disk('public')->allFiles('products'));
        } finally {
            ProductImage::flushEventListeners();
        }
    }

    public function test_tc_acart_003_put_and_delete_return_404_for_another_customer(): void
    {
        [$product,$variant] = $this->fixture();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $item = CartItem::create(['user_id' => $a->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
        $this->actingAs($b, 'sanctum')->putJson('/api/cart/'.$item->id, ['quantity' => 2])->assertNotFound();
        $this->putJson('/api/cart/'.$item->id, ['quantity' => 0])->assertNotFound();
        $this->deleteJson('/api/cart/'.$item->id)->assertNotFound();
        $this->actingAs($a, 'sanctum')->getJson('/api/cart')->assertOk()->assertJsonPath('data.0.id', $item->id);
        $this->assertSame(1, $item->fresh()->quantity);
        $this->putJson('/api/cart/'.$item->id, ['quantity' => 0])->assertUnprocessable();
    }

    public function test_tc_rev_002_003_cancelled_purchase_is_currently_eligible_and_duplicate_rejected(): void
    {
        [$product,$variant] = $this->fixture();
        $user = User::factory()->create();
        $this->actingAs($user)->post('/san-pham/'.$product->slug.'/danh-gia', ['rating' => 5])->assertSessionHas('error');
        $this->assertSame(0, $user->reviews()->count());
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
        $order = app(OrderService::class)->createFromCart($user, ['full_name' => 'QA', 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA']);
        $order->update(['status' => 'cancelled']);
        $url = '/san-pham/'.$product->slug;
        $this->get($url)->assertOk()->assertSee('0 đánh giá');
        $this->from($url)->post($url.'/danh-gia', ['rating' => 5, 'comment' => 'Giày vừa chân'])->assertSessionHas('success');
        $page = $this->get($url)->assertOk()->assertSee('Giày vừa chân');
        $this->assertEquals(5, $page->viewData('product')->avg_rating);
        $this->post('/san-pham/'.$product->slug.'/danh-gia', ['rating' => 4])->assertSessionHas('error');
        $this->assertSame(1, $user->reviews()->count());
    }

    public function test_tc_ar_001_api_review_appears_in_warmed_product_detail(): void
    {
        [$product, $variant] = $this->fixture();
        $user = User::factory()->create();
        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
        app(OrderService::class)->createFromCart($user, ['full_name' => 'QA', 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA']);
        $url = '/san-pham/'.$product->slug;
        $this->get($url)->assertOk()->assertSee('0 đánh giá');
        $this->get('/san-pham')->assertOk();
        $product->update(['featured' => true]);
        $this->assertEquals(0, $this->get('/')->viewData('featuredProducts')->firstWhere('id', $product->id)->avg_rating);

        $this->actingAs($user, 'sanctum')->postJson('/api/products/'.$product->slug.'/reviews', ['rating' => 5, 'comment' => 'Giày vừa'])
            ->assertCreated()->assertJsonPath('data.rating', 5)->assertJsonPath('data.comment', 'Giày vừa');

        $page = $this->get($url)->assertOk()->assertSee('Giày vừa');
        $this->assertEquals(5, $page->viewData('product')->avg_rating);
        $this->assertEquals(5, $this->get('/san-pham')->viewData('products')->firstWhere('id', $product->id)->avg_rating);
        $this->assertEquals(5, $this->get('/')->viewData('featuredProducts')->firstWhere('id', $product->id)->avg_rating);
    }

    public function test_tc_bot_004_005_local_faq_is_rate_limited_without_gemini(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/chatbot/message', ['message' => 'Xem đơn của tôi'])->assertOk()
                ->assertJsonPath('mode', 'faq')->assertJsonPath('handoff', false);
        }
        $this->postJson('/chatbot/message', ['message' => 'Xem đơn của tôi'])->assertTooManyRequests();
    }

    public function test_tc_cli_003_repeated_force_preserves_ids_prices_stock_retired_rows_and_references(): void
    {
        [$product,$variant] = $this->fixture();
        $product->sizes()->create(['size' => '42', 'stock' => 99]);
        $product->colors()->create(['color_name' => 'Black', 'color_code' => '#000000', 'stock' => 99]);
        $retired = $product->variants()->create(['sku' => uniqid('retired'), 'size' => '41', 'color_name' => 'Black', 'price' => 123, 'stock' => 2, 'status' => false]);
        $retired->delete();
        $user = User::factory()->create();
        $item = CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'product_variant_id' => $variant->id, 'quantity' => 1]);
        $order = $user->orders()->create(['order_code' => uniqid('QA-CLI-'), 'full_name' => 'QA', 'email' => $user->email, 'phone' => '0912345678', 'address' => 'QA', 'shipping_fee' => 0, 'total_price' => 499999, 'status' => 'pending', 'payment_method' => 'cod']);
        $line = $order->items()->create(['product_id' => $product->id, 'product_variant_id' => $variant->id, 'variant_sku' => $variant->sku, 'product_name' => $product->name, 'product_price' => 499999, 'quantity' => 1]);
        // Save a complete fixture backup before exercising the command.
        $snapshot = DB::table('product_variants')->where('product_id', $product->id)->orderBy('id')->get()->toJson();
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('products:generate-variants', ['--product' => $product->id, '--force' => true])->assertExitCode(0);
            $this->assertSame($snapshot, DB::table('product_variants')->where('product_id', $product->id)->orderBy('id')->get()->toJson());
            $this->assertSame($variant->id, $item->fresh()->product_variant_id);
            $this->assertSame($variant->id, $line->fresh()->product_variant_id);
            $this->assertSame($variant->sku, $line->fresh()->variant_sku);
        }
    }

    public function test_tc_cli_003_force_regenerates_the_unreferenced_legacy_fixture_in_place(): void
    {
        [$product, $variant] = $this->fixture();
        $product->sizes()->create(['size' => '42', 'stock' => 8]);
        $product->colors()->create(['color_name' => 'Black', 'color_code' => '#111111', 'stock' => 6]);
        $product->colors()->create(['color_name' => 'White', 'color_code' => '#EEEEEE', 'stock' => 2]);
        $snapshot = $variant->fresh()->getAttributes();

        $this->artisan('products:generate-variants', ['--product' => $product->id, '--force' => true])
            ->expectsOutputToContain('thêm 1, cập nhật 1 biến thể')->assertSuccessful();

        $this->assertNotSame((int) $snapshot['stock'], $variant->fresh()->stock);
        $this->assertDatabaseHas('product_variants', [
            'id' => $variant->id, 'sku' => $variant->sku, 'size' => '42', 'color_name' => 'Black',
            'color_code' => '#111111', 'stock' => 6, 'price' => $product->price, 'sale_price' => $product->sale_price,
        ]);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'size' => '42', 'color_name' => 'White', 'stock' => 2]);
        $this->assertSame(2, $product->variants()->count());
    }

    public function test_tc_cli_003_rolls_back_the_product_and_reports_an_insert_error(): void
    {
        [$product, $variant] = $this->fixture();
        $product->sizes()->create(['size' => '42', 'stock' => 8]);
        $product->colors()->create(['color_name' => 'Black', 'stock' => 6]);
        $product->colors()->create(['color_name' => 'White', 'stock' => 2]);
        $snapshot = $variant->fresh()->getAttributes();
        Exceptions::fake();
        ProductVariant::creating(function (ProductVariant $candidate): void {
            if ($candidate->color_name === 'White') {
                throw new \RuntimeException('QA simulated variant insert failure');
            }
        });

        try {
            $this->artisan('products:generate-variants', ['--product' => $product->id, '--force' => true])
                ->expectsOutputToContain('đã được hoàn tác')->assertFailed();
            Exceptions::assertReported(fn (\RuntimeException $exception) => $exception->getMessage() === 'QA simulated variant insert failure');
            $this->assertSame($snapshot, $variant->fresh()->getAttributes());
            $this->assertSame(1, $product->variants()->count());
        } finally {
            ProductVariant::flushEventListeners();
        }
    }

    public function test_tc_pdp_001_database_cache_can_read_variant_models_on_second_request(): void
    {
        [$product] = $this->fixture();
        config(['cache.default' => 'database']);
        Cache::forget(CacheService::productDetailKey($product->slug));
        $this->get('/san-pham/'.$product->slug)->assertOk();
        $this->get('/san-pham/'.$product->slug)->assertOk()->assertSee('data-size="42"', false);
    }

    public function test_tc_cli_001_002_generation_and_skip_preserve_the_full_variant_state(): void
    {
        [$template] = $this->fixture();
        $product = Product::create(['name' => 'QA legacy', 'slug' => uniqid('legacy'), 'category_id' => $template->category_id, 'brand_id' => $template->brand_id, 'price' => 800000, 'status' => true]);
        foreach (['41', '42'] as $size) {
            $product->sizes()->create(['size' => $size, 'stock' => 3]);
        }
        foreach (['Black', 'White'] as $color) {
            $product->colors()->create(['color_name' => $color, 'stock' => 4]);
        }
        $this->artisan('products:generate-variants', ['--product' => $product->id])->assertExitCode(0);
        $variants = $product->variants()->orderBy('id')->get();
        $this->assertCount(4, $variants);
        $this->assertCount(4, $variants->pluck('sku')->unique());
        $this->assertSame([3], $variants->pluck('stock')->unique()->values()->all());
        $this->assertSame([800000], $variants->pluck('price')->unique()->values()->all());
        $snapshot = $variants->toJson();
        $this->artisan('products:generate-variants', ['--product' => $product->id])->assertExitCode(0);
        $this->assertSame($snapshot, $product->variants()->orderBy('id')->get()->toJson());
        $empty = Product::create(['name' => 'QA empty legacy', 'slug' => uniqid('legacy'), 'category_id' => $template->category_id, 'brand_id' => $template->brand_id, 'price' => 800000, 'status' => true]);
        $this->artisan('products:generate-variants', ['--product' => $empty->id])->assertExitCode(0);
        $this->assertSame(0, $empty->variants()->count());
    }

    public function test_tc_ap_008_010_remove_all_variants_and_explicit_hidden_status(): void
    {
        [$product,$variant] = $this->fixture();
        $admin = User::factory()->create(['is_admin' => true]);
        $data = ['name' => $product->name, 'category_id' => $product->category_id, 'brand_id' => $product->brand_id, 'price' => 900000, 'status' => 0, 'featured' => 1, 'variants_present' => 1];
        $this->actingAs($admin)->post('/admin/san-pham/'.$product->id.'/sua', $data)->assertRedirect('/admin/san-pham');
        $this->assertFalse($product->fresh()->status);
        $this->assertTrue($product->fresh()->featured);
        $this->assertFalse($variant->fresh()->status);
        $this->get('/san-pham/'.$product->slug)->assertNotFound();
        $this->assertDatabaseHas('product_variants',['id' => $variant->id]);
    }
}
