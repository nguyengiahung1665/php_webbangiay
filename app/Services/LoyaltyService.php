<?php

namespace App\Services;

use App\Models\LoyaltyTier;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoyaltyService
{
    public function stats(User $user): object
    {
        return DB::table('loyalty_ledger')->where('user_id', $user->id)
            ->selectRaw('COALESCE(SUM(orders_delta), 0) AS orders, COALESCE(SUM(spend_delta), 0) AS spend')
            ->first();
    }

    public function tierFor(object $stats): ?LoyaltyTier
    {
        return LoyaltyTier::available(now())->where('min_orders', '<=', $stats->orders)
            ->where('min_spend', '<=', $stats->spend)->orderByDesc('priority')->first();
    }

    public function nextTier(?LoyaltyTier $tier): ?LoyaltyTier
    {
        return LoyaltyTier::available(now())->where('priority', '>', $tier?->priority ?? -1)->orderBy('priority')->first();
    }

    public function recordCompletion(Order $order): void
    {
        $stats = $this->stats($order->user);
        $before = $this->tierFor($stats);
        $spend = max(0, $order->total_price - $order->shipping_fee);
        $after = $this->tierFor((object) ['orders' => $stats->orders + 1, 'spend' => $stats->spend + $spend]);
        DB::table('loyalty_ledger')->insert([
            'user_id' => $order->user_id, 'order_id' => $order->id,
            'event_key' => 'order:'.$order->id.':completed', 'event_type' => 'completion',
            'orders_delta' => 1, 'spend_delta' => $spend,
            'tier_before' => $before?->name ?? 'Thành viên', 'tier_after' => $after?->name ?? 'Thành viên',
            'created_at' => now(),
        ]);
    }
}
