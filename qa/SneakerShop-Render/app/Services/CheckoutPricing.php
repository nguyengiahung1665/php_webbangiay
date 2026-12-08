<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Promotion;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutPricing
{
    public const FREE_SHIPPING_MINIMUM = 500000;
    public const SHIPPING_FEE = 30000;

    public function __construct(private LoyaltyService $loyalty) {}

    public function quote(User $user, Collection $items, ?string $code, bool $lock = false): array
    {
        $subtotal = $items->sum(fn ($item) => $item->quantity * $item->variant->final_price);
        $shipping = $subtotal >= self::FREE_SHIPPING_MINIMUM ? 0 : self::SHIPPING_FEE;
        $stats = $this->loyalty->stats($user);
        $tier = $this->loyalty->tierFor($stats);
        $code = strtoupper(trim($code ?? ''));
        $now = now();
        $snapshot = null;
        $discount = 0;
        $promotionId = null;

        if ($code !== '') {
            $promotion = Promotion::where('code', $code)->when($lock, fn ($query) => $query->lockForUpdate())->first();
            if (! $promotion || ! $promotion->active || $promotion->starts_at?->gt($now) || $promotion->ends_at?->lt($now)) {
                throw ValidationException::withMessages(['coupon' => 'Mã không tồn tại, chưa bắt đầu hoặc đã hết hạn.']);
            }
            $discount = $this->promotionDiscount($promotion, $user, $items, $subtotal, $stats, $tier, $lock);
            if (! $discount) {
                throw ValidationException::withMessages(['coupon' => 'Mã đã hết lượt hoặc giỏ hàng, tài khoản chưa đáp ứng điều kiện.']);
            }
            $promotionId = $promotion->id;
            $snapshot = $this->snapshot($promotion, 'coupon');
        } else {
            if ($tier) {
                $discount = $this->amount($subtotal, $tier->discount_type, $tier->discount_value, $tier->max_discount);
                if ($discount) {
                    $snapshot = $this->snapshot($tier, 'loyalty');
                }
            }
            $promotions = Promotion::available($now)->whereNull('code')->orderBy('id')
                ->when($lock, fn ($query) => $query->lockForUpdate())->get();
            foreach ($promotions as $promotion) {
                $candidate = $this->promotionDiscount($promotion, $user, $items, $subtotal, $stats, $tier, $lock);
                if ($candidate > $discount) {
                    $discount = $candidate;
                    $promotionId = $promotion->id;
                    $snapshot = $this->snapshot($promotion, 'promotion');
                }
            }
        }

        return [
            'subtotal' => $subtotal, 'shipping' => $shipping, 'discount' => $discount,
            'total' => $subtotal - $discount + $shipping, 'promotion_id' => $promotionId, 'snapshot' => $snapshot,
        ];
    }

    public function redeem(Order $order, array $quote): void
    {
        if (! $quote['promotion_id']) {
            return;
        }
        DB::table('promotion_redemptions')->insert([
            'promotion_id' => $quote['promotion_id'], 'user_id' => $order->user_id, 'order_id' => $order->id,
            'discount' => $quote['discount'], 'created_at' => now(),
        ]);
        Promotion::whereKey($quote['promotion_id'])->increment('redeemed_count');
    }

    private function promotionDiscount(Promotion $promotion, User $user, Collection $items, int $subtotal, object $stats, $tier, bool $lock): int
    {
        if ($subtotal < $promotion->min_order
            || ($promotion->usage_limit !== null && $promotion->redeemed_count >= $promotion->usage_limit)
            || ($promotion->audience === 'loyal' && (! $tier || ! $stats->orders))
            || ($promotion->audience === 'new' && $user->orders()->exists())) {
            return 0;
        }
        if ($promotion->customer_limit !== null) {
            $used = DB::table('promotion_redemptions')->where('promotion_id', $promotion->id)
                ->where('user_id', $user->id)->limit($promotion->customer_limit)
                ->when($lock, fn ($rows) => $rows->lockForUpdate())->pluck('id')->count();
            if ($used >= $promotion->customer_limit) {
                return 0;
            }
        }
        $eligible = $items->filter(function ($item) use ($promotion) {
            $product = $item->product;
            return (! $promotion->product_ids || in_array($product->id, $promotion->product_ids, true))
                && (! $promotion->category_ids || in_array($product->category_id, $promotion->category_ids, true))
                && (! $promotion->brand_ids || in_array($product->brand_id, $promotion->brand_ids, true));
        })->sum(fn ($item) => $item->quantity * $item->variant->final_price);

        return $this->amount($eligible, $promotion->discount_type, $promotion->discount_value, $promotion->max_discount);
    }

    private function amount(int $subtotal, string $type, int $value, ?int $cap): int
    {
        $discount = $type === 'percent' ? intdiv($subtotal * $value, 100) : $value;

        return min($subtotal, $discount, $cap ?? $subtotal);
    }

    private function snapshot($benefit, string $source): array
    {
        return [
            'source' => $source, 'name' => $benefit->name, 'code' => $benefit->code ?? null,
            'type' => $benefit->discount_type, 'value' => (int) $benefit->discount_value,
        ];
    }
}
