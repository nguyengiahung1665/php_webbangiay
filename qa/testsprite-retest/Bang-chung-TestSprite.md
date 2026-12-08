# Bằng chứng TestSprite

## Xác thực

`testsprite.cmd --version` trả 0.18.0. Hai lệnh `auth status` và `project list` trả mã thoát 1 và `EPERM` khi mở hồ sơ xác thực cục bộ. Node không mở được handle đọc. Windows trả `UnauthorizedAccessException` và `0x80070005` cho cùng thao tác, ngay cả khi đọc được metadata tệp. Vì cả hai phép thử sử dụng cùng sandbox, chúng xác định lỗi ở bước truy cập hồ sơ, trước khi CLI nhận phản hồi từ TestSprite. Đối chứng ngoài sandbox chưa chạy. [Chẩn đoán đã lọc](bang-chung/cli-xac-thuc.json)

Yêu cầu ngoài sandbox giới hạn cho hai lệnh xác thực bị chính sách `sandbox_approval=false` từ chối trước khi chạy. Mở PowerShell thường bằng cùng tài khoản Windows và chạy:

```powershell
testsprite.cmd auth status
"auth exit=$LASTEXITCODE"
testsprite.cmd project list
"projects exit=$LASTEXITCODE"
```

Chỉ chia sẻ mã thoát và loại lỗi. Nếu PowerShell thường thành công còn Codex báo `EPERM`, khác biệt thuộc phạm vi phiên Codex. Nếu PowerShell thường cũng báo `EPERM`, kiểm tra quyền tệp hồ sơ Windows với chủ máy hoặc IT. Nếu CLI báo thiếu key hoặc key không hợp lệ, tự chạy `testsprite.cmd setup --no-agent --no-gitignore` và nhập key trong prompt cục bộ. [Tài liệu CLI TestSprite](https://github.com/TestSprite/testsprite-cli)

## Tiền kiểm MySQL và website

Xác minh bằng kết nối Laravel và MySQL QA. Các tài khoản A, B và admin khớp fixture, kết quả chỉ lưu boolean. Cổng 8000 trả 404 cho sản phẩm đánh dấu tồn tại trong QA, còn 8205 trả 200 và đúng tên sản phẩm. CSS, JavaScript và JPEG tại hai origin trả 200. [MySQL QA](bang-chung/mysql-qa.json) · [Đối chiếu hai cổng](bang-chung/doi-chieu-port.json)

Nếu giữ URL 8000, dừng máy chủ đang giữ cổng từ chính terminal đã khởi động nó. Sau đó xác minh và chạy máy chủ QA bằng cấu hình riêng:

```powershell
. .\qa\upgrade\qa-env.ps1 http
php qa/upgrade/verify.php http
$env:APP_URL = 'http://127.0.0.1:8000'
php -S 127.0.0.1:8000 -t public qa/upgrade-profile-search-payment/lan-chay-20261126/serve.php
```

Sau khi khởi động lại, đối chiếu dấu mốc QA trước khi mở tunnel. Nếu chọn 8205 thì môi trường TestSprite phải trỏ chính xác origin đó.

## Ca đầu tiên khi được mở chặn

1. Sau khi xác thực thành công, kiểm tra môi trường loopback đã lưu, quyền `run:tunnel` và `run:tests`, cùng số credit còn dùng được. Lượt frontend qua tunnel dùng credit TestSprite. [Tài liệu chạy frontend cục bộ](https://github.com/TestSprite/testsprite-cli/blob/main/DOCUMENTATION.md)
2. Xác định ID testcase G01 đã lưu. Nếu chưa có, CLI 0.18.0 dùng `testsprite plan` và `testsprite apply`. Tiêu chí G01 chi tiết nằm trong workbook.
3. Chạy `testsprite.cmd run <G01-ID> --env <TEN-MOI-TRUONG-QA> --wait --output json`. Lấy Run ID, kết quả 1440×900 và 390×844, trạng thái ảnh, giá, liên kết Sản phẩm/Sale, console, network và screenshot/video. Nếu đã có Run ID nhưng chờ quá giới hạn, xem run hiện hữu bằng `testsprite.cmd run wait <RUN-ID>`.
4. Chỉ khi G01 đạt mới chuyển đến các ca còn lại và kiểm MySQL bổ sung.

**Lượt này chưa có Run ID.** HTTP 200 và asset chỉ là tiền kiểm, G01 giữ **Bị chặn**.