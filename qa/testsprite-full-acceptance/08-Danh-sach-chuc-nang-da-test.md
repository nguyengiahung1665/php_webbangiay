# Chức năng đã thực thi

## TestSprite

Số ca thực thi trong runner là 0. SMK-001 đến SMK-005 bị chặn ở bước khởi chạy do ENV-001.

## Hồi quy backend

116 ca Laravel được chạy lại thành công trên MySQL QA scratch. Có các ca đăng nhập, danh mục, catalog filter, ảnh, hồ sơ thành viên, giá, đơn, thanh toán, hỗ trợ, quản trị, phân quyền và audit. Chi tiết từng method test và assertion nằm trong JUnit. [JUnit Laravel](evidence/phpunit-retest-junit.xml)

## Tiền kiểm

Đã xác minh health, kết nối QA, tài khoản QA, HTML của các route chính, một ảnh công khai và tài nguyên Vite sau build. [Tiền kiểm](01-Tien-kiem.md)
