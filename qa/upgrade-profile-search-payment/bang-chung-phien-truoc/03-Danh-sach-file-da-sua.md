# Danh sách file đã sửa

Git không nhận diện repository ở thư mục dự án. Danh sách dưới ghi các thay đổi của đợt này.

| Nhóm | Tập tin | Thay đổi |
| --- | --- | --- |
| Hồ sơ | `app/Http/Controllers/ProfileController.php`, `ProfileAvatarController.php`, `LoyaltyController.php`, `Admin/BenefitController.php`, `app/Models/User.php`, `LoyaltyTier.php`, `app/Services/LoyaltyService.php` | Tổng hợp hồ sơ, ảnh riêng tư, lấy hạng và cấu hình VIP |
| Giao diện hồ sơ | `resources/views/profile/{index,loyalty}.blade.php`, `components/account-avatar.blade.php`, `admin/benefits/loyalty.blade.php` | Banner, avatar, thống kê, quyền lợi |
| Trợ lý | `app/Http/Controllers/ChatbotController.php`, `app/Services/CatalogAssistant.php`, `CatalogColors.php`, `SupportFaq.php`, `resources/views/components/chatbot.blade.php` | Xử lý câu theo phạm vi shop, lọc SKU, nối hội thoại |
| Tìm ảnh | `app/Services/RasterImage.php`, `VisualCatalogIndex.php`, `app/Http/Controllers/VisualSearchController.php`, `Admin/ProductController.php`, `resources/views/products/visual-search.blade.php` | Đọc JPEG/PNG/WebP, tìm ảnh, cập nhật chỉ mục khi quản trị |
| Thanh toán | `app/Models/BankTransferSetting.php`, `OrderPayment.php`, `Order.php`, `app/Services/OrderPaymentService.php`, `OrderService.php`, `OrderStatusService.php`, `OrderNotifications.php`, `ActivityJournal.php` | Cấu hình, đối soát, hết hạn, hoàn kho, audit, thông báo |
| Điều phối HTTP | `app/Http/Controllers/CheckoutController.php`, `OrderController.php`, `Api/OrderController.php`, `Admin/OrderController.php`, `Admin/PaymentController.php`, `app/Http/Resources/OrderResource.php`, `bootstrap/app.php` | Endpoint có quyền, dữ liệu trả về và kiểm soát trường nhạy cảm |
| Giao diện thanh toán | `resources/views/checkout/{index,success}.blade.php`, `orders/{index,show,payment}.blade.php`, `admin/orders/{index,show,payment,payment-settings}.blade.php` | Chọn phương thức, hướng dẫn chuyển, đối soát |
| Dùng chung | `routes/{web,console}.php`, `resources/views/layouts/app.blade.php`, `components/icon.blade.php`, `resources/css/app.css`, `resources/js/{app,image-preview}.js` | Điều hướng, asset, uploader, lệnh index và scheduler |
| Migration | `database/migrations/2026_11_23_00000{1,2,3}*` | Ba migration cộng dồn |
| PHPUnit | `tests/Feature/{MembershipProfile,CatalogAssistant,VisualSearch,OrderPayments,UpgradePricing}Test.php` | Thêm nhóm ca mới. Suite loyalty cũ thêm bước xác nhận thu COD và giữ các giá trị kỳ vọng. |
| QA | `qa/upgrade-profile-search-payment/` | Fixture có guard, Chromium, log, ảnh, CSV và Excel |
