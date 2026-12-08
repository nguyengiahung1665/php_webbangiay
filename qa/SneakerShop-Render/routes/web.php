<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\WishlistController;

/*
|--------------------------------------------------------------------------
| Trang chủ
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Auth - Đăng nhập / Đăng ký
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/dang-nhap', [AuthController::class, 'login'])->block(10, 10);
    Route::get('/dang-ky', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/dang-ky', [AuthController::class, 'register'])->block(10, 10);

    // Quên mật khẩu
    Route::get('/quen-mat-khau', [AuthController::class, 'showForgotForm'])->name('password.request');
    Route::post('/quen-mat-khau', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/dat-lai-mat-khau/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
    Route::post('/dat-lai-mat-khau', [AuthController::class, 'reset'])->name('password.update');
});

Route::post('/dang-xuat', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

/*
|--------------------------------------------------------------------------
| Sản phẩm - Danh mục - Thương hiệu
|--------------------------------------------------------------------------
*/
Route::get('/san-pham', [ProductController::class, 'index'])->middleware('throttle:120,1,catalog')->name('products.index');
Route::get('/san-pham/{slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/tim-bang-anh', [\App\Http\Controllers\VisualSearchController::class, 'index'])->name('products.visual');
Route::post('/tim-bang-anh', [\App\Http\Controllers\VisualSearchController::class, 'search'])
    ->middleware('throttle:12,1,visual-search')->name('products.visual.search');

Route::get('/danh-muc/{slug}', function ($slug) {
    return app(ProductController::class)->index(request()->merge(['category' => $slug]));
})->name('category.products');

Route::get('/thuong-hieu/{slug}', function ($slug) {
    return app(ProductController::class)->index(request()->merge(['brand' => $slug]));
})->name('brand.products');

/*
|--------------------------------------------------------------------------
| Đánh giá sản phẩm
|--------------------------------------------------------------------------
*/
Route::post('/san-pham/{slug}/danh-gia', [ReviewController::class, 'store'])->middleware('auth')->name('reviews.store');

/*
|--------------------------------------------------------------------------
| Giỏ hàng (Yêu cầu đăng nhập)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/gio-hang/them', [CartController::class, 'add'])->name('cart.add');
    Route::post('/gio-hang/cap-nhat/{id}', [CartController::class, 'update'])->name('cart.update');
    Route::post('/gio-hang/xoa/{id}', [CartController::class, 'remove'])->name('cart.remove');
});

/*
|--------------------------------------------------------------------------
| Đặt hàng (Checkout)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dat-hang', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/dat-hang', [CheckoutController::class, 'placeOrder'])->name('checkout.place');
    Route::post('/dat-hang/ma-giam', [CheckoutController::class, 'coupon'])->middleware('throttle:20,1,coupon')->name('checkout.coupon');
    Route::get('/dat-hang/thanh-cong/{id}', [CheckoutController::class, 'success'])->whereNumber('id')->name('checkout.success');
});

/*
|--------------------------------------------------------------------------
| Đơn hàng
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/don-hang', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/khach-hang-than-thiet', [\App\Http\Controllers\LoyaltyController::class, 'index'])->name('loyalty.index');
    Route::get('/don-hang/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::get('/don-hang/{id}/thanh-toan', [\App\Http\Controllers\BankTransferController::class, 'show'])->whereNumber('id')->name('orders.transfer.show');
    Route::get('/don-hang/{id}/thanh-toan/trang-thai', [\App\Http\Controllers\BankTransferController::class, 'status'])->whereNumber('id')->middleware('throttle:30,1,transfer-status')->name('orders.transfer.status');
    Route::post('/don-hang/{id}/thanh-toan/bien-lai', [\App\Http\Controllers\BankTransferController::class, 'store'])->whereNumber('id')->middleware('throttle:6,1,transfer-receipt')->name('orders.transfer.receipts.store');
    Route::get('/don-hang/{id}/thanh-toan/bien-lai/{receiptId}', [\App\Http\Controllers\BankTransferController::class, 'receipt'])->whereNumber(['id', 'receiptId'])->name('orders.transfer.receipts.show');
    Route::post('/don-hang/{id}/bao-chuyen-khoan', [OrderController::class, 'reportTransfer'])->whereNumber('id')->middleware('throttle:12,1,transfer-report')->name('orders.transfer.report');
    Route::post('/don-hang/{id}/da-nhan', [OrderController::class, 'confirm'])->whereNumber('id')->middleware('throttle:20,1,order-action')->name('orders.confirm');
    Route::post('/don-hang/{id}/huy', [OrderController::class, 'cancel'])->whereNumber('id')->middleware('throttle:20,1,order-action')->name('orders.cancel');
    Route::post('/don-hang/{id}/mua-lai', [OrderController::class, 'reorder'])->whereNumber('id')->middleware('throttle:20,1,order-action')->name('orders.reorder');
});

/*
|--------------------------------------------------------------------------
| Yêu thích (Wishlist)
|--------------------------------------------------------------------------
*/
Route::get('/yeu-thich', [WishlistController::class, 'index'])->name('wishlist.index');
Route::post('/yeu-thich/toggle/{product}', [WishlistController::class, 'toggle'])
    ->whereNumber('product')->middleware('throttle:60,1,wishlist')->block(10, 10)->name('wishlist.toggle');

