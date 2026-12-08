# Kết quả kiểm thử thanh toán QR

| Hạng mục | Kết quả | Bằng chứng |
| --- | --- | --- |
| MySQL QA 8.4.3 | Migrate, rollback một bước và migrate lại thành công | [Migration QA](evidence/phpunit-final-migrate.log) · [Rollback](evidence/phpunit-final-rollback.log) · [Migrate lại](evidence/phpunit-final-remigrate.log) |
| PHPUnit | 121/121 ca, 1.508 assertions, 0 thất bại và 0 lỗi | [Lượt cuối](evidence/phpunit-final.log) · [JUnit](evidence/phpunit-final-junit.xml) |
| Build | Vite 8.1.5 thoát 0. QA tải đúng CSS và JS theo manifest mới | [Build](evidence/vite-final-build.log) · [Xác minh asset](evidence/build-verification.json) |
| Trình duyệt QA thường | 8 kiểm tra qua. COD, link hủy countdown, QR động, sao chép, xem trước ảnh, CSRF 419, cách ly khách 404 và admin đối soát | [Kết quả trình duyệt](evidence/browser-qa.json) |
| OCR QA demo | 3/3 ảnh tổng hợp. Sai số tiền và sai reference giữ awaiting_transfer. Khớp cả hai sang paid, đến success và về trang chủ | [Kết quả OCR](evidence/browser-demo-ocr.json) · [Đối chiếu DB](evidence/demo-db-observations.txt) |
| Responsive | QR và trang success vừa ở 1440×900, 1024×768, 768×1024, 390×844 và 320×568. Đã kiểm giảm chuyển động và liên kết về trang chủ khi tắt JS | [Số đo trình duyệt](evidence/responsive-final.json) |
| TestSprite | 6 ca bị chặn trước khi có Run ID | [TestSprite](05-TestSprite.md) |

PHPUnit đối chiếu trường BIN, tài khoản, số tiền và reference trong payload QR. Ca tạo đơn kiểm client không đổi được giá/reference/trạng thái và gửi lại cùng checkout key không tạo đơn thứ hai. Hồi quy biên lai có JPEG, PNG, WebP, file giả, quá 5 MB, trùng ảnh, khác chủ, OCR không đọc được, sai số tiền/reference, từ chối và xác minh admin lặp. Không dùng app ngân hàng để quét hoặc thực hiện chuyển tiền trong lượt này.

Tesseract CLI chưa có trên máy QA và mạng phiên không tải được dữ liệu ngôn ngữ. Demo dùng OCR Windows có sẵn qua adapter QA độc lập. Engine mặc định của ứng dụng vẫn là Tesseract. Trình duyệt QA thường đã kiểm luồng dự phòng khi engine không đọc được và admin đối soát mô phỏng. [Windows OCR](https://learn.microsoft.com/en-us/uwp/api/windows.media.ocr.ocrengine)

Lượt PHPUnit đầu phát hiện cả ba ca đọc OCR bị ảnh hưởng vì mất xuống dòng khi chuẩn hóa tiếng Việt. Lượt tiếp theo còn một ca production trả 419 do fixture thiếu CSRF. Đã sửa chuẩn hóa và bổ sung token hợp lệ trong fixture. Lượt cuối qua toàn bộ. [Lượt đầu](evidence/phpunit.log) · [Lượt sau](evidence/phpunit-retest.log)

Ảnh minh họa QA gồm [QR desktop](evidence/screenshots/qr-1440x900.png), [QR 320 px](evidence/screenshots/qr-320x568.png), [preview mobile](evidence/screenshots/receipt-preview-390x844.png), [đối soát admin](evidence/screenshots/admin-review-1440x900.png), [demo thành công](evidence/screenshots/demo-ocr-success-390x844.png) và [success 320 px](evidence/screenshots/success-320x568.png).
