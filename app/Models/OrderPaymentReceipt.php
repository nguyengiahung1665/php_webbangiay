<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderPaymentReceipt extends Model
{
    public $timestamps = false;

    protected $guarded = ['id', 'order_id'];
    protected $hidden = ['path', 'image_digest', 'ocr_transaction_digest'];

    public const LABELS = [
        'matched' => 'Khớp số tiền và nội dung',
        'amount_mismatch' => 'Số tiền trong ảnh không khớp với tổng thanh toán của đơn hàng.',
        'reference_mismatch' => 'Không tìm thấy đúng nội dung chuyển khoản của đơn hàng.',
        'unreadable' => 'SneakerShop chưa thể xác minh ảnh giao dịch này. Vui lòng chụp lại rõ hơn hoặc gửi xác nhận để nhân viên kiểm tra.',
    ];

    protected function casts(): array
    {
        return [
            'ocr_amount' => 'integer', 'ocr_recipient_matches' => 'boolean', 'ocr_bank_matches' => 'boolean',
            'ocr_observed_at' => 'datetime', 'uploaded_at' => 'datetime', 'rejected_at' => 'datetime', 'manual_review' => 'boolean',
        ];
    }
}
