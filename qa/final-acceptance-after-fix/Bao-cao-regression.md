# Báo cáo kiểm thử hồi quy SneakerShop sau sửa

**ĐỦ ĐIỀU KIỆN NGHIỆM THU CÓ ĐIỀU KIỆN**

Đã thực thi 381/383 ca đủ kỳ vọng để kết luận. Có 0/13 lỗi cũ chưa có kết quả Đạt sau sửa. SHA-256 nguồn 2A4319D807D6747CFB1F479D7BA2A5FECEA3AD6237C0205C67B75858DE3D3987. Không có metadata Git để quy chiếu commit.

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | --- | --- | --- | --- | --- |
| Kế hoạch gồm 3 ca bổ sung | 383 | 381 | 0 | 2 | 0 |
| Kết quả viewport riêng | 250 | 250 | 0 | 0 | 0 |

## Môi trường và phạm vi

Database kiểm thử là sneakershop_qa_after_fix trên MySQL TCP cổng 3307. Lượt đầu dừng ở đường dẫn cache Windows, sau đó hoàn tất migration đã bảo vệ. Loại cổng 8095 sau khi phát hiện hai tiến trình lắng nghe. Các kết quả giao thoa cổng không được dùng để kết luận. Cặp hồi quy được xác nhận qua HTTP 8099/8183. Fake Gemini và fault injection chỉ ở 8140, cùng schema. Không sửa .env, ảnh đang dùng hoặc báo cáo gốc. [Xác minh kết nối](evidence/qa-connection-proof.json)

- Chromium tải CSS và JS theo manifest mới qua cổng 8000, kiểm hash và tải lại khi bật cache. Đây là kiểm asset tĩnh. Luồng ứng dụng và dữ liệu chạy trên QA đã xác minh. [Bằng chứng network](evidence/asset-network-8000.json)

- PHPUnit 64/64, 791 assertions. [Kết quả PHPUnit](evidence/phpunit-junit.json)

- Xem nhật ký Mailpit và Reverb để phân biệt ca đã thực thi và ca chưa đủ bằng chứng. [Bằng chứng mới](Bang-chung-kiem-thu.md)

## Vai trò

| Vai trò | Số ca | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | --- | --- | --- | --- | --- |
| GUEST | 134 | 133 | 0 | 1 | 0 |
| CUSTOMER_A | 164 | 164 | 0 | 0 | 0 |
| CUSTOMER_B | 78 | 78 | 0 | 0 | 0 |
| ADMIN | 152 | 152 | 0 | 0 | 0 |
| OPS_QA | 21 | 20 | 0 | 1 | 0 |
| SYSTEM | 15 | 15 | 0 | 0 | 0 |

## Giao diện theo kích thước

| Viewport | Số lượt | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | --- | --- | --- | --- | --- |
| 1440×900 | 50 | 50 | 0 | 0 | 0 |
| 1024×768 | 50 | 50 | 0 | 0 | 0 |
| 768×1024 | 50 | 50 | 0 | 0 | 0 |
| 390×844 | 50 | 50 | 0 | 0 | 0 |
| 320×568 | 50 | 50 | 0 | 0 | 0 |

## Kiểm lại 11 ca ban đầu

| ID | Trạng thái | Bằng chứng |
| --- | --- | --- |
| FA-195 | Đạt | [targeted.ndjson](evidence/targeted.ndjson) |
| FA-196 | Đạt | [catalog.ndjson](evidence/catalog.ndjson) |
| FA-202 | Đạt | [commerce.ndjson](evidence/commerce.ndjson) |
| FA-203 | Đạt | [commerce.ndjson](evidence/commerce.ndjson) |
| FA-207 | Đạt | [admin.ndjson](evidence/admin.ndjson) |
| FA-208 | Đạt | [admin.ndjson](evidence/admin.ndjson) |
| FA-210 | Đạt | [admin.ndjson](evidence/admin.ndjson) |
| FA-211 | Đạt | [admin.ndjson](evidence/admin.ndjson) |
| FA-212 | Đạt | [admin.ndjson](evidence/admin.ndjson) |
| FA-234 | Đạt | [ui.ndjson](evidence/ui.ndjson) |
| FA-382 | Đạt | [commerce.ndjson](evidence/commerce.ndjson) |

## Ca Bị chặn

| ID | Điều kiện |
| --- | --- |
| FA-083 | {"observed":{"qaCredential":false},"reason":"Profile QA chưa có khóa Gemini. Đã giữ ca gọi thật riêng khỏi fake."} |
| FA-160 | {"observed":{"errorCode":"EPERM"},"reason":"Cấu hình TestSprite runner không đọc được (EPERM)."} |

[Kết quả CSV](Ket-qua-383-testcase.csv) · [Danh sách lỗi](Danh-sach-bug-truoc-sau.csv) · [Tệp đã sửa](Danh-sach-file-da-sua.md)
