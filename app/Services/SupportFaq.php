<?php

namespace App\Services;

use Illuminate\Support\Str;

class SupportFaq
{
    public function answer(string $message): array
    {
        $text = Str::lower(Str::ascii($message));
        return match (true) {
            str_contains($text, 'huy don') => ['Hủy đơn', 'Vào Đơn hàng → Chi tiết → Hủy đơn hàng khi đơn chưa bắt đầu giao.'],
            str_contains($text, 'xem don') || str_contains($text, 'don cua toi') || str_contains($text, 'theo doi don') || str_contains($text, 'trang thai don') || str_contains($text, 'ma don') => ['Tra cứu đơn', 'Đăng nhập và mở Đơn hàng của tôi để xem tiến trình của đơn.'],
            str_contains($text, 'ma giam gia') || str_contains($text, 'ma uu dai') || str_contains($text, 'coupon') => ['Ưu đãi', 'Nhập mã tại trang đặt hàng rồi bấm Áp dụng. Hệ thống kiểm tra hiệu lực, điều kiện và tổng tiền trước khi tạo đơn.'],
            str_contains($text, 'dat hang') => ['Đặt hàng', 'Chọn size và màu, thêm vào giỏ, rồi điền địa chỉ tại trang đặt hàng.'],
            preg_match('/\b(?:thanh toan|cod|chuyen khoan)\b/', $text) === 1 => ['Thanh toán', (\App\Models\BankTransferSetting::available()
                ? 'Tại checkout, bạn có thể chọn COD hoặc chuyển khoản ngân hàng có đối soát. Thông tin chuyển khoản xuất hiện sau khi đơn chuyển khoản được tạo.'
                : 'Cửa hàng nhận thanh toán khi giao hàng (COD).')],
            str_contains($text, 'phi ship') || str_contains($text, 'phi giao') || str_contains($text, 'mien phi van chuyen') => ['Phí giao hàng', 'Phí giao hàng là '.number_format(CheckoutPricing::SHIPPING_FEE, thousands_separator: '.').'₫. Miễn phí từ '.number_format(CheckoutPricing::FREE_SHIPPING_MINIMUM, thousands_separator: '.').'₫ tiền sản phẩm trước ưu đãi tại checkout.'],
            str_contains($text, 'doi tra') || str_contains($text, 'bao hanh') => ['Đổi trả', null],
            preg_match('/\bchon size\b(?!\s+\d)/', $text) || str_contains($text, 'do chan') => ['Kích cỡ', 'Đo từ gót đến đầu ngón chân dài nhất, rồi xem size có thể chọn trên trang chi tiết. Hỏi cửa hàng nếu cần bảng size của mẫu cụ thể.'],
            default => ['Tư vấn sản phẩm', null],
        };
    }
}
