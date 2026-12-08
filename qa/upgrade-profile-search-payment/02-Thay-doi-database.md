# Thay đổi cơ sở dữ liệu

| Migration | Thay đổi | Mặc định |
| --- | --- | --- |
| `2026_11_23_000001_add_membership_profile_options` | `users.avatar_path` và `loyalty_tiers.is_vip` | Avatar trống. Hạng hiện hữu giữ giao diện thường đến khi quản trị cấu hình. |
| `2026_11_23_000002_create_product_visual_index` | `product_visual_index` liên kết ảnh và sản phẩm | Lập chỉ mục bằng lệnh đồng bộ. |
| `2026_11_23_000003_create_order_payment_tables` | `bank_transfer_settings` và `order_payments` | COD sẵn có, chuyển khoản tắt. |
| `2026_11_26_000001_add_vietqr_bin_to_bank_transfer_settings` | `bank_transfer_settings.vietqr_bin` kiểu CHAR(6), nullable | Khi bỏ trống BIN, trang dùng hướng dẫn nhập thủ công. |

MySQL QA chạy ở `127.0.0.1:3307`, thư mục `qa/mysql-data`. Ba migration đầu đã có trên hai schema QA. Migration BIN được áp dụng thành công ở lượt này trên `sneakershop_upgrade_http` và `sneakershop_upgrade_phpunit`. [Log HTTP QA](lan-chay-20261126/migrate-vietqr-http.txt) · [Log PHPUnit QA](lan-chay-20261126/migrate-vietqr-phpunit.txt)

MySQL chính dùng `127.0.0.1:3306/webbangiay` theo cấu hình hiện hữu. Kiểm tra chỉ đọc xác minh có `users.last_login_at`, trường giao hàng hai phía, `support_conversations` và `audit_logs`. Cả bốn migration trong bảng đang pending. `public/storage` trỏ đến `storage/app/public`. Đĩa avatar dùng `storage/app/private`. [Trạng thái DB chính](lan-chay-20261126/migrations-db-chinh-chi-doc.txt)

Cấu hình tài khoản và bản chụp của đơn dùng mã hóa Laravel. Chỉ đơn mới sau khi có BIN mới mang dữ liệu để hiển thị QR. Đơn cũ tiếp tục theo thông tin chốt tại lúc mua. Mã giao dịch ngân hàng lưu dấu vân tay có ràng buộc unique. Không thay đổi dữ liệu sẵn có khi bổ sung cột BIN. Trước lần áp dụng DB chính sau phê duyệt, sao lưu dữ liệu và khóa Laravel ở vị trí được bảo vệ, đối chiếu migration và làm theo runbook. Rollback cột BIN làm mất giá trị cấu hình ở bảng quản trị. Các bản chụp đã lưu vẫn nằm ở payment của từng đơn.