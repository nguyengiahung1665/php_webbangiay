<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPayment extends Model
{
    protected $primaryKey = 'order_id';
    public $incrementing = false;

    protected $guarded = ['order_id'];
    protected $hidden = ['bank_snapshot', 'bank_transaction_digest'];

    public const COD_PENDING = 'pending';
    public const AWAITING = ['awaiting_transfer', 'awaiting_verification'];
    public const LABELS = [
        'pending' => 'Chờ thu COD', 'awaiting_transfer' => 'Chờ chuyển khoản',
        'awaiting_verification' => 'Chờ xác minh', 'paid' => 'Đã thanh toán',
        'expired' => 'Quá hạn giữ hàng', 'cancelled' => 'Đã hủy',
    ];

    protected function casts(): array
    {
        return [
            'bank_snapshot' => 'encrypted:array', 'expires_at' => 'datetime', 'reported_at' => 'datetime',
            'verified_at' => 'datetime', 'expected_amount' => 'integer',
        ];
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function receipts()
    {
        return $this->hasMany(OrderPaymentReceipt::class, 'order_id');
    }

    public function latestReceipt()
    {
        return $this->hasOne(OrderPaymentReceipt::class, 'order_id')->latestOfMany();
    }

    public function getLabelAttribute(): string
    {
        return self::LABELS[$this->status] ?? $this->status;
    }

    public function awaitingTransfer(): bool
    {
        return in_array($this->status, self::AWAITING, true);
    }

    public function pastDeadline(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte(now());
    }

    public function acceptsTransferFor(Order $order): bool
    {
        return $order->payment_method === Order::BANK_TRANSFER && $order->status === 'pending'
            && $this->awaitingTransfer() && ! $this->pastDeadline();
    }
}
