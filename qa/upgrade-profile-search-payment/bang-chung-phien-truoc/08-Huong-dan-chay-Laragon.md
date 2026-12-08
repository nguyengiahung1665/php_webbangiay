# Hướng dẫn chạy Laragon

Cần PHP 8.3 có `pdo_mysql`, `fileinfo`, `gd` với JPEG, PNG và WebP. Ảnh catalog đọc từ disk public đang có. Thiết lập `upload_max_filesize` ít nhất 6 MB và `post_max_size` lớn hơn 6 MB nếu muốn dùng hết giới hạn tìm ảnh.

## Kiểm thử MySQL QA

Mở PowerShell tại thư mục dự án. Runbook này dùng cấu hình QA có kiểm tra datadir và cổng. QA đã có database riêng từ đợt trước.

```powershell
. .\qa\upgrade\qa-env.ps1 http
php qa/upgrade/verify.php http
php artisan migrate --force
php artisan sneakershop:index-images
npm.cmd run build
$env:APP_URL = 'http://127.0.0.1:8195'
php -S 127.0.0.1:8195 -t public qa/ui-redesign/serve.php
```

Trước khi chạy Chromium, mở tiến trình PHP QA thứ hai cùng cấu hình ở 8197 để kiểm hai request đồng thời. Tạo fixture và khởi chạy bộ test từ terminal đã xác minh QA. Bộ thử tự khởi động Mailpit và Reverb QA trong lần đo chức năng. Lập chỉ mục trở lại khi nhập ảnh hàng loạt qua SQL hoặc sửa file trực tiếp. Quản trị lưu ảnh qua web sẽ cập nhật hàng chỉ mục cho sản phẩm đó.

```powershell
php qa/upgrade-profile-search-payment/fixture.php http
node qa/upgrade-profile-search-payment/browser.mjs
php qa/upgrade-profile-search-payment/image-benchmark.php http
php qa/upgrade-profile-search-payment/payment-proof.php http
```

Để chạy hồi quy, mở terminal có profile PHPUnit QA và xác minh trước.

```powershell
. .\qa\upgrade\qa-env.ps1 phpunit
php qa/upgrade/verify.php phpunit
$env:APP_ENV = 'testing'
$env:SESSION_DRIVER = 'array'
$env:BROADCAST_CONNECTION = 'null'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:CACHE_STORE = 'array'
php artisan test --configuration=qa/upgrade/evidence/phpunit.xml --log-junit qa/upgrade-profile-search-payment/regression.xml
```

Với môi trường đã được duyệt migration, chạy `php artisan schedule:work` hoặc lập Windows Task Scheduler gọi `php artisan schedule:run` mỗi phút. Có thể chạy thủ công `php artisan sneakershop:expire-transfers` tại QA để thử đơn quá hạn. Chỉ mở chuyển khoản khi scheduler đã chạy và admin nhập thời hạn cùng tài khoản hợp lệ. Thông báo Reverb dùng queue worker của ứng dụng. Các bước áp dụng DB chính ở [tài liệu dữ liệu](02-Thay-doi-database.md).
