# Bảo mật và phân quyền

- Các ca UI/E2E theo vai trò Guest, Customer A, Customer B và Admin chưa thực thi. Ma trận theo dõi truy cập trực tiếp, cách ly đơn hàng/hồ sơ/chat/wishlist/giỏ, quyền xác minh payment và chuyển trạng thái quản trị.
- Các ca kiểm CSRF, validation upload, hiển thị an toàn của dữ liệu nhập và giới hạn tiết lộ của trợ lý chưa có bằng chứng TestSprite.
- Hồi quy Laravel bao phủ các tình huống kiểm quyền có sẵn như sở hữu đơn, chat chỉ người sở hữu/Admin, khóa tài khoản, nhật ký và cấu hình payment. [JUnit hiện tại](evidence/phpunit-retest-junit.xml)
- Chưa có đánh giá XSS hoặc kiểm thử bảo mật trình duyệt của TestSprite trong lượt này.
