# Tiến độ nghiệm thu SneakerShop

- Workspace có artisan. Git báo không có repository và không thấy .git.
- Đã nhận diện các báo cáo lịch sử trong qa/. Kết quả nghiệm thu mới sẽ lưu tại thư mục này.
- Cổng 8000 đang nghe. Cổng MySQL QA 3307 từ chối kết nối ở lần đo đầu. Chưa gửi yêu cầu nghiệp vụ đến cổng 8000.

- MySQL 8.4.3 trên 3307 và Laravel QA trên 8206 đã xác minh schema sneakershop_upgrade_http. /up, /, /san-pham, /dang-nhap và hai asset chính trả 200. Cổng 8000 chỉ được thăm dò /up.
- CLI 0.18.0: auth status và project list đều trả EPERM. Mở hồ sơ ở chế độ chỉ đọc trong PowerShell cũng bị từ chối. MCP TestSprite xác thực được, đang kiểm tra cấu hình origin QA riêng và tunnel.

- Bootstrap MCP trên bản QA riêng trả timeout 300 giây, qua trang khởi tạo và chưa có run. Dùng lại duy nhất đặc tả TestSprite AUDIT_TS_SMOKE cho một lần chạy mới trên cổng 8206.
- npm run build thành công. Đang xác minh manifest/asset và chuẩn bị hồi quy Laravel trên schema riêng.

## TestSprite và thứ tự tiếp tục

- CLI 0.18.0 không đọc được hồ sơ với EPERM. MCP xác thực được, nhưng bootstrap QA hết hạn 300 giây và lệnh runner dừng ở EPERM lstat npm-cache\_npx. Chưa có tunnel, Run ID, Result ID, screenshot, video hoặc browser trace.
- SMK-001 đến SMK-005 ở trạng thái **Bị chặn**. Guest, Authentication, Products, Image Search, Wishlist, Cart, Checkout, Payment, Orders, Profile/VIP, AI Chatbot, Human Chat, Admin, Authorization và UI responsive đứng sau nhóm smoke. Ma trận ghi trạng thái theo từng ca. CHK-009 là **Không áp dụng**.
- Khi tiếp tục, mở [bằng chứng TestSprite](04-Bang-chung-TestSprite.md) và đọc kết quả mới nhất. Kiểm git status/git diff nếu đã có .git. Xác minh schema Laravel đã kết nối trước các ca ghi dữ liệu.
- Xử lý quyền đọc TestSprite trước. Đối chứng testsprite.cmd auth status trong PowerShell thông thường. Khi có project/environment, xác nhận origin trỏ tới QA 8206, chạy từ SMK-001 và lưu Run ID trước khi đi tiếp. Giữ nguyên bằng chứng đã có của các ca đã thực thi.

## Build và hồi quy

- npm run build thoát 0 với Vite 8.1.5. QA đang phục vụ CSS/JS theo đúng manifest và hash khớp đầu ra. Cảnh báo fontaine là tùy chọn. File .env có cùng SHA256 trước và sau build.
- PHPUnit lượt đầu có 5 failure và 3 error do vùng ảnh mẫu và dữ liệu fixture commit. Lượt chạy lại trên MySQL scratch trả **116/116 tests, 1.371 assertions**. Đã khôi phục instance MySQL HTTP QA và kiểm /up trả 200 trên 8206.
- Stock/payment race đồng thời, Reverb realtime và chế độ Gemini khả dụng vẫn chưa có kiểm chứng của lượt này. Build, HTTP tiền kiểm và PHPUnit đã có bằng chứng cho từng phạm vi riêng.

## Bàn giao

- Đã xuất các báo cáo 01–10 cùng CSV. Tổng 568 ca, 0 Đạt, 0 Không đạt, 5 Bị chặn, 562 Chưa chạy và 1 Không áp dụng.
- Kết luận **CHƯA ĐỦ ĐIỀU KIỆN NGHIỆM THU**. Thiếu bằng chứng chạy TestSprite cho smoke và toàn bộ phạm vi UI/E2E.

- Đã xuất workbook 30 sheet, xác minh 568 dòng khớp CSV và 324 ca viewport. Đã đọc lại workbook lưu trên đĩa và kiểm 30 bản xem trước. Bằng chứng hồi quy JUnit khớp 116 ca, 1.371 assertions, 0 failure và 0 error.
