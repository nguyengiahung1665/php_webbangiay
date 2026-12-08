# Kiến trúc nâng cấp SneakerShop

## Hồ sơ

`ProfileController` đọc đơn đã xác nhận hai phía, wishlist và sổ `loyalty_ledger` theo người đăng nhập. `LoyaltyService` quyết định hạng từ số đơn và chi tiêu đã ghi nhận. Cờ `is_vip` thuộc cấu hình cấp. Ảnh đại diện được giải mã, cắt vuông, mã hóa lại JPEG và lưu trên disk private theo mã khách và UUID. Endpoint đọc ảnh dùng phiên đăng nhập, trả JPEG và cho giao diện hiện ký tự mặc định khi thiếu ảnh.

## Trợ lý

Endpoint giữ luồng FAQ, lọc SKU và chuyển sang nhân viên. Cùng một SKU phải thỏa mãn giá sau ưu đãi, size, màu và tồn. Khoảng giá dùng số tiền VND và lời đáp có đường dẫn công khai. FAQ thanh toán đọc cấu hình phương thức đang mở. Chế độ tự động chạy bằng quy tắc và truy vấn MySQL. Tin nhắn bị giới hạn độ dài, tần suất và lọc nội dung nhạy cảm. Thống kê hỗ trợ lưu chủ đề và kết quả xử lý.

## Tìm ảnh

GD lấy hướng tương phản ở lưới 9×9 và màu ở lưới 4×4. SHA-256 ưu tiên ảnh nguyên bản. Tìm kiếm dùng đặc trưng đã lưu và giới hạn sản phẩm công khai có SKU bán được. Quản trị cập nhật chỉ mục khi đổi ảnh hay trạng thái. Kiểm tra đường dẫn nguồn còn khớp để bỏ chỉ mục cũ. Tệp tải lên dùng vùng tạm PHP.

Perceptual hash phù hợp với ảnh catalog trùng, thu nhỏ, nén và chỉnh nhẹ. Embedding cần mô hình thị giác và môi trường suy luận có thể vận hành trên Windows, thêm chi phí tài nguyên và quy trình cập nhật vector. Phiên này dùng GD sẵn có. Độ chính xác chưa được đo trên ảnh chụp từ góc khác. Chỉ mục hiện đọc ảnh JPEG, PNG, WebP từ disk public trong thư mục sản phẩm. Ảnh từ xa cần có bản media cục bộ được quản trị đưa vào catalog.

## Thanh toán

`OrderService` chốt đơn, tổng tiền và đặt giữ tồn trong giao dịch khóa khách, giỏ, sản phẩm và SKU. `OrderPaymentService` lưu số tiền cùng bản chụp cấu hình nhận tiền, khóa khi xác minh, chặn giao dịch trùng và ghi sự kiện/audit. `PaymentQr` tạo PNG cục bộ từ BIN và tài khoản của bản chụp, tổng VND và tham chiếu đơn đã lưu. Mã dùng cho thao tác điền lệnh chuyển. Admin xác nhận theo sao kê. Giao hàng vẫn theo workflow hai phía. Bộ mã hóa QR phục vụ payload thanh toán trên PHP/GD. [Đặc tả NAPAS QR Switching](https://www.kiemtrabank.com/documents/QR_Format_T%26C_v1.5.2_EN_102022.pdf) · [EMVCo QR Codes](https://www.emvco.com/emv-technologies/qr-codes/)