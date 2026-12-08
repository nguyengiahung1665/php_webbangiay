# Bằng chứng TestSprite

| Mục | Lượt hiện tại |
| --- | --- |
| Tổng Run thực thi | 0 |
| Run ID, Result ID và dashboard | Chưa được cấp |
| Screenshot và video | Không có từ TestSprite |
| Console và network trace của runner | Không có từ TestSprite |
| Ca khởi động | MCP nhận cấu hình QA 8206 và trả lệnh cho AUDIT_TS_SMOKE. Node bị EPERM trước khi tải runner. |
| Đặc tả dùng lại | Một test plan read-only từ project cũ để thử khởi chạy mới. Bằng chứng cũ không được tính. |

1. CLI báo EPERM khi đọc hồ sơ cho auth status và project list. [Auth](evidence/testsprite-auth.txt) · [Project list](evidence/testsprite-project-list.txt)
2. MCP đọc được thông tin xác thực. Bootstrap QA 8206 hết hạn 300 giây sau khi dựng trang cấu hình. [Quan sát MCP](evidence/testsprite-mcp-preflight.txt)
3. Runner được gọi với generateCodeAndExecute và thoát mã 1 do EPERM (lstat npm-cache\_npx). [Log lệnh runner](evidence/testsprite-mcp-execution.txt)

[HTTP server QA](evidence/http-preflight.json) và [asset sau build](evidence/build-assets.json) là bằng chứng tiền kiểm.
