# Báo cáo nghiệm thu SneakerShop

**CHƯA ĐỦ ĐIỀU KIỆN NGHIỆM THU**

TestSprite chưa khởi chạy được nhóm smoke và không cấp Run ID. ENV-001 chặn tiêu chí nghiệm thu trình duyệt. Toàn bộ hồi quy Laravel và build đã chạy lại trên phạm vi nêu dưới đây.

## Môi trường

Laravel 13.20.0, PHP 8.3.30, MySQL QA 8.4.3 trên 3307. Origin dùng cho QA là http://127.0.0.1:8206 với schema sneakershop_upgrade_http. Cổng 8000 chỉ xác minh /up. TestSprite CLI 0.18.0, MCP xác thực được và tunnel chưa thiết lập. [Tiền kiểm](01-Tien-kiem.md)

## Testcase

| Trạng thái | Số ca |
| --- | ---: |
| Đạt | 0 |
| Không đạt | 0 |
| Bị chặn | 5 |
| Chưa chạy | 562 |
| Không áp dụng | 1 |
| **Tổng** | **568** |

## Theo nhóm

| Phạm vi | Đạt | Không đạt | Bị chặn | Chưa chạy | Không áp dụng |
| --- | ---: | ---: | ---: | ---: | ---: |
| Guest | 0 | 0 | 0 | 6 | 0 |
| Authentication | 0 | 0 | 0 | 15 | 0 |
| Products | 0 | 0 | 0 | 38 | 0 |
| Image Search | 0 | 0 | 0 | 9 | 0 |
| Wishlist | 0 | 0 | 0 | 5 | 0 |
| Cart | 0 | 0 | 0 | 9 | 0 |
| Checkout | 0 | 0 | 0 | 8 | 1 |
| Payment | 0 | 0 | 0 | 11 | 0 |
| Orders | 0 | 0 | 0 | 21 | 0 |
| Customer | 0 | 0 | 0 | 32 | 0 |
| Chat | 0 | 0 | 0 | 7 | 0 |
| AI | 0 | 0 | 0 | 11 | 0 |
| Admin | 0 | 0 | 0 | 48 | 0 |
| Security | 0 | 0 | 0 | 18 | 0 |
| UI/UX | 0 | 0 | 0 | 324 | 0 |
| Smoke | 0 | 0 | 5 | 0 | 0 |

## Lỗi

| Phạm vi | Critical | High | Medium | Low |
| --- | ---: | ---: | ---: | ---: |
| Lỗi ứng dụng xác nhận trong lượt này | 0 | 0 | 0 | 0 |
| Sự cố môi trường kiểm thử | 0 | 1 | 0 | 0 |

ENV-001 ghi riêng lỗi quyền CLI và runner MCP ảnh hưởng cùng một cổng nghiệm thu. [Danh sách lỗi](03-Danh-sach-bug.csv) · [Bằng chứng TestSprite](04-Bang-chung-TestSprite.md)

## Backend và build

116/116 ca, 1.371 assertions ở lần chạy lại trên MySQL scratch. Vite build thành công và CSS/JS đang phục vụ khớp bản build hiện tại. Các ca đồng thời hai kết nối chưa có chứng cứ mới. [Hồi quy và build](07-Bao-cao-regression.md)

## Điểm tiếp tục

Đối chứng testsprite.cmd auth status và testsprite.cmd project list trong PowerShell Windows thông thường. Nếu CLI truy cập được project, xác nhận environment loopback trỏ đúng cổng QA 8206 trước khi chạy smoke. Nếu vẫn dùng MCP, trước tiên cần runner và cấu hình có thể truy cập từ phiên chạy. [Tiến độ tiếp tục](TIEN-DO.md)
