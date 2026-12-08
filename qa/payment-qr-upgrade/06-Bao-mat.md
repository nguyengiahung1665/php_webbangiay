# Bảo mật thanh toán

- Route xem QR, polling, gửi và đọc biên lai giới hạn theo chủ đơn. Admin cần quyền quản trị để mở ảnh và đối soát. Tham số URL chỉ liên kết order ID và receipt ID, còn đường dẫn tệp do backend sinh.
- Gửi ảnh dùng POST và CSRF. Giới hạn 5 MB, MIME, giải mã raster và giới hạn kích thước ngăn tệp không hợp lệ. Bản lưu PNG được mã hóa lại và phục vụ trong vùng riêng qua đường dẫn có xác thực, no-store và nosniff.
- Ứng dụng giữ metadata qua danh sách trường cố định. Không ghi toàn bộ nội dung OCR, thông tin tài khoản OCR hoặc mã giao dịch thô. SHA-256 bảo vệ đối chiếu trùng ảnh đã chuẩn hóa hoặc mã giao dịch, còn ảnh gốc giao dịch được thay bằng PNG chuẩn hóa lưu riêng.
- Unique index và row lock ngăn trùng receipt và xác minh lặp. Tệp mới được dọn khi transaction thất bại. Đối soát thật dùng mã giao dịch sao kê với unique index hiện có. Dấu vân tay ảnh có thể khác nếu ảnh bị sửa, vì vậy normal mode yêu cầu kiểm tra nguồn tiền thực nhận.
- Trạng thái paid do backend quyết định. Demo có cờ mặc định tắt, kiểm môi trường và kiểm tên schema. Demo không nhận cấu hình từ request.
- Khi hết hạn giữ hàng, chính sách hiện có tiếp tục hủy giữ tồn của đơn chưa thanh toán. Nếu đã chuyển sau hạn, khách được hướng dẫn liên hệ cửa hàng để xử lý.
- Bằng chứng HTTP QA đã ghi thiếu CSRF trả 419 và khách khác bị 404 khi xem QR hoặc gửi biên lai. PHPUnit kiểm thêm việc không xem được ảnh khác chủ, fake image, quá dung lượng, upload lại, đối soát lặp và cấu hình production.

[Kiểm tra trình duyệt QA](evidence/browser-qa.json) · [Hồi quy PHPUnit](evidence/phpunit-final-junit.xml)
