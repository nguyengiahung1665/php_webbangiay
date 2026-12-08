# Tiến độ SneakerShop

- Đợt 1 hoàn tất hồ sơ, ảnh đại diện và cờ VIP. Kiểm 11/11 ca liên quan trước hồi quy.
- Đợt 2 có FAQ và tư vấn SKU theo dữ liệu shop, chuyển tiếp chat. Kiểm 11/11 ca liên quan. Kỳ vọng Gemini của bộ cũ được giữ lại để báo sai biệt.
- Đợt 3 có tìm ảnh catalog bằng GD. Lập chỉ mục 10 hàng ảnh QA. Bộ ảnh gốc, ảnh nén và âm tính cho kết quả 20/20.
- Đợt 4 có COD, chuyển khoản thủ công, thời hạn giữ hàng, xác minh riêng và audit. 29/30 ca theo nhóm qua assertion, sai biệt API trạng thái có từ lần trước.
- Đợt 5 đã chạy đủ 114 ca PHPUnit và 8 ca Chromium. Các ca mới đạt 24, bị chặn 1 và chưa chạy 1. Xem kết quả và giới hạn tại [bằng chứng](07-Bang-chung-kiem-thu.md).

Ba migration chạy trên MySQL QA. Cấu hình ngân hàng thật cần được duyệt trước khi sử dụng và scheduler phải hoạt động trước khi mở chuyển khoản. QR động chưa tích hợp vì môi trường chặn tải thư viện. Chuyển khoản tiền thật chưa được thử.
