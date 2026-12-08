<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /** @param array<string, mixed> $shipping */
    public function createFromCart(User $user, array $shipping, ?string $coupon = null, ?string $checkoutKey = null, string $paymentMethod = Order::COD): Order
    {
        return DB::transaction(function () use ($user, $shipping, $coupon, $checkoutKey, $paymentMethod): Order {
            // Serialize checkout of the same cart, including requests arriving after deletion.
            $buyer = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($buyer->locked_at, 403, 'Tài khoản đang bị khóa.');
            if ($checkoutKey && ($existing = $user->orders()->where('checkout_key', $checkoutKey)->first())) {
                return $existing->load('items');
            }
            $items = CartItem::where('user_id', $user->id)->orderBy('id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Giỏ hàng trống.']]);
            }
            if ($items->contains(fn (CartItem $item) => ! $item->product_variant_id)) {
                throw ValidationException::withMessages(['cart' => ['Giỏ hàng có sản phẩm chưa chọn biến thể.']]);
            }

            $products = Product::whereIn('id', $items->pluck('product_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variants = ProductVariant::whereIn('id', $items->pluck('product_variant_id')->unique())->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $variant = $variants->get($item->product_variant_id);
                $product = $products->get($item->product_id);
                if (! $product || ! $product->status || ! $variant || ! $variant->status || $variant->product_id !== $item->product_id || $item->quantity < 1 || $item->quantity > $variant->stock) {
                    throw ValidationException::withMessages(['cart' => ['Sản phẩm trong giỏ không còn bán hoặc không đủ hàng.']]);
                }
                $item->setRelation('variant', $variant)->setRelation('product', $product);
            }
            if (! in_array($paymentMethod, [Order::COD, Order::BANK_TRANSFER], true)) {
                throw ValidationException::withMessages(['payment_method' => 'Phương thức thanh toán không hợp lệ.']);
            }
            $pricing = app(CheckoutPricing::class);
            $quote = $pricing->quote($user, $items, $coupon, lock: true);
            $order = new Order($shipping);
            $order->forceFill([
                'user_id' => $user->id, 'order_code' => 'DH'.now()->format('Ymd').strtoupper(Str::random(8)),
                'shipping_fee' => $quote['shipping'], 'total_price' => $quote['total'],
                'order_subtotal' => $quote['subtotal'], 'discount_total' => $quote['discount'],
                'pricing_snapshot' => $quote['snapshot'], 'checkout_key' => $checkoutKey,
                'status' => 'pending', 'payment_method' => $paymentMethod,
            ])->save();
            app(OrderPaymentService::class)->initialize($order);
            $pricing->redeem($order, $quote);
            foreach ($items as $item) {
                $variant = $variants[$item->product_variant_id];
                if (ProductVariant::whereKey($variant->id)->where('stock', '>=', $item->quantity)->decrement('stock', $item->quantity) !== 1) {
                    throw ValidationException::withMessages(['cart' => ["Biến thể {$variant->sku} vừa hết hàng."]]);
                }
                OrderItem::create(['order_id' => $order->id, 'product_id' => $item->product_id, 'product_variant_id' => $variant->id, 'variant_sku' => $variant->sku, 'variant_size' => $variant->size, 'variant_color_name' => $variant->color_name, 'variant_color_code' => $variant->color_code, 'product_name' => $products[$item->product_id]->name, 'product_price' => $variant->final_price, 'quantity' => $item->quantity]);
            }
            $order->recordEvent('placed', $user, 'customer', null);
            CartItem::whereIn('id', $items->pluck('id'))->delete();
            $slugs = $products->pluck('slug');
            DB::afterCommit(function () use ($slugs) {
                foreach ($slugs as $slug) {
                    CacheService::forgetProduct($slug);
                }
            });

            DB::afterCommit(fn () => app(OrderNotifications::class)->placed($order));
            return $order->load('items');
        }, 3);
    }
}
