<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_variant_id',
        'variant_sku',
        'variant_size',
        'variant_color_name',
        'variant_color_code',
        'product_name',
        'product_price',
        'quantity',
    ];

    protected function casts(): array
    {
        return ['product_price' => 'integer'];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'product_variant_id');
    }

    public function getSubtotalAttribute()
    {
        return $this->product_price * $this->quantity;
    }

    public function getVariantLabelAttribute(): string
    {
        return implode(' - ', array_filter([
            $this->variant_size ? 'Size '.$this->variant_size : null,
            $this->variant_color_name,
        ])) ?: '—';
    }
}
