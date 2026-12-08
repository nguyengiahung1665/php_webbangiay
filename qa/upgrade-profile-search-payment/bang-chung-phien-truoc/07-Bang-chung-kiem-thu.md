# Bằng chứng kiểm thử

- PHPUnit MySQL QA chạy 114 ca. Số ca qua assertion là 109, 5 ca không đạt, 1233 assertion. CLI còn ghi một cảnh báo risky. Ba lỗi trạng thái đơn có từ lần trước. Hai lỗi hợp đồng chatbot còn giữ kỳ vọng Gemini cũ. Hai test loyalty bổ sung bước xác nhận thu COD, giữ nguyên kết quả kỳ vọng. [JUnit](regression.xml) · [Các sai biệt](06-Danh-sach-loi.csv)
- Chromium đạt 8/8 ca trên QA. Đã kiểm khách thường, VIP, guest, hai tài khoản admin, 320 px, 390 px và 1440 px. [Nhật ký Chromium](browser.json) · [Ảnh giao diện](04-Bao-cao-UI.md)
- Bộ ảnh có nhãn đạt 20/20. Gồm ảnh catalog gốc, phiên bản thu nhỏ đổi sáng nhẹ và hai mẫu âm tính một màu. Số này mô tả đúng bộ ảnh thử, phạm vi nhận diện góc chụp khác chưa được hiệu chuẩn. [Kết quả theo ảnh](image-benchmark.json)
- Hai request admin chạy qua cổng 8195 và 8197. SQL cho thấy một payment, một audit, một event xác minh, tồn 9 → 7 cho hai đơn riêng biệt. Đơn Paid vẫn chờ xác nhận giao hàng. [Đối chiếu MySQL](payment-proof.json)
- Mailpit ghi đúng một email xác nhận thanh toán. Reverb chuyển trạng thái COD đến khách đang mở chi tiết. Các giao dịch ngân hàng sử dụng dữ liệu mô phỏng QA. [Mailpit](mailpit.json) · [Luồng COD](browser.json)
- QR động bị chặn khi cài phụ thuộc. Chế độ chuyển khoản thủ công hiển thị tài khoản, số tiền và mã tham chiếu lấy từ đơn. [Danh sách lỗi](06-Danh-sach-loi.csv)

| Phạm vi | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | ---: | ---: | ---: | ---: |
| Các ca bổ sung | 24 | 0 | 1 | 1 |
| CSV toàn bộ | 119 | 5 | 1 | 1 |

Workbook xuất là bản sao của báo cáo UI gần nhất. Tất cả sheet lịch sử giữ cấu trúc và nội dung, các sheet mới ghi kết quả thực thi đợt này.
