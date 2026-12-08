# Danh sách file đã sửa

Không có metadata Git trong checkout. Danh sách dưới ghi các file được sửa trong lượt tiếp tục. Bản kiểm kê của phiên trước giữ trong thư mục lịch sử. [Kiểm kê phiên trước](bang-chung-phien-truoc/03-Danh-sach-file-da-sua.md)

| Nhóm | File |
| --- | --- |
| Hồ sơ | `tests/Feature/MembershipProfileTest.php` |
| Trợ lý | `app/Services/CatalogAssistant.php`, `app/Services/SupportFaq.php`, `resources/views/components/chatbot.blade.php`, `tests/Feature/CatalogAssistantTest.php` |
| Tìm ảnh | `tests/Feature/VisualSearchTest.php` |
| VietQR | `app/Services/PaymentQr.php`, `app/Models/BankTransferSetting.php`, `app/Services/OrderPaymentService.php`, `app/Http/Controllers/Admin/PaymentController.php` |
| Giao diện chuyển khoản | `resources/views/admin/orders/payment-settings.blade.php`, `resources/views/orders/payment.blade.php`, `resources/css/app.css` |
| Migration mới | `database/migrations/2026_11_26_000001_add_vietqr_bin_to_bank_transfer_settings.php` |
| Hồi quy | `tests/Feature/AcceptanceContractsTest.php`, `AcceptanceRegressionTest.php`, `AcceptanceValidationTest.php`, `MySqlCompatibilityTest.php`, `OrderPaymentsTest.php` |
| Cấu hình kiểm thử | `phpunit.xml` dùng schema QA từ profile đã xác minh khi biến môi trường có giá trị. PHP test vẫn kiểm tra host, cổng và danh sách schema QA. |
| QA | Hồ sơ bằng chứng lượt chạy, script Chromium/API, bộ so sánh QR độc lập, CSV và workbook trong `qa/upgrade-profile-search-payment` |
| Asset build | Kết quả Vite mặc định ở `public/build`, gói tách biệt phục vụ Reverb QA ở `public/qa-feature-build` |