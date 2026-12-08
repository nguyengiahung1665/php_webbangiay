<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_code' => $this->order_code,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'note' => $this->note,
            'shipping_fee' => $this->shipping_fee,
            'total_price' => $this->total_price,
            'shop_delivered_at' => $this->shop_delivered_at,
            'customer_received_at' => $this->customer_received_at,
            'completed_at' => $this->completed_at,
            'cancelled_at' => $this->cancelled_at,
            'cancellation_reason' => $this->cancellation_reason,
            'order_subtotal' => $this->order_subtotal ?? $this->total_price - $this->shipping_fee,
            'discount_total' => $this->discount_total,
            'pricing' => $this->pricing_snapshot,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'payment_method' => $this->payment_method,
            'payment' => $this->whenLoaded('payment', fn () => $this->payment?->only(['status', 'reference', 'expected_amount', 'expires_at', 'verified_at'])),
            'created_at' => $this->created_at,
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(fn ($item) => [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'sku' => $item->variant_sku,
                    'product_name' => $item->product_name,
                    'product_price' => $item->product_price,
                    'quantity' => $item->quantity,
                    'subtotal' => $item->subtotal,
                    'size' => $item->variant_size,
                    'color' => $item->variant_color_name,
                ]);
            }),
        ];
    }
}
