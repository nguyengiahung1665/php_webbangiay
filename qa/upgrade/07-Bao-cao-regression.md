# Báo cáo hồi quy SneakerShop

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
| Bộ gốc | 383 | 365 | 16 | 2 | 0 |
| Bổ sung | 48 | 46 | 0 | 2 | 0 |
| Cộng | 431 | 411 | 16 | 4 | 0 |

Bộ đầu vào có đúng 383 mã FA và giữ nguyên kỳ vọng trong workbook gốc. Kết quả là bằng chứng của lần nâng cấp này. Ca chưa đủ bằng chứng mang trạng thái Chưa chạy. [Kết quả CSV](04-Ket-qua-testcase.csv)

## Kiểm thử tự động

- PHPUnit MySQL chạy 100 ca, 97 đạt, 3 không đạt, 1122 assertion. [JUnit](evidence/regression-phpunit.xml)
- Ba ca PHPUnit giữ nguyên kỳ vọng chuyển thẳng từ chờ xác nhận sang xử lý, phục hồi đơn đã hủy hoặc hoàn tất trực tiếp. Quy trình mới yêu cầu đi qua các bước giao và nhận. Bộ browser cũng giữ nguyên các kỳ vọng cũ về dropdown Thương hiệu, bộ lọc mở sẵn, wishlist yêu cầu đăng nhập và cách tính doanh thu lịch sử.
- `test_tc_ao_003_005_007_and_admin_acl`
- `test_tc_ao_006_restore_rolls_back_all_lines_and_cancel_is_idempotent`
- `test_sanctum_token_authenticates_an_api_request_on_mysql`
- Hai tiến trình HTTP kiểm thử giành SKU cuối, giành lượt mã cuối, checkout trùng và hủy đồng thời. [Luồng Chromium/MySQL](evidence/upgrade-flows.json) · [Queue và retry](evidence/queue-smoke.json)
- Reverb và Mailpit đã kiểm bằng luồng giao mới. QA phát hiện lỗi trả chuỗi MAIL_URL rỗng, đã chuẩn hóa thành null để dùng cấu hình SMTP theo host/cổng. [Bằng chứng dịch vụ](evidence/real-services.json)
- Gemini thật thiếu khóa QA. Các ca kiểm cấu trúc catalog gửi Gemini dùng nhà cung cấp mô phỏng, và nhánh lỗi lưu ảnh được tạo trong profile giả lỗi cục bộ. TestSprite bị chặn ở quyền đọc cấu hình. [Gemini mô phỏng](evidence/regression-retry/bot.ndjson) [Kết quả lỗi và điểm chặn](05-Danh-sach-loi.csv)
- Lượt có viewport trong nhật ký phát lại bộ cũ được tổng hợp bên dưới. 250/250 là mốc trước nâng cấp.

| Viewport | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: |
| 1440×900 | 70 | 2 | 0 | 0 |
| 1024×768 | 46 | 2 | 0 | 0 |
| 768×1024 | 46 | 2 | 0 | 0 |
| 390×844 | 52 | 2 | 0 | 0 |
| 320×568 | 52 | 2 | 0 | 0 |
