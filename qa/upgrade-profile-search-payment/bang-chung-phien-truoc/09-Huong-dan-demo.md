# Kịch bản demo

1. Trên QA, chuẩn bị hai tài khoản thường và đạt VIP. Fixture tạo sổ giao dịch mô phỏng cho tài khoản QA theo ngưỡng thật của cấp. Vào hồ sơ, kiểm đủ thống kê, chọn một ảnh và lưu. Thử chế độ reduced motion để thấy gradient tĩnh.
2. Bấm icon tìm kiếm rồi chọn **Tìm bằng ảnh** trên mobile. Dùng ảnh Pegasus trong danh mục. Cho xem preview, kết quả trùng và liên kết mở chi tiết. Dùng một ảnh màu đơn để xem trạng thái không có kết quả.
3. Mở **Hỗ trợ → Hỏi trợ lý AI**. Nhập “Tìm giày Nike” hoặc “Tôi muốn giày Nike màu trắng dưới 2 triệu”. Trợ lý in SKU hiện có hoặc báo chưa tìm thấy theo bộ lọc. Hỏi cách xem đơn và cách thanh toán. Hỏi thời tiết rồi thử chuyển câu hỏi sang hộp thoại nhân viên.
4. Admin mở **Đơn hàng → Cấu hình chuyển khoản** trên QA và dùng tài khoản mô phỏng. Kiểm tra radio COD và chuyển khoản. Tạo đơn chuyển khoản, đọc tham chiếu `SNK` và hạn giữ. Thao tác **Tôi đã chuyển khoản** chỉ chuyển sang Chờ xác minh.
5. Admin dùng số tiền và nội dung trên sao kê mô phỏng cùng mã giao dịch QA. Thử số tiền sai, sau đó xác minh đúng. Hiện Đã thanh toán và đơn vẫn ở Chờ xác nhận. Với COD, tạo đơn để xem Chờ thu COD và xác nhận thu tiền từ bước Đang giao hoặc sau đó.
6. Thử một đơn chuyển khoản chưa Paid hết hạn trên MySQL QA với lệnh scheduler. Kiểm bảng tồn và nhật ký. Khi khách báo chuyển tiền sau hạn, dùng kênh hỗ trợ để đối soát thủ công.

Chi tiết kết quả và đường dẫn ảnh ở [bằng chứng kiểm thử](07-Bang-chung-kiem-thu.md).
