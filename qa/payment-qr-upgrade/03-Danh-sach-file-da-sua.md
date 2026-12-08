# Các file thay đổi

| Phạm vi | File |
| --- | --- |
| Cấu hình OCR và demo | config/payment.php, .env.example |
| Migration | database/migrations/2026_11_30_000001_create_order_payment_receipts_table.php |
| Payment và biên lai | app/Models/OrderPayment.php, app/Models/OrderPaymentReceipt.php |
| Dịch vụ | app/Services/OrderPaymentService.php, app/Services/PaymentReceiptOcr.php, app/Services/PaymentReceiptVerificationService.php |
| HTTP và route | app/Http/Controllers/CheckoutController.php, app/Http/Controllers/BankTransferController.php, app/Http/Controllers/Admin/PaymentController.php, routes/web.php |
| Checkout và trang khách | resources/views/checkout/index.blade.php, resources/views/checkout/success.blade.php, resources/views/orders/bank-transfer.blade.php, resources/views/orders/payment.blade.php |
| Trang quản trị | resources/views/admin/orders/index.blade.php, resources/views/admin/orders/transfers.blade.php, resources/views/admin/orders/payment.blade.php |
| CSS và JavaScript | resources/css/app.css, resources/js/app.js, resources/js/payment.js |
| Hồi quy | tests/Feature/OrderPaymentsTest.php |
| Tài nguyên sinh | public/build/manifest.json và đầu ra Vite |

Báo cáo và bằng chứng nằm trong qa/payment-qr-upgrade. Các fixture, khóa ứng dụng QA và adapter Windows OCR chỉ dùng trong runtime kiểm thử bị loại khỏi Git.
