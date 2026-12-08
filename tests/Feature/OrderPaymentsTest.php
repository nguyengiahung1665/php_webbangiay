<?php

namespace Tests\Feature;

use App\Models\BankTransferSetting;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\OrderStatusService;
use App\Services\PaymentQr;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderPaymentsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_legacy_orders_without_payment_rows_remain_visible_after_the_payment_migration(): void
    {
        $buyer = User::factory()->create();
        $shipping = $this->shipping($buyer);
        $cod = $buyer->orders()->create($shipping + [
            'order_code' => 'QA-LEGACY-COD', 'total_price' => 500000, 'payment_method' => Order::COD,
        ]);
        $bank = $buyer->orders()->create($shipping + [
            'order_code' => 'QA-LEGACY-TRANSFER', 'total_price' => 600000, 'payment_method' => Order::BANK_TRANSFER,
        ]);
        $legacyLabel = 'Đơn cũ chưa có dữ liệu thanh toán';

        $this->actingAs($buyer)->get(route('checkout.success', $cod))->assertOk()
            ->assertSee('Thanh toán khi nhận hàng (COD)')->assertSee($legacyLabel)->assertDontSee('Chờ thu COD');
        $this->get(route('checkout.success', $bank))->assertRedirect(route('orders.show', $bank));
        $this->get(route('orders.show', $bank))->assertOk()->assertSee($legacyLabel)
            ->assertSee('liên hệ cửa hàng')->assertDontSee('Mở trang thanh toán chuyển khoản');
        $this->get(route('orders.show', $cod))->assertOk()->assertSee($legacyLabel);
        $this->get(route('orders.transfer.show', $bank))->assertNotFound();
        $this->get(route('orders.index'))->assertOk()->assertSee($cod->order_code)->assertSee($bank->order_code);
        $this->get('/dat-hang/thanh-cong/khong-hop-le')->assertNotFound();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk()->assertSee($legacyLabel);
        foreach ([$cod, $bank] as $order) {
            $this->get(route('admin.orders.show', $order))->assertOk()
                ->assertSee($legacyLabel)->assertDontSee('Xác nhận đã nhận tiền');
            $this->assertDatabaseMissing('order_payments', ['order_id' => $order->id]);
        }
    }

    public function test_bank_checkout_uses_final_quote_and_snapshots_encrypted_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->post('/admin/thanh-toan', [
            'enabled' => '1', 'bank_name' => 'Ngân hàng QA', 'account_name' => 'Chủ TK QA',
            'account_number' => '00001234', 'hold_minutes' => 45, 'vietqr_bin' => '970415',
        ])->assertRedirect();
        $this->assertNotSame('00001234', DB::table('bank_transfer_settings')->where('id', 1)->value('account_number'));

        Promotion::create(['name' => 'Giảm QA', 'code' => 'QA-TIEN', 'active' => true, 'discount_type' => 'fixed',
            'discount_value' => 50000, 'min_order' => 0, 'audience' => 'all']);
        [$buyer, $variant] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER, 'QA-TIEN');
        $payment = $order->payment;
        $this->assertSame(380000, $order->total_price);
        $this->assertSame($order->total_price, $payment->expected_amount);
        $this->assertMatchesRegularExpression('/^SNK[A-F0-9]{16}$/', $payment->reference);
        $this->assertSame('awaiting_transfer', $payment->status);
        $this->assertSame(4, $variant->fresh()->stock);
        BankTransferSetting::find(1)->update(['account_number' => '99999999', 'vietqr_bin' => '970436']);
        $payload = app(PaymentQr::class)->payload($payment);
        $this->assertStringContainsString('0006970415010800001234', $payload);
        $this->assertStringContainsString('5406380000', $payload);
        $this->assertStringContainsString($payment->reference, $payload);
        $this->actingAs($buyer)->get(route('checkout.success', $order))->assertRedirect(route('orders.transfer.show', $order));
        $this->get(route('orders.transfer.show', $order))->assertOk()
            ->assertSee('00001234')->assertDontSee('99999999')->assertSee('380.000')
            ->assertSee('data:image/png;base64,')->assertDontSee('img.vietqr.io');
        $this->actingAs(User::factory()->create())->get('/dat-hang/thanh-cong/'.$order->id)->assertNotFound();
    }

    public function test_checkout_routes_to_dynamic_qr_and_ignores_client_price_reference_and_status(): void
    {
        $this->enableBank();
        BankTransferSetting::find(1)->update(['vietqr_bin' => '970415']);
        [$first] = $this->cart();
        $payload = $this->shipping($first) + ['payment_method' => 'bank_transfer', 'checkout_key' => (string) Str::uuid(),
            'total_price' => 1, 'reference' => 'CLIENT', 'payment_status' => 'paid'];
        $response = $this->actingAs($first)->post('/dat-hang', $payload);
        $order = $first->orders()->sole();
        $response->assertRedirect(route('orders.transfer.show', $order));
        $this->post('/dat-hang', $payload)->assertRedirect(route('orders.transfer.show', $order));
        $this->assertSame(1, $first->orders()->count());
        $this->assertSame(430000, $order->payment->expected_amount);
        $this->assertSame('awaiting_transfer', $order->payment->status);
        [$second] = $this->cart();
        $other = $this->place($second, Order::BANK_TRANSFER);
        $this->assertNotSame($order->payment->reference, $other->payment->reference);
        $this->assertNotSame(app(PaymentQr::class)->image($order->payment), app(PaymentQr::class)->image($other->payment));
        BankTransferSetting::find(1)->update(['vietqr_bin' => null]);
        [$manualBuyer] = $this->cart();
        $manual = $this->place($manualBuyer, Order::BANK_TRANSFER);
        $this->actingAs($manualBuyer)->get(route('orders.transfer.show', $manual))->assertOk()
            ->assertSee('Chuyển khoản thủ công')->assertSee('00001234')->assertDontSee('data:image/png;base64,');
    }

    public function test_normal_receipt_formats_are_private_and_require_admin_confirmation(): void
    {
        $this->enableBank();
        Storage::fake('local');
        [$buyer] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER);
        $url = route('orders.transfer.receipts.store', $order);
        $amount = $order->payment->expected_amount;
        $reference = strtolower(implode(' ', str_split($order->payment->reference, 4)));
        $formattedAmounts = ['jpg' => '430.000đ', 'png' => '430,000', 'webp' => '430000 VND'];
        $receiptTime = now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i');

        $this->actingAs($buyer);
        foreach ($formattedAmounts as $extension => $formatted) {
            Process::fake(fn () => Process::result("Số tiền giao dịch:\r\n{$formatted}\r\nNội dung chuyển khoản: {$reference}\r\nMã giao dịch: QA123456\r\nTài khoản nhận: 00001234\r\nNgân hàng nhận: Ngân hàng QA\r\nThời gian: {$receiptTime}"));
            $image = UploadedFile::fake()->image('bien-lai.'.$extension, strlen($formatted) + strlen($extension) * 2, 40);
            $this->post($url, ['receipt' => $image, 'payment_status' => 'paid'])
                ->assertRedirect(route('orders.transfer.show', $order));
            $receipt = $order->payment->latestReceipt()->firstOrFail();
            $this->assertSame('matched', $receipt->result);
            $this->assertSame($amount, $receipt->ocr_amount);
            $this->assertTrue($receipt->ocr_recipient_matches);
            $this->assertTrue($receipt->ocr_bank_matches);
            $this->assertSame($receiptTime, $receipt->ocr_observed_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i'));
            Storage::disk('local')->assertExists($receipt->path);
            $this->get(route('orders.transfer.receipts.show', [$order, $receipt]))
                ->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->assertSame('awaiting_verification', $order->payment()->value('status'));
        $this->get(route('checkout.success', $order))->assertRedirect(route('orders.transfer.show', $order));
        $this->get(route('orders.transfer.status', $order))->assertJsonPath('success_url', null);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('admin.payments.transfers'))->assertOk()->assertSee($order->payment->reference);
        $this->get(route('admin.payments.receipts.show', [$order, $receipt]))->assertOk();
        $verify = route('admin.payments.verify', $order);
        $payload = ['amount' => $amount, 'reference' => $order->payment->reference, 'transaction' => 'RECEIVED-QA-01', 'verified' => 1];
        $this->post($verify, $payload)->assertRedirect();
        $this->post($verify, $payload)->assertRedirect();
        $this->assertSame(1, $order->events()->where('action', 'payment_verified')->count());
        $this->assertSame('pending', $order->fresh()->status);
        $this->actingAs($buyer)->get(route('orders.transfer.status', $order))
            ->assertJsonPath('success_url', route('checkout.success', $order, absolute: false));
        $this->get(route('orders.transfer.show', $order))->assertRedirect(route('checkout.success', $order));
        $this->get(route('checkout.success', $order))->assertOk()->assertSee('Đã thanh toán')->assertSee($order->order_code);
    }

    public function test_wrong_or_unreadable_receipt_stays_unpaid_and_admin_can_reject(): void
    {
        $this->enableBank();
        Storage::fake('local');
        [$buyer] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER);
        config(['payment.receipt_demo_auto_approve' => true, 'payment.receipt_demo_database' => $order->getConnection()->getDatabaseName()]);
        $url = route('orders.transfer.receipts.store', $order);
        $reference = $order->payment->reference;
        $states = [
            ['Số tiền: 1.850.000đ'."\nNội dung: $reference", 'amount_mismatch'],
            ["Số tiền: 430000 VND\nNội dung: {$reference}A", 'reference_mismatch'],
            ['', 'unreadable'],
        ];
        $this->actingAs($buyer);
        foreach ($states as $index => [$ocr, $expected]) {
            Process::fake(fn () => Process::result($ocr, exitCode: $ocr === '' ? 1 : 0));
            $this->post($url, ['receipt' => UploadedFile::fake()->image('receipt.png', 60+$index, 40)])
                ->assertRedirect(route('orders.transfer.show', $order));
            $this->assertSame($expected, $order->payment->latestReceipt()->value('result'));
            $this->assertSame('awaiting_transfer', $order->payment()->value('status'));
        }

        $image = UploadedFile::fake()->image('receipt.png', 62, 40);
        $this->post($url, ['receipt' => $image, 'manual_review' => '1'])->assertRedirect(route('orders.transfer.show', $order));
        $receipt = $order->payment->latestReceipt()->firstOrFail();
        $this->assertTrue($receipt->manual_review);
        $this->assertSame('awaiting_verification', $order->payment()->value('status'));

        $admin = User::factory()->create(['is_admin' => true]);
        $reject = route('admin.payments.receipts.reject', [$order, $receipt]);
        $this->postJson($reject)->assertNotFound();
        $this->actingAs($admin)->post($reject)->assertRedirect();
        $this->post($reject)->assertRedirect();
        $this->assertSame('awaiting_transfer', $order->payment()->value('status'));
        $this->assertSame($admin->id, $receipt->fresh()->rejected_by);
        $this->assertSame(1, $order->events()->where('action', 'payment_receipt_rejected')->count());
    }

    public function test_demo_auto_approve_requires_matching_ocr_and_qa_environment_and_database(): void
    {
        $this->enableBank();
        Storage::fake('local');
        [$buyer] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER);
        Process::fake(fn () => Process::result("Số tiền: 430 000 đ\nNội dung: {$order->payment->reference}"));
        $this->actingAs($buyer);
        config(['payment.receipt_demo_auto_approve' => true, 'payment.receipt_demo_database' => 'other_qa']);
        $url = route('orders.transfer.receipts.store', $order);
        $this->post($url, ['receipt' => UploadedFile::fake()->image('receipt.png', 74, 40)])
            ->assertRedirect(route('orders.transfer.show', $order));
        $this->assertSame('awaiting_verification', $order->payment()->value('status'));

        config(['payment.receipt_demo_database' => $order->getConnection()->getDatabaseName()]);
        $this->app->instance('env', 'production');
        $token = Str::random(40);
        $this->withSession(['_token' => $token])->post($url, [
            'receipt' => UploadedFile::fake()->image('receipt.png', 75, 40), '_token' => $token,
        ])
            ->assertRedirect(route('orders.transfer.show', $order));
        $this->assertSame('awaiting_verification', $order->payment()->value('status'));

        $this->app->instance('env', 'testing');
        $this->post($url, ['receipt' => UploadedFile::fake()->image('receipt.png', 76, 40)])
            ->assertRedirect(route('checkout.success', $order));
        $order->refresh();
        $this->assertSame('paid', $order->payment->status);
        $this->assertNotNull($order->payment->verified_at);
        $this->assertNull($order->payment->verified_by);
        $this->assertSame(1, $order->events()->where('action', 'payment_demo_verified')->count());
    }

    public function test_receipt_upload_rejects_invalid_files_cross_customer_access_and_replay(): void
    {
        $this->enableBank();
        Storage::fake('local');
        [$buyer] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER);
        [$other] = $this->cart();
        $otherOrder = $this->place($other, Order::BANK_TRANSFER);
        $url = route('orders.transfer.receipts.store', $order);
        $valid = UploadedFile::fake()->image('receipt.png', 84, 40);
        $this->actingAs($other)->get(route('orders.transfer.show', $order))->assertNotFound();
        $this->get(route('orders.transfer.status', $order))->assertNotFound();
        $this->postJson($url, ['receipt' => $valid])->assertNotFound();
        $this->actingAs($buyer)->postJson($url, [
            'receipt' => UploadedFile::fake()->createWithContent('receipt.png', '<html>test fixture</html>'),
        ])->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->postJson($url, ['receipt' => UploadedFile::fake()->image('receipt.jpg')->size(5121)])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->assertEmpty(Storage::disk('local')->allFiles());
        Process::fake(fn () => Process::result("Số tiền: 430000 VND\nNội dung: {$order->payment->reference}"));
        $this->post($url, ['receipt' => $valid])->assertRedirect(route('orders.transfer.show', $order));
        $receipt = $order->payment->latestReceipt()->firstOrFail();
        $this->postJson($url, ['receipt' => $valid])->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->actingAs($other)->get(route('orders.transfer.receipts.show', [$order, $receipt]))->assertNotFound();
        $this->get(route('orders.transfer.receipts.show', [$otherOrder, $receipt]))->assertNotFound();
        $this->get(route('admin.payments.receipts.show', [$order, $receipt]))->assertNotFound();
        $this->postJson(route('orders.transfer.receipts.store', $otherOrder), ['receipt' => $valid])
            ->assertUnprocessable()->assertJsonValidationErrors('receipt');
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertSame(0, $otherOrder->payment->receipts()->count());
    }

    public function test_bank_unavailable_keeps_cart_and_stock_and_user_cannot_enable_configuration(): void
    {
        BankTransferSetting::find(1)->update(['enabled' => false]);
        [$buyer, $variant] = $this->cart();
        $this->actingAs($buyer)->postJson('/admin/thanh-toan', ['enabled' => 1])->assertNotFound();
        $this->postJson('/dat-hang', $this->shipping($buyer) + ['payment_method' => 'bank_transfer'])
            ->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(1, $buyer->cartItems()->count());
        $this->assertSame(0, $buyer->orders()->count());
    }

    public function test_transfer_report_and_admin_verification_preserve_order_stages_and_are_idempotent(): void
    {
        $this->enableBank();
        [$buyer, $variant] = $this->cart();
        $order = $this->place($buyer, Order::BANK_TRANSFER);
        $verify = '/admin/don-hang/'.$order->id.'/xac-minh-thanh-toan';
        $report = '/don-hang/'.$order->id.'/bao-chuyen-khoan';
        $state = '/admin/don-hang/'.$order->id.'/cap-nhat';
        $input = ['amount' => $order->total_price, 'reference' => $order->payment->reference, 'transaction' => 'BANK-TEST-007', 'verified' => 1];
        $this->actingAs(User::factory()->create())->postJson($report)->assertNotFound();
        $this->actingAs($buyer)->postJson($verify, $input)->assertNotFound();
        $this->post($report)->assertRedirect();
        $this->post($report)->assertRedirect();
        $this->assertSame('awaiting_verification', $order->payment()->value('status'));
        $this->assertSame(1, $order->events()->where('action', 'transfer_reported')->count());

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->postJson($state, ['status' => 'confirmed'])->assertUnprocessable();
        $this->postJson($verify, array_replace($input, ['amount' => 1]))->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->postJson($verify, array_replace($input, ['reference' => 'WRONG']))->assertUnprocessable()->assertJsonValidationErrors('reference');
        $this->postJson($verify, array_replace($input, ['verified' => 0]))->assertUnprocessable();
        $this->post($verify, $input)->assertRedirect();
        $this->post($verify, $input)->assertRedirect();
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame($admin->id, $order->payment()->value('verified_by'));
        $this->assertSame(1, $order->events()->where('action', 'payment_verified')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'order_payment_verified', 'resource_id' => $order->id]);

        $this->postJson($state, ['status' => 'cancelled'])->assertUnprocessable();
        $this->actingAs($buyer)->postJson('/don-hang/'.$order->id.'/huy', ['reason' => 'changed_mind'])->assertUnprocessable();
        $this->assertSame(4, $variant->fresh()->stock);
        $this->assertDatabaseMissing('loyalty_ledger', ['order_id' => $order->id]);
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $to) {
            app(OrderStatusService::class)->update($order->id, $to, $admin);
        }
        app(OrderStatusService::class)->confirmReceipt($order->id, $buyer);
        $this->assertDatabaseHas('loyalty_ledger', ['order_id' => $order->id, 'spend_delta' => 400000]);
        [$other] = $this->cart();
        $second = $this->place($other, Order::BANK_TRANSFER);
        $this->actingAs($admin)->postJson('/admin/don-hang/'.$second->id.'/xac-minh-thanh-toan',
            array_replace($input, ['reference' => $second->payment->reference]))->assertUnprocessable()->assertJsonValidationErrors('transaction');
    }

    public function test_expiration_and_cancel_release_stock_once_and_late_receipts_require_manual_support(): void
    {
        $this->enableBank();
        [$buyer, $variant] = $this->cart();
        $first = $this->place($buyer, Order::BANK_TRANSFER);
        $first->payment()->update(['expires_at' => now()->subMinute()]);
        $this->artisan('sneakershop:expire-transfers')->assertSuccessful();
        $this->artisan('sneakershop:expire-transfers')->assertSuccessful();
        $this->assertSame('cancelled', $first->fresh()->status);
        $this->assertSame('expired', $first->payment()->value('status'));
        $this->assertSame(5, $variant->fresh()->stock);
        $this->assertSame(1, $first->events()->where('action', 'payment_expired')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'order_payment_expired', 'resource_id' => $first->id, 'actor_role' => 'system']);
        $this->actingAs($buyer)->postJson('/don-hang/'.$first->id.'/bao-chuyen-khoan')->assertUnprocessable();
        [$buyer2, $variant2] = $this->cart();
        $second = $this->place($buyer2, Order::BANK_TRANSFER);
        $this->actingAs($buyer2)->post('/don-hang/'.$second->id.'/huy', ['reason' => 'changed_mind'])->assertRedirect();
        $this->assertSame('cancelled', $second->payment()->value('status'));
        $this->assertSame(5, $variant2->fresh()->stock);
    }

    public function test_cod_completion_and_cash_verification_are_separate_for_loyalty(): void
    {
        [$buyer] = $this->cart();
        $order = $this->place($buyer);
        $admin = User::factory()->create(['is_admin' => true]);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->payment()->value('status'));
        $this->actingAs($buyer)->get(route('checkout.success', $order))->assertOk()
            ->assertSee($order->order_code)->assertSee('Thanh toán khi nhận hàng (COD)')
            ->assertSee('Quay lại trang chủ trong')->assertSee('data-countdown-seconds', false)
            ->assertSee(route('orders.show', $order))->assertSee(route('products.index'))
            ->assertDontSee('Xác nhận đã chuyển khoản')->assertDontSee('data:image/png;base64,');
        $url = '/admin/don-hang/'.$order->id.'/xac-minh-thanh-toan';
        $input = ['amount' => $order->total_price, 'verified' => 1];
        $this->actingAs($admin)->postJson($url, $input)->assertUnprocessable();
        foreach (['confirmed', 'processing', 'shipping', 'delivered'] as $status) {
            app(OrderStatusService::class)->update($order->id, $status, $admin);
        }
        app(OrderStatusService::class)->confirmReceipt($order->id, $buyer);
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertDatabaseMissing('loyalty_ledger', ['order_id' => $order->id]);
        $this->post($url, $input)->assertRedirect();
        $this->post($url, $input)->assertRedirect();
        $this->assertSame('paid', $order->payment()->value('status'));
        $this->assertSame(1, DB::table('loyalty_ledger')->where('order_id', $order->id)->count());
    }

    private function enableBank(): void
    {
        BankTransferSetting::find(1)->update(['enabled' => true, 'bank_name' => 'Ngân hàng QA', 'account_number' => '00001234',
            'account_name' => 'Chủ TK QA', 'hold_minutes' => 45]);
    }

    private function shipping(User $buyer): array
    {
        $province = json_decode(file_get_contents(resource_path('data/vietnam-addresses.json')), true, 512, JSON_THROW_ON_ERROR)[0];
        return ['full_name' => $buyer->name, 'email' => $buyer->email, 'phone' => '0912345678', 'address' => 'QA',
            'province_code' => $province['code'], 'ward_code' => $province['wards'][0]['code'], 'address_detail' => 'QA'];
    }

    private function cart(): array
    {
        $brand = Brand::firstOrCreate(['slug' => 'qa-payment-brand'], ['name' => 'Nhãn QA', 'status' => true]);
        $category = Category::firstOrCreate(['slug' => 'qa-payment-category'], ['name' => 'Danh mục QA', 'status' => true]);
        $slug = 'qa-pay-'.Str::lower(Str::random(8));
        $product = Product::create(['category_id' => $category->id, 'brand_id' => $brand->id, 'slug' => $slug, 'name' => 'Sản phẩm QA', 'price' => 400000, 'status' => true]);
        $variant = $product->variants()->create(['sku' => $slug, 'stock' => 5, 'price' => 400000, 'status' => true]);
        $buyer = User::factory()->create();
        app(CartService::class)->add($buyer, $product->id, $variant->id, 1);

        return [$buyer, $variant];
    }

    private function place(User $buyer, string $method = Order::COD, ?string $coupon = null): Order
    {
        return app(OrderService::class)->createFromCart($buyer, $this->shipping($buyer), $coupon, paymentMethod: $method);
    }
}
