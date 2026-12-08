# Chức năng chưa có kết quả TestSprite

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

Bắt đầu lại từ **SMK-001**, sau đó đến **SMK-005** theo thứ tự. Tiếp tục các nhóm còn lại khi có Run ID, kết quả và bằng chứng của nhóm smoke. Dữ liệu chuẩn nằm trong CSV và từng sheet Excel.

CHK-009 được ghi Không áp dụng vì checkout hiện dùng tỉnh/thành và phường/xã, không có trường quận/huyện riêng. Toàn bộ tính năng chính còn lại có điểm vào trong workspace và đang chờ E2E.

Các ca race thật trên MySQL hai phiên, realtime Reverb và Gemini khả dụng cần môi trường tương ứng. Phiên QA hiện cấu hình chạy fallback cho Reverb/Gemini. Không sử dụng thông tin thanh toán hoặc chuyển khoản thật.

[Ma trận testcase](02-Ket-qua-TestSprite.csv)

Kiểm kê source cho thấy tìm ảnh sử dụng SHA-256 để khớp ảnh trùng chính xác và so đặc trưng cạnh/màu để xếp hạng ảnh tương tự trong catalog. Kiểm chứng qua giao diện nằm ở các ca IMG-001 đến IMG-009.
