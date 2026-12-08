# Kiến trúc và kế hoạch nâng cấp SneakerShop

## Kiểm kê trước khi sửa

| Thành phần | Hiện trạng |
| --- | --- |
| Web và API | Web dùng session và CSRF. API dùng Sanctum cho hồ sơ, giỏ, yêu thích, đơn và đánh giá. Catalog, danh mục và thương hiệu công khai. |
| Xác thực và quản trị | Hai AuthController, middleware admin, quyền qua users.is_admin. Module người dùng đã có danh sách phân trang. |
| Dữ liệu | Migration nền chứa users/session, cache, jobs, catalog, SKU, giỏ, đơn, ảnh chụp SKU, review, wishlist, token và hồ sơ. |
| Catalog | Product thuộc danh mục, thương hiệu, có ảnh, SKU và review. ProductService cập nhật SKU và dùng soft delete. Catalog web lọc size/màu trên cùng SKU. |
| Giỏ và đơn | CartService khoá user và SKU. OrderService khoá giỏ/sản phẩm/SKU, lấy giá SKU, trừ kho, lưu ảnh chụp SKU, xoá dòng giỏ và gửi thông báo. |
| Trạng thái trước nâng cấp | pending, processing, completed, cancelled. OrderStatusService có xử lý → hoàn thành và hủy → xử lý. Kỳ vọng gốc cho hai thao tác này sẽ được giữ nguyên khi chạy lại. |
| Review và wishlist | ReviewService dùng ràng buộc user–product duy nhất. WishlistService khoá user, bảng wishlist có unique user–product. Web guest hiện cần đăng nhập. |
| Cache | CacheService lưu cache danh mục, thương hiệu, catalog, trang chủ và chi tiết, có invalidation từ admin. |
| Giao diện | Blade layout storefront/admin, card, modal, toast, chatbot và chuông. CSS/JS qua Vite. |
| Chat, queue và thông báo | ChatbotController gọi SneakerAIService với catalog DB. OrderNotifications gửi email/broadcast. Echo/Reverb có kênh private admin và chủ đơn. Có schema hàng đợi. Dashboard có Chart.js. |
| Git và QA | git status báo “not a git repository”. Workbook và CSV cũ ở qa/final-acceptance-after-fix. Báo cáo cũ ghi 381 Đạt, 2 Bị chặn, 64 PHPUnit và 250 lượt Chromium. |

## Cô lập dữ liệu

MySQL 8.4.3 TCP 3307 đã xác minh datadir thuộc qa/mysql-data. Tạo riêng sneakershop_upgrade_http và sneakershop_upgrade_phpunit. Dùng SELECT đọc mã màu và tổng số đơn theo trạng thái trên Laragon 3306. Chụp hash .env và workbook trước khi sửa.

## Thứ tự triển khai

1. Thu gọn header, dùng accordion cho truy vấn hiện có, gộp alias khi mã màu trùng. Test catalog và viewport.
2. Mở rộng OrderStatusService với mốc xác nhận, hủy và bảng sự kiện. Thêm POST của chủ đơn để nhận, hủy và mua lại. Giữ completed lịch sử, đưa khỏi số liệu xác nhận hai phía.
3. Mở rộng controller người dùng, nối wishlist session với đăng nhập, thêm hội thoại, trang hỗ trợ và FAQ. Kiểm tra các phiên độc lập.
4. Thêm cấu hình khuyến mãi, mã, lượt dùng, hạng và ledger. Dùng chung báo giá ở web/API và khoá lượt dùng trong transaction đặt đơn.
5. Thêm phiên/lượt xem và audit log. Tích hợp dashboard bằng truy vấn gộp.
6. Chạy lại testcase với kỳ vọng gốc, đối chiếu Excel/CSV/log, ghi riêng dịch vụ bị chặn.
