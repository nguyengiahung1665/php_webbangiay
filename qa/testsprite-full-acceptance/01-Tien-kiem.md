# Tiền kiểm nghiệm thu SneakerShop

Ngày 30/11/2026, giờ Việt Nam.

| Hạng mục | Quan sát mới |
| --- | --- |
| Workspace | Có artisan, routes, source và các báo cáo QA được nêu. Thiếu .git nên không xác minh được branch, commit hay diff. |
| Laravel và PHP | Laravel 13.20.0, PHP 8.3.30. |
| Website dự kiến | Cổng 8000 đang nghe và GET /up trả 200. Không xác minh được schema của tiến trình sẵn có, nên cổng này chỉ dùng để thăm dò /up. |
| Origin QA | http://127.0.0.1:8206. Laravel trả thành công /up, /, /san-pham và /dang-nhap. Mỗi request nghiệp vụ qua router QA kiểm tra kết nối trước khi vào ứng dụng. |
| MySQL QA E2E | MySQL 8.4.3 tại 127.0.0.1:3307. Query trực tiếp và kết nối Laravel cùng xác nhận sneakershop_upgrade_http tại qa/mysql-data, với 37 bảng. |
| QA backend | sneakershop_upgrade_phpunit trên instance MySQL scratch cổng 3307 trong lượt chạy lại. Instance QA HTTP đã được phục hồi sau hồi quy. |
| Cách ly | Biến môi trường theo tiến trình, bản sao 72 tệp storage public, mailer array, queue sync, Gemini và broadcasting tắt. Không dùng thông tin thanh toán thật. |
| Tài khoản | Đã xác minh bản ghi buyer, cash, member là Customer QA đang mở khóa. staff và staff2 là Admin QA đang mở khóa. Dùng buyer cho khách A, cash cho khách B và member cho khách VIP. Các địa chỉ có miền .test. Chưa kiểm đăng nhập bằng TestSprite. |
| CLI TestSprite | 0.18.0. auth status và project list trả EPERM ở C:\Users\ADMIN\.testsprite\credentials. PowerShell mở chỉ đọc cũng bị UnauthorizedAccessException (0x80070005). |
| MCP TestSprite | Xác thực thành công, gói Free báo 150 credits tại tiền kiểm. Workspace MCP cũ có cấu hình lịch sử ở cổng 8000, còn danh sách Project ID/environment lưu trên CLI chưa đọc được. |
| Cấu hình MCP QA mới | Đã tạo cấu hình khởi đầu riêng cho 8206. Trang khởi tạo trả 200 nhưng bootstrap hết hạn 300 giây. Lệnh runner dừng trước khởi tạo do EPERM lstat npm-cache\_npx. |
| Tunnel | Chưa mở được tunnel và chưa có chứng cứ runner truy cập được origin. |
| Build và asset | npm run build thành công, Vite 8.1.5. Manifest chứa 9 file hợp lệ. HTML tham chiếu CSS/JS trong manifest và byte HTTP trùng tệp build. Ảnh mẫu trả 200. Có cảnh báo tùy chọn fontaine. |
| Console và network trình duyệt | Chưa có phiên TestSprite để xác minh. |

- Quyền đọc thất bại ở cả Node và PowerShell **trong cùng phiên bị giới hạn**. Chưa có đối chứng PowerShell thông thường để quy lỗi chắc chắn cho sandbox Codex hay ACL Windows.
- [Kết nối Laravel QA](evidence/laravel-db-http.txt) · [HTTP tiền kiểm](evidence/http-preflight.json) · [Tài khoản QA](evidence/qa-accounts.txt) · [Kết quả build và asset](evidence/build-assets.json)
- [CLI auth](evidence/testsprite-auth.txt) · [Đọc hồ sơ trong PowerShell](evidence/testsprite-profile-read.txt) · [MCP runner](evidence/testsprite-mcp-execution.txt)