/*
|--------------------------------------------------------------------------
| Thông tin tài khoản
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/thong-tin', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/thong-tin', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/thong-tin/anh-dai-dien', [\App\Http\Controllers\ProfileAvatarController::class, 'show'])->name('profile.avatar');
    Route::post('/thong-tin/anh-dai-dien', [\App\Http\Controllers\ProfileAvatarController::class, 'store'])->middleware('throttle:8,1,avatar')->name('profile.avatar.store');
    Route::delete('/thong-tin/anh-dai-dien', [\App\Http\Controllers\ProfileAvatarController::class, 'destroy'])->name('profile.avatar.destroy');
    Route::post('/thong-tin/doi-mat-khau', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

/*
|--------------------------------------------------------------------------
| Admin - Quản trị (Yêu cầu Admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // Sản phẩm
    Route::prefix('nhap-kho')->name('stock-receipts.')->controller(App\Http\Controllers\Admin\StockReceiptController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tao', 'create')->name('create');
        Route::get('/tim-sku', 'search')->middleware('throttle:90,1,stock-receipt-search')->name('search');
        Route::get('/mau-excel', 'template')->name('template');
        Route::post('/', 'save')->name('store');
        Route::get('/{receipt}', 'show')->whereNumber('receipt')->name('show');
        Route::post('/{receipt}', 'save')->whereNumber('receipt')->name('save');
        Route::post('/{receipt}/xac-nhan', 'confirm')->whereNumber('receipt')->name('confirm');
    });
    Route::get('/san-pham', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/san-pham/tao', [App\Http\Controllers\Admin\ProductController::class, 'create'])->name('products.create');
    Route::post('/san-pham', [App\Http\Controllers\Admin\ProductController::class, 'store']);
    Route::get('/san-pham/{id}/sua', [App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::post('/san-pham/{id}/sua', [App\Http\Controllers\Admin\ProductController::class, 'update']);
    Route::post('/san-pham/{id}/xoa', [App\Http\Controllers\Admin\ProductController::class, 'destroy'])->name('products.destroy');

    // Danh mục
    Route::get('/danh-muc', [App\Http\Controllers\Admin\CategoryController::class, 'index'])->name('categories.index');
    Route::get('/danh-muc/tao', [App\Http\Controllers\Admin\CategoryController::class, 'create'])->name('categories.create');
    Route::post('/danh-muc', [App\Http\Controllers\Admin\CategoryController::class, 'store']);
    Route::get('/danh-muc/{id}/sua', [App\Http\Controllers\Admin\CategoryController::class, 'edit'])->name('categories.edit');
    Route::post('/danh-muc/{id}/sua', [App\Http\Controllers\Admin\CategoryController::class, 'update']);
    Route::post('/danh-muc/{id}/xoa', [App\Http\Controllers\Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

    // Thương hiệu
    Route::get('/thuong-hieu', [App\Http\Controllers\Admin\BrandController::class, 'index'])->name('brands.index');
    Route::get('/thuong-hieu/tao', [App\Http\Controllers\Admin\BrandController::class, 'create'])->name('brands.create');
    Route::post('/thuong-hieu', [App\Http\Controllers\Admin\BrandController::class, 'store']);
    Route::get('/thuong-hieu/{id}/sua', [App\Http\Controllers\Admin\BrandController::class, 'edit'])->name('brands.edit');
    Route::post('/thuong-hieu/{id}/sua', [App\Http\Controllers\Admin\BrandController::class, 'update']);
    Route::post('/thuong-hieu/{id}/xoa', [App\Http\Controllers\Admin\BrandController::class, 'destroy'])->name('brands.destroy');

    // Đơn hàng
    Route::get('/don-hang', [App\Http\Controllers\Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/thanh-toan', [App\Http\Controllers\Admin\PaymentController::class, 'settings'])->name('payments.settings');
    Route::get('/thanh-toan/chuyen-khoan', [App\Http\Controllers\Admin\PaymentController::class, 'transfers'])->name('payments.transfers');
    Route::get('/don-hang/{id}/bien-lai/{receiptId}', [App\Http\Controllers\Admin\PaymentController::class, 'receipt'])->whereNumber(['id', 'receiptId'])->name('payments.receipts.show');
    Route::post('/don-hang/{id}/bien-lai/{receiptId}/tu-choi', [App\Http\Controllers\Admin\PaymentController::class, 'reject'])->whereNumber(['id', 'receiptId'])->name('payments.receipts.reject');
    Route::post('/thanh-toan', [App\Http\Controllers\Admin\PaymentController::class, 'save'])->name('payments.save');
    Route::post('/don-hang/{id}/xac-minh-thanh-toan', [App\Http\Controllers\Admin\PaymentController::class, 'verify'])->whereNumber('id')->middleware('throttle:20,1,payment-verify')->name('payments.verify');
    Route::get('/don-hang/{id}', [App\Http\Controllers\Admin\OrderController::class, 'show'])->name('orders.show');
    Route::post('/don-hang/{id}/cap-nhat', [App\Http\Controllers\Admin\OrderController::class, 'updateStatus'])->name('orders.update-status');

    // Người dùng
    Route::get('/nguoi-dung', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
});

Route::prefix('ho-tro')->name('support.')->group(function () {
    Route::get('/', [\App\Http\Controllers\SupportController::class, 'index'])->name('index');
    Route::get('/chat', [\App\Http\Controllers\SupportController::class, 'inbox'])->name('inbox');
    Route::post('/chat/socket', [\App\Http\Controllers\SupportController::class, 'socketAuth'])
        ->middleware('throttle:30,1,support-socket')->name('socket');
    Route::post('/chat', [\App\Http\Controllers\SupportController::class, 'start'])->middleware('throttle:20,1,support-send')->block(10, 10)->name('start');
    Route::get('/chat/{code}', [\App\Http\Controllers\SupportController::class, 'show'])->whereUuid('code')->name('show');
    Route::get('/chat/{code}/tin-moi', [\App\Http\Controllers\SupportController::class, 'poll'])->whereUuid('code')->middleware('throttle:36,1,support-poll')->name('poll');
    Route::post('/chat/{code}', [\App\Http\Controllers\SupportController::class, 'reply'])->whereUuid('code')->middleware('throttle:20,1,support-send')->name('reply');
    Route::post('/chat/{code}/da-doc', [\App\Http\Controllers\SupportController::class, 'read'])->whereUuid('code')->name('read');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/nguoi-dung/{user}', [\App\Http\Controllers\Admin\UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::post('/nguoi-dung/{user}/khoa', [\App\Http\Controllers\Admin\UserController::class, 'lock'])->whereNumber('user')->name('users.lock');
    Route::get('/nhat-ky', [\App\Http\Controllers\Admin\JournalController::class, 'index'])->name('journal');
    Route::get('/khuyen-mai', [\App\Http\Controllers\Admin\BenefitController::class, 'promotions'])->name('promotions.index');
    Route::post('/khuyen-mai/{promotion?}', [\App\Http\Controllers\Admin\BenefitController::class, 'savePromotion'])->name('promotions.save');
    Route::get('/than-thiet', [\App\Http\Controllers\Admin\BenefitController::class, 'loyalty'])->name('loyalty.index');
    Route::post('/than-thiet/{tier?}', [\App\Http\Controllers\Admin\BenefitController::class, 'saveTier'])->name('loyalty.save');
    Route::get('/thong-bao', [\App\Http\Controllers\Admin\NotificationController::class, 'index'])
        ->middleware('throttle:60,1,admin-alerts')->name('notifications.index');
    Route::post('/thong-bao/da-doc', [\App\Http\Controllers\Admin\NotificationController::class, 'read'])
        ->middleware('throttle:30,1,admin-alert-read')->name('notifications.read');
    Route::get('/ho-tro', [\App\Http\Controllers\Admin\SupportController::class, 'inbox'])->name('support.inbox');
    Route::get('/ho-tro/{code}', [\App\Http\Controllers\Admin\SupportController::class, 'show'])->whereUuid('code')->name('support.show');
    Route::get('/ho-tro/{code}/tin-moi', [\App\Http\Controllers\Admin\SupportController::class, 'poll'])->whereUuid('code')->middleware('throttle:36,1,support-admin-poll')->name('support.poll');
    Route::post('/ho-tro/{code}', [\App\Http\Controllers\Admin\SupportController::class, 'reply'])->whereUuid('code')->middleware('throttle:30,1,support-admin-send')->name('support.reply');
    Route::post('/ho-tro/{code}/da-doc', [\App\Http\Controllers\Admin\SupportController::class, 'read'])->whereUuid('code')->name('support.read');
    Route::post('/ho-tro/{code}/giai-quyet', [\App\Http\Controllers\Admin\SupportController::class, 'resolve'])->whereUuid('code')->name('support.resolve');
});

Route::view('/quyen-rieng-tu', 'support.privacy')->name('privacy.index');
Route::post('/quyen-rieng-tu', function (\Illuminate\Http\Request $request) {
    $request->validate(['opt_out' => 'required|boolean']);
    $request->session()->forget(['visitor_id', 'shop_visit', 'shop_visit_timestamp']);
    $response = to_route('privacy.index')->withoutCookie('shop_visitor');

    return $request->boolean('opt_out')
        ? $response->withCookie(cookie('visit_opt_out', '1', 60 * 24 * 365))
        : $response->withoutCookie('visit_opt_out');
})->name('privacy.preference');

//Chatbot

Route::get('/chatbot/history', [\App\Http\Controllers\ChatbotController::class, 'history'])
    ->middleware(['auth', 'throttle:60,1,chatbot-history'])->name('chatbot.history');

Route::post('/chatbot/message', [
    \App\Http\Controllers\ChatbotController::class,
    'chat'
])->middleware('throttle:20,1,chatbot')->name('chatbot.message');

