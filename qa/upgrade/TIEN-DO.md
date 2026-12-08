# Tiến độ nâng cấp SneakerShop

## Các đợt triển khai

| Đợt | Nội dung và xác minh |
| --- | --- |
| 1 | Header, accordion, drawer, alias màu, trạng thái cuối. Vite và Chromium ở năm viewport. Ba lỗi ở lượt PHPUnit đầu do profile testing Windows và hợp đồng dữ liệu màu đã được chạy lại. |
| 2 | Luồng giao hai phía, lịch sử, hủy và mua lại. Migration đạt trên QA. PHPUnit kiểm chủ đơn, đúng thứ tự, thao tác lặp và giá SKU. Hai tiến trình HTTP kiểm hủy đồng thời. |
| 3 | Wishlist guest, phiên đăng nhập, module người dùng, chat và AI/FAQ. PHPUnit và Chromium kiểm quyền riêng tư, khóa, gộp nhiều tab và phản hồi polling. |
| 4 | Khuyến mãi, snapshot, khóa lượt mã, ledger, giao diện cấu hình và checkout. PHPUnit và hai tiến trình HTTP kiểm giá và giới hạn. |
| 5 | Tracking, audit, dashboard, đường dẫn riêng tư và tác vụ dọn. PHPUnit kiểm chống lặp, bot/DNT, opt-out và rollback. Chromium kiểm các trang admin ở năm viewport. |
| 6 | Đã chạy Vite, PHPUnit, Chromium, hồi quy nhiều nhóm cũ, Mailpit, Reverb, Gemini mô phỏng, và đối chiếu Excel–CSV. Còn 0 ca mới Chưa chạy và 0 ca mới Không đạt. Kết luận nghiệm thu theo bảng dưới. |

## Kết quả hiện tại

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: | ---: |
| Bộ gốc | 383 | 365 | 16 | 2 | 0 |
| Bổ sung | 48 | 46 | 0 | 2 | 0 |
| Cộng | 431 | 411 | 16 | 4 | 0 |

- Đã đưa 4 migration, 12 bảng mới vào MySQL QA. Có schema mới, schema PHPUnit và bản sao có dữ liệu cũ dùng phát lại. [Migration](02-Thay-doi-database.md)
- Source archive thiếu metadata Git. Danh sách tệp dựa trên những lần ghi trong phiên. Excel gốc và .env có cùng SHA-256 trước và sau phiên. [Tệp đã sửa](03-Danh-sach-file-da-sua.md)
- Lệnh ban đầu bị ngắt vì Windows từ chối nạp profile PowerShell. Tại thời điểm đó chưa có migration nâng cấp. SELECT sau thực thi ghi nhận database chính có 2 đơn completed, 3 tài khoản và 62 sản phẩm; cả 12 bảng nâng cấp đều chưa tồn tại. Các lệnh migration nâng cấp được thực hiện sau khi xác minh schema và datadir QA. [Bằng chứng SELECT](evidence/main-readonly.txt)
- Các thất bại giữ nguyên kỳ vọng cũ, gồm chuyển trạng thái trực tiếp, mở dropdown đã gỡ và giả định bộ lọc luôn mở. Những sai khác chưa xác minh tiếp nằm trong danh sách lỗi. [Báo cáo hồi quy](07-Bao-cao-regression.md) · [Lỗi và điểm chặn](05-Danh-sach-loi.csv)
- Gemini thật thiếu khóa QA. TestSprite runner bị chặn ở quyền đọc cấu hình. FAQ, polling, Reverb và Mailpit có bằng chứng chạy riêng. [Bằng chứng giao diện](06-Bang-chung-giao-dien.md)

## Việc còn lại

- Đánh giá 16 sai khác còn ghi Không đạt trong CSV trước khi nghiệm thu database chính.
- Thử Gemini thật bằng khóa QA và TestSprite bằng cấu hình trỏ về QA khi có quyền đọc.
- Thẩm định migration trên bản sao mới của database đích trước khi đưa bản nâng cấp sang cổng 8000. Demo hiện dùng dữ liệu QA ở 8191. [Hướng dẫn Laragon](08-Huong-dan-chay-Laragon.md) · [Kịch bản demo](09-Huong-dan-demo.md)
