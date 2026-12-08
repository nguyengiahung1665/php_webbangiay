# Chạy SneakerShop trên Laragon

## Chạy thử trên QA

1. Mở PowerShell ở thư mục dự án. Bật PHP 8.3, MySQL 8.4 và Node. Schema dành riêng cho nâng cấp là `sneakershop_upgrade_http` trên MySQL TCP 3307. `qa/mysql-data` là thư mục dữ liệu của MySQL QA.
2. Nếu MySQL QA đang tắt, khởi động tiến trình MySQL riêng với `--no-defaults --datadir=<workspace>/qa/mysql-data --port=3307 --bind-address=127.0.0.1 --mysqlx=OFF`. Dùng `SELECT @@port, @@datadir` để xác nhận. Tạo schema QA trống nếu cần.
3. Nạp profile QA trong một tiến trình PowerShell cho phép chạy script cục bộ. Kiểm chứng database trước mọi bước migrate hoặc seed.

```powershell
$ErrorActionPreference = 'Stop'
. ./qa/upgrade/qa-env.ps1 http
php qa/upgrade/verify.php http
if ($LASTEXITCODE -ne 0) { throw 'Kết nối QA chưa được xác minh' }
php artisan migrate --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Migration QA thất bại' }
npm.cmd run build
php -S 127.0.0.1:8191 -t public qa/upgrade/serve.php
```

Với schema HTTP mới, chạy `php artisan db:seed --no-interaction` sau khi xác minh. Seeder dùng tài khoản mẫu. Bật thêm tiến trình PHP ở 8193 để thử đồng thời. Mailpit QA dùng SMTP 1126, Reverb dùng 8192. Khởi động `php artisan queue:work --tries=1` với cùng profile nếu muốn nhận broadcast. Chat cửa hàng có polling chạy độc lập với Reverb.

Profile QA đặt biến môi trường theo tiến trình. Router HTTP QA đọc cấu hình từ thư mục runtime riêng. Nếu PowerShell chặn dot-source, kiểm tra ExecutionPolicy và dùng tiến trình PowerShell được cấu hình theo quy định máy. Dừng ngay khi xuất hiện lỗi ở lệnh nạp profile. Vite tạo asset theo profile đang chạy. Khi chuyển về cổng 8000, build lại trong shell của Laragon để lấy cấu hình Echo dành cho website chính.

## Chạy website chính ở 8000

Giữ nguyên `.env` và khóa hiện hành. Thực hiện quy trình sao lưu và thẩm định ở [thay đổi database](02-Thay-doi-database.md) trước khi triển khai. Sau khi có quyết định áp dụng, chạy migration theo trình tự đã xác minh, build Vite với môi trường chính, khởi động ứng dụng và worker. Cấu hình bật scheduler qua Task Scheduler hoặc `php artisan schedule:work` từ môi trường Laragon để thực hiện dọn dữ liệu định kỳ.
