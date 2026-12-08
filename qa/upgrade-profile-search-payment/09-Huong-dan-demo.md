# Kịch bản demo SneakerShop

Chuẩn bị môi trường QA theo runbook, ảnh catalog thật của Pegasus, một khách thường và một khách đã đạt hạng VIP theo sổ loyalty. Bật một cấu hình ngân hàng QA có BIN. Lượt demo sử dụng số tiền và sao kê mô phỏng. [Runbook Laragon](08-Huong-dan-chay-Laragon.md)

1. Mở hồ sơ thường rồi hồ sơ VIP, kiểm tra số đơn và chi tiêu. Mở cấu hình reduced motion ở DevTools để xem banner tĩnh. Chọn, xem trước, lưu rồi xóa avatar.
2. Mở Trợ lý AI. Hỏi “Tôi cần giày Nike màu trắng dưới 2 triệu”. So kết quả với danh mục và giá của SKU. Hỏi cách thanh toán và một chủ đề ngoài phạm vi. Chuyển sang chat nhân viên.
3. Bấm camera trên header. Upload ảnh Pegasus từ catalog. Thử một bản thu nhỏ và một ảnh âm tính. Mở liên kết chi tiết sản phẩm từ kết quả.
4. Tạo một đơn COD và kiểm tra trạng thái **Chờ thu COD**. Tạo đơn thứ hai bằng chuyển khoản, so tổng tiền, nội dung và QR. Bấm **Tôi đã chuyển khoản**, nhận trạng thái **Chờ xác minh**.
5. Mở cùng đơn ở quản trị. Thử sai số tiền để thấy bị từ chối. Nhập dữ liệu sao kê mô phỏng đúng, xác minh, rồi kiểm tra trạng thái đơn giao hàng, payment và audit. Với cấu hình ngân hàng được duyệt, kiểm tra màn hình xem trước lệnh chuyển của ứng dụng ngân hàng trước khi đưa vào sử dụng.