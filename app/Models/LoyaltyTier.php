<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoyaltyTier extends Model
{
    protected $fillable = ['name', 'priority', 'min_orders', 'min_spend', 'discount_type', 'discount_value',
        'max_discount', 'starts_at', 'ends_at', 'active', 'is_vip'];

    protected function casts(): array
    {
        return ['is_vip' => 'boolean'];
    }

    public function scopeAvailable($query, $at)
    {
        return $query->where('active', true)
            ->where(fn ($rows) => $rows->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn ($rows) => $rows->whereNull('ends_at')->orWhere('ends_at', '>=', $at));
    }
}
