# Thay đổi database

Migration 2026_11_30_000001_create_order_payment_receipts_table thêm bảng order_payment_receipts.

| Nhóm | Cột và ràng buộc |
| --- | --- |
| Quan hệ | order_id liên kết order_payments.order_id. Một payment lưu nhiều lần gửi ảnh. |
| Ảnh | path sinh ngẫu nhiên, image_digest SHA-256 của PNG chuẩn hóa. Cả hai có unique index. |
| OCR | ocr_amount, ocr_reference, ocr_transaction_digest, ocr_observed_at và hai cờ đối chiếu tài khoản/ngân hàng. Các trường này có thể null. |
| Quy trình | result, uploaded_at, manual_review, rejected_at, rejected_by. |
| Xác nhận | verified_at, verified_by và bank_transaction_digest tiếp tục thuộc order_payments. |

Migration không viết lại đơn, payment, bank setting hoặc reference cũ. Rollback chỉ gỡ bảng mới. Nếu rollback sau khi đã nhận biên lai, sao lưu metadata và ảnh tương ứng để giữ hồ sơ đối soát.

Đã chạy migrate, rollback một bước và migrate lại trên MySQL QA 8.4.3, cổng 3307. Origin kiểm thử dùng schema sneakershop_qa_payment_qr riêng. Không áp dụng migration vào database chính. [Migrate](evidence/phpunit-retest-migrate.log) · [Rollback](evidence/phpunit-retest-rollback.log) · [Migrate lại](evidence/phpunit-retest-remigrate.log)
