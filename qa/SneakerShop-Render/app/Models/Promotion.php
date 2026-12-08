<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    protected $fillable = ['name', 'description', 'code', 'discount_type', 'discount_value', 'max_discount',
        'min_order', 'usage_limit', 'customer_limit', 'audience', 'product_ids', 'category_ids', 'brand_ids',
        'starts_at', 'ends_at', 'active'];

    protected function casts(): array
    {
        return [
            'product_ids' => 'array', 'category_ids' => 'array', 'brand_ids' => 'array',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean',
        ];
    }

    public function scopeAvailable($query, $at)
    {
        return $query->where('active', true)
            ->where(fn ($rows) => $rows->whereNull('starts_at')->orWhere('starts_at', '<=', $at))
            ->where(fn ($rows) => $rows->whereNull('ends_at')->orWhere('ends_at', '>=', $at));
    }
}
