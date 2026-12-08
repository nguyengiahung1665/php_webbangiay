# Thay đổi cơ sở dữ liệu

Đã áp dụng ba migration trên `sneakershop_upgrade_http` và `sneakershop_upgrade_phpunit`, MySQL 3307 tại `qa/mysql-data`.

| Migration | Thay đổi | Giá trị khi nâng cấp |
| --- | --- | --- |
| `2026_11_23_000001_add_membership_profile_options` | `users.avatar_path`, `loyalty_tiers.is_vip` | Avatar rỗng. Mọi cấp giữ giao diện thường cho đến khi admin chọn VIP. |
| `2026_11_23_000002_create_product_visual_index` | Bảng `product_visual_index`, liên kết sản phẩm và ảnh gallery | Tạo chỉ mục bằng lệnh riêng. Sản phẩm ẩn, xóa mềm và SKU hết hàng bị lọc ngay cả khi có hàng chỉ mục cũ. |
| `2026_11_23_000003_create_order_payment_tables` | `bank_transfer_settings` và `order_payments`, khóa chính order_id và unique cho mã tham chiếu, dấu vân tay giao dịch | Mở checkout COD trước, chuyển khoản tắt mặc định. Đơn cũ thiếu bản ghi đối soát vẫn dùng luồng lịch sử. |

## Giao dịch và triển khai

Thông tin tài khoản ở bảng cấu hình và bản chụp ngân hàng ở đơn được mã hóa bằng khóa Laravel hiện có. Số tiền chốt trong giao dịch đặt hàng bằng CheckoutPricing. Thanh toán khóa khách, đơn và bản ghi thanh toán trước khi đổi trạng thái. Mã giao dịch ngân hàng chỉ lưu dạng dấu vân tay để chống gán trùng. Hết hạn tái sử dụng giao dịch hủy đơn và hoàn kho của OrderStatusService. Đơn chuyển khoản đã Paid chờ bước giao hàng tiếp theo. Đơn COD dùng hai xác nhận giao hàng như trước và tích lũy loyalty khi đã xác nhận thu tiền.

Khi áp dụng vào DB chính sau phê duyệt, sao lưu schema, dữ liệu và khóa hiện có. Chạy `migrate:status` để kiểm tra cả migration lịch sử, áp dụng migration trong cửa sổ bảo trì, rồi lập chỉ mục và khởi động scheduler trước khi mở chuyển khoản. Đối chiếu số đơn, sản phẩm và khách hàng với bản sao lưu. Các thao tác trong đợt này chỉ áp dụng vào QA.

Rollback migration thanh toán hoặc hồ sơ có thể mất dữ liệu phát sinh trong các cột và bảng mới. Nếu đã có đơn chuyển khoản thì trước hết tắt nhận đơn chuyển khoản mới, đối soát các đơn đang chờ, giữ bản sao dữ liệu và khôi phục theo kế hoạch vận hành. Hướng xử lý giao dịch đến muộn là hỗ trợ và đối soát thủ công. Lượt ưu đãi vẫn được ghi khi đặt đơn theo quy tắc CheckoutPricing hiện có.
