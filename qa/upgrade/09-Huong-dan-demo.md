# Demo SneakerShop trên dữ liệu QA

1. Mở `http://127.0.0.1:8191` trong cửa sổ khách. Kiểm ba liên kết trên header và mở nhiều nhóm lọc. Trên mobile, mở drawer Bộ lọc. Thêm một sản phẩm yêu thích, đăng ký rồi mở lại wishlist.
2. Ở phiên khách A, thêm một SKU còn hàng và đặt COD. Ở phiên admin riêng, chuyển lần lượt Đã xác nhận → Đang xử lý → Đang giao → Đã giao hàng. Trở lại chi tiết đơn của khách và chọn Tôi đã nhận được hàng. Xem tab Đã giao và lịch sử ở admin. Dùng khách B khác tài khoản để kiểm liên kết riêng tư.
3. Tạo một đơn đang chờ, mở Hủy đơn hàng và thử lý do Khác. Sau khi hủy, mở Đơn đã hủy và bấm Mua lại để xem SKU trong giỏ. Giỏ sử dụng giá hiện tại.
4. Từ Hỗ trợ, gửi tin cho shop. Admin mở Hỗ trợ, lọc Chưa đọc, trả lời rồi đánh dấu giải quyết. Quay lại phiên khách để thấy kết quả qua polling. Ở Hỏi trợ lý AI, hỏi cách hủy đơn hoặc chính sách đổi trả để xem FAQ và chuyển sang nhân viên.
5. Trong admin, tạo chương trình có mã và một lượt dùng. Cấu hình hạng Bạc thử nghiệm với một đơn hoàn tất và 5% giảm. Chọn đủ điều kiện trước khi làm bước Dùng mã và thử tiếp bằng tài khoản khác.
6. Từ admin, kiểm danh sách người dùng, lịch sử mua và khóa/mở khóa một tài khoản thử. Mở Dashboard để đối chiếu lượt xem và đơn hai phía. Mở Nhật ký hoạt động, chọn sự kiện hủy, hoàn kho, khóa hoặc lưu khuyến mãi.

Tài khoản mẫu đến từ seeder trên schema QA. Có thể tạo khách A/B bằng chức năng đăng ký. Đăng nhập từ các profile trình duyệt độc lập để giữ phiên từng vai trò.
