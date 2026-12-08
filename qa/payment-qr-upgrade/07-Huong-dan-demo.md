# Hướng dẫn chạy và demo

## Chuẩn bị trên QA

1. Xác minh Laravel thực sự kết nối schema QA. Chạy php artisan migrate trên QA.
2. Bật phương thức ở /admin/thanh-toan. Nhập tên ngân hàng, chủ tài khoản, số tài khoản mô phỏng, mã BIN VietQR và thời gian giữ hàng. Không dùng tài khoản nhận tiền thật để demo.
3. Cài Tesseract trên máy chủ, kèm dữ liệu vie và eng. Kiểm tra bằng tesseract --list-langs. Trên Windows, đặt PAYMENT_RECEIPT_OCR_BINARY thành đường dẫn tuyệt đối tới tesseract.exe mà tiến trình PHP có thể chạy. [Cài Tesseract](https://tesseract-ocr.github.io/tessdoc/Installation.html)
4. Nếu dùng cấu hình cache, nạp lại cấu hình cho worker QA sau khi đổi biến. Giữ mailer nội bộ và chọn ứng dụng QA riêng.

## Chế độ bình thường

Đặt PAYMENT_RECEIPT_DEMO_AUTO_APPROVE=false. Tạo đơn chuyển khoản, xem QR và gửi ảnh mẫu. OCR khớp hoặc yêu cầu hỗ trợ thủ công dẫn đến chờ xác minh. Mở Quản lý đơn hàng → Thanh toán chuyển khoản → Đối soát. Nhập dữ liệu sao kê mô phỏng và xác nhận đã nhận tiền. Khách đang ở trang QR sẽ đến trang thành công rồi về trang chủ sau khoảng 5 giây.

## Chế độ demo tự duyệt

Dùng APP_ENV=qa hoặc demo trên tiến trình QA. Đặt PAYMENT_RECEIPT_DEMO_AUTO_APPROVE=true và PAYMENT_RECEIPT_DEMO_DATABASE bằng đúng DB_DATABASE của QA. Tạo ảnh mẫu có hai dòng dễ đọc, ví dụ Amount: 1850000 VND và Reference: SNK… lấy từ đơn QA. Nếu đồng thời đúng số tiền và reference, ứng dụng chuyển payment sang paid và mở trang thành công. Đổi một trong hai giá trị để thấy đơn giữ nguyên trạng thái chưa thanh toán.

Khi quay về môi trường thường, đặt PAYMENT_RECEIPT_DEMO_AUTO_APPROVE=false. Không sửa .env thật để thử demo trên database chính.

Lượt QA trong workspace dùng cổng 8216 cho normal mode và cổng 8217 cho demo. Demo đã kiểm bằng adapter OCR Windows trong runtime QA. Fixture khách và admin dùng địa chỉ .test. [Kết quả QA](04-Ket-qua-test.md)
