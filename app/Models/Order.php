<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'order_code',
        'full_name',
        'email',
        'phone',
        'address',
        'note',
        'shipping_fee',
        'total_price',
        'status',
        'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'shipping_fee' => 'integer',
            'total_price' => 'integer',
            'pricing_snapshot' => 'array',
            'order_subtotal' => 'integer',
            'discount_total' => 'integer',
            'shop_delivered_at' => 'datetime',
            'customer_received_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public const COD = 'cod';
    public const BANK_TRANSFER = 'bank_transfer';

    public function payment()
    {
        return $this->hasOne(OrderPayment::class);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return $this->payment_method === self::BANK_TRANSFER ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)';
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return $this->payment?->label ?? 'Đơn cũ chưa có dữ liệu thanh toán';
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public const LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao',
        'delivered' => 'Chờ khách xác nhận',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipping', 'delivered', 'completed', 'cancelled'];
    public const FLOW = ['pending', 'confirmed', 'processing', 'shipping', 'delivered', 'completed'];

    public function events()
    {
        return $this->hasMany(OrderEvent::class);
    }

    public function recordEvent(string $action, ?User $actor, string $source, ?string $from): void
    {
        $journal = app(\App\Services\ActivityJournal::class);
        if ($source === 'customer') {
            $journal->customer($actor, 'order_'.$action, 'order', $this->id);
        }
        if ($action !== 'placed') {
            $journal->audit($actor, 'order_'.$action, 'order', $this->id, [
                'from_status' => $from,
                'to_status' => $this->status,
            ]);
        }
        $this->events()->create([
            'action' => $action,
            'actor_id' => $actor?->id,
            'source' => $source,
            'from_status' => $from,
            'to_status' => $this->status,
        ]);
    }

    public function canCustomerCancel(): bool
    {
        return in_array('cancelled', $this->allowedStatusTransitions(), true);
    }

    public function canReorder(): bool
    {
        return in_array($this->status, ['completed', 'cancelled'], true);
    }

    public function scopeConfirmedCompletion($query)
    {
        return $query->where('status', 'completed')->whereNotNull('completed_at')
            ->whereNotNull('shop_delivered_at')->whereNotNull('customer_received_at');
    }

    public function allowedStatusTransitions(): array
    {
        $transitions = match ($this->status) {
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['shipping', 'cancelled'],
            'shipping' => ['delivered'],
            default => [],
        };
        $payment = $this->relationLoaded('payment') ? $this->payment : null;
        if ($payment?->status === 'paid') {
            return array_values(array_diff($transitions, ['cancelled']));
        }
        if ($this->payment_method === self::BANK_TRANSFER) {
            return array_values(array_intersect($transitions, ['cancelled']));
        }
        return $transitions;
    }

    public function getStatusLabelAttribute()
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'yellow',
            'confirmed' => 'blue',
            'processing' => 'blue',
            'shipping' => 'blue',
            'delivered' => 'blue',
            'completed' => 'green',
            'cancelled' => 'red',
        ];
        return $colors[$this->status] ?? 'gray';
    }

    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}
