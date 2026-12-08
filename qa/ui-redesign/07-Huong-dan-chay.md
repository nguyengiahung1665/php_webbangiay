# Chạy, kiểm tra và demo

## Website tại cổng 8000

Từ thư mục `C:\laragon\www\LTMNM_WebBanGiay-main`, chạy `npm.cmd run build`. Kiểm tra asset thực tế với `node qa/ui-redesign/verify-build.cjs`. Lệnh đối chiếu CSS và JS server trả về với manifest và nội dung build trên đĩa qua GET.

Để trình diễn, mở trang chủ và thử nút **Mua sắm ngay**. Thu trình duyệt xuống 390 px, mở menu và bộ lọc. Chọn một kích cỡ và màu còn hàng ở chi tiết sản phẩm. Để kiểm tra đơn hàng, dùng tài khoản và đơn được phép. Vào **Hỗ trợ** để thử chat hoặc trợ lý. Tài khoản quản trị mở Dashboard, Nhật ký, nhóm sản phẩm và đơn hàng.

## Môi trường QA cục bộ

Database QA MySQL chạy TCP 3307 tại thư mục `qa/mysql-data`. Database `sneakershop_upgrade_http` phục vụ Chromium qua cổng 8195, còn `sneakershop_upgrade_phpunit` phục vụ Laravel tests. Script xác nhận datadir và tên schema trước khi seed. Những thao tác sau chạy trong PowerShell.

```powershell
. .\qa\upgrade\qa-env.ps1 http
php qa/ui-redesign/fixture.php http
$env:APP_URL = 'http://127.0.0.1:8195'
php -S 127.0.0.1:8195 -t public qa/ui-redesign/serve.php
```

Giữ tiến trình HTTP QA đang chạy, rồi mở terminal thứ hai. Chạy hai bộ Chromium lần lượt vì ứng dụng hủy phiên cũ khi cùng tài khoản đăng nhập phiên mới.

```powershell
node qa/ui-redesign/actions.mjs
node qa/ui-redesign/audit.mjs after
```

Sau khi có JSON hoàn chỉnh, chạy `node qa/ui-redesign/make-report.mjs` và `node qa/ui-redesign/build-workbook.mjs`. Workbook dùng runtime có gói Artifact Tool. Khi chạy lại chỉ ghi vào `qa/ui-redesign/`. Bộ ảnh baseline ghi dấu thời điểm trước sửa, giữ thư mục `before/` làm mốc so sánh.

```powershell
. .\qa\upgrade\qa-env.ps1 phpunit
php qa/upgrade/verify.php phpunit
$env:APP_ENV = 'testing'
$env:SESSION_DRIVER = 'array'
$env:BROADCAST_CONNECTION = 'null'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:CACHE_STORE = 'array'
php artisan test --configuration=qa/upgrade/evidence/phpunit.xml --log-junit qa/ui-redesign/phpunit-final.xml
```

Nếu PowerShell chặn script theo chính sách máy, tải nội dung script QA đã kiểm bằng `ScriptBlock::Create()` trong tiến trình cục bộ. Chạy migration hoặc seed chỉ khi lệnh xác minh cho ra schema QA. Phiên chỉnh giao diện này không thêm migration.

## Dữ liệu cần chuẩn bị khi trình diễn

Kiểm tra danh mục có ảnh đã gắn đúng SKU và nội dung hỗ trợ có thể truy cập. Một số sản phẩm cũ dùng ảnh dự phòng khi bản ghi thiếu file. Dùng MySQL QA cho trình diễn thao tác ghi nếu cần giữ dữ liệu thật nguyên trạng.
