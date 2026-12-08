# Kiến trúc nâng cấp SneakerShop

- Hồ sơ dùng web auth hiện có và sổ giao dịch LoyaltyService. Cờ VIP thuộc cấu hình cấp, mặc định tắt. Kiểm tra ảnh bằng GD, phục vụ avatar riêng qua phiên đăng nhập.
- Trợ lý giữ endpoint và chuyển tiếp chat. FAQ và truy vấn SKU đang bán tạo câu trả lời có thể đối chiếu. Các câu không nhận diện sẽ được chuyển cho nhân viên.
- Tìm kiếm ảnh tận dụng GD hiện có trên Laragon. So sánh vân tay cảm nhận với thumbnail và gallery cục bộ đã lập chỉ mục. Embeddings cần runtime và mô hình thị giác chưa có sẵn. Chế độ này tập trung vào các bản sao và ảnh chỉnh nhẹ.
- Thanh toán dùng OrderService và giao dịch khóa kho hiện có. Bản ghi thanh toán riêng, đối soát thủ công, hạn giữ hàng khi bật chuyển khoản, khóa khi xác minh và audit log.
- MySQL QA sử dụng cổng 3307, datadir qa/mysql-data và schema sneakershop_upgrade_http, sneakershop_upgrade_phpunit. git status không nhận diện repository tại thư mục dự án.
