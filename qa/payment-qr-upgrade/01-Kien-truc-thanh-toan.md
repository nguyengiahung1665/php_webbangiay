# Kiến trúc thanh toán chuyển khoản

## Tạo đơn và VietQR

Checkout tiếp tục gọi OrderService. Transaction hiện có chốt giá, phí, khuyến mãi hoặc loyalty, tạo đơn, payment record và các dòng hàng, giữ tồn kho và cập nhật giỏ hàng. Trường orders.total_price trong schema hiện tại là số tiền cuối cùng. Giá và trạng thái do client gửi không tham gia phép tính.

OrderPaymentService lấy thông tin ngân hàng từ cấu hình quản trị. Số tài khoản và chủ tài khoản được mã hóa trong DB. Mỗi đơn lưu snapshot mã hóa để các chỉnh sửa ngân hàng sau đó không thay đổi QR đã cấp.

Đơn mới nhận reference SNK kèm 16 ký tự hex sinh từ 8 byte ngẫu nhiên. Unique index hiện có bảo đảm tính duy nhất. Reference cũ được giữ và vẫn dùng khi tạo QR hoặc đối chiếu.

PaymentQr tạo PNG ngay trên máy chủ bằng GD. Payload VietQR chứa BIN, số tài khoản, VND, số tiền và reference của payment record. Không cần kết nối dịch vụ QR hoặc lưu ảnh QR theo đơn. Khi thiếu BIN hoặc GD, trang vẫn hiện thông tin chuyển khoản thủ công. [Tài liệu kỹ thuật NAPAS](https://developer.napas.com.vn/files/assets/files/Techspec_NapasCore_v1.1.pdf)

## Biên lai và đối soát

- Chủ đơn mở /don-hang/{id}/thanh-toan để xem QR, sao chép thông tin và gửi ảnh JPEG, PNG hoặc WebP.
- Ảnh được kiểm MIME, giải mã raster và mã hóa lại thành PNG. Bộ đọc OCR chạy cục bộ, nhận đường dẫn ảnh riêng và có timeout 10 giây. Engine mặc định là Tesseract với vie+eng. [Tesseract CLI](https://tesseract-ocr.github.io/tessdoc/Command-Line-Usage.html)
- PaymentReceiptVerificationService đọc số tiền có nhãn, nội dung theo reference và mã giao dịch nếu có. Số tiền được so theo integer VND. Reference được so khớp chính xác sau khi chuẩn hóa hoa/thường và dấu phân cách. Tài khoản và tên ngân hàng nếu đọc được chỉ lưu kết quả so với snapshot. Thời gian ảnh có thể lưu nếu đọc được đúng mẫu.
- Normal mode đưa ảnh khớp vào awaiting_verification. Khách có thể yêu cầu kiểm tra thủ công khi kết quả đọc ảnh chưa khớp. Admin xác minh số tiền và giao dịch thực tế từ sao kê, hoặc từ chối biên lai để khách gửi lại.
- Demo chỉ tự duyệt khi bật cấu hình, môi trường thuộc qa/demo/testing, schema khớp tên QA chỉ định và OCR khớp cả số tiền lẫn reference. Hành động demo ghi audit hệ thống. Payment và trạng thái giao hàng tách biệt.
- COD đến trang thành công sau khi tạo đơn. Chuyển khoản chỉ đến trang đó khi payment là paid. Khi trang QR còn mở, trình duyệt kiểm tra trạng thái để tự điều hướng sau đối soát. Trang thành công đếm 5 giây rồi về trang chủ. Chọn một liên kết trên trang sẽ hủy bộ đếm.

OCR có thể đọc sai hoặc bỏ qua ảnh bị mờ, bố cục lạ hay số tiền không có nhãn. Phần đối chiếu ảnh giúp giảm thao tác nhập liệu. Xác nhận tiền thực nhận trong normal mode dựa vào sao kê.
