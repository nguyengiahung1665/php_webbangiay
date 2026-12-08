# Chạy SneakerShop trên Laragon

Dùng PHP 8.3 có `pdo_mysql`, `fileinfo` và GD hỗ trợ JPEG/PNG/WebP. Tìm ảnh cho phép 6 MB, nên dùng `upload_max_filesize=6M` và `post_max_size=8M` hoặc lớn hơn. Ảnh công khai dùng junction `public/storage`; trên bản sao thiếu junction, tạo lại bằng `php artisan storage:link`. Giữ thông tin môi trường, khóa và cài đặt ngân hàng hiện hữu.

## Kiểm thử MySQL độc lập

Khởi động instance QA riêng bằng MySQL 8.4, cổng 3307 loopback và datadir `qa/mysql-data` đã có. Mở PowerShell và nạp profile QA. Script xác minh phải trả schema và đúng datadir trước mọi lệnh migrate, fixture hoặc test.

```powershell
. .\qa\upgrade\qa-env.ps1 http
php qa/upgrade/verify.php http
php artisan migrate:status
php artisan migrate --force
php artisan sneakershop:index-images
npm.cmd run build -- --outDir public/qa-feature-build --base=/qa-feature-build/
$env:APP_URL = 'http://127.0.0.1:8205'
php -d upload_max_filesize=6M -d post_max_size=8M -S 127.0.0.1:8205 -t public qa/upgrade-profile-search-payment/lan-chay-20261126/serve.php
```

Browser cần server thứ hai ở 8207 với cùng profile QA. Kịch bản trong thư mục bằng chứng xuất kết quả cạnh file script. Để giữ chứng cứ cũ, sao chép thư mục kịch bản sang thư mục lượt chạy mới và đổi biến đường dẫn đầu `browser.mjs` trước khi chạy lại. Mailpit cổng 8106/1126, Reverb 8192 và queue worker chạy trong kịch bản browser. Các fixture chỉ dùng tài khoản mô phỏng.

```powershell
. .\qa\upgrade\qa-env.ps1 phpunit
php qa/upgrade/verify.php phpunit
$env:APP_ENV='testing'
$env:SESSION_DRIVER='array'
$env:BROADCAST_CONNECTION='null'
$env:MAIL_MAILER='array'
$env:QUEUE_CONNECTION='sync'
$env:CACHE_STORE='array'
php artisan test --without-tty
```

Trong terminal HTTP đã xác minh QA, tạo fixture mới, chạy browser, đo tìm ảnh và đối chiếu SQL. Các kịch bản mặc định xuất cạnh chính script. Chạy bộ so sánh VietQR bằng Python đã có Pillow và ReportLab.

```powershell
$run = 'qa/upgrade-profile-search-payment/lan-chay-20261126'
php "$run/fixture.php" http
node "$run/browser.mjs"
php "$run/image-benchmark.php" http
php "$run/payment-proof.php" http
php "$run/checkout-race-fixture.php" http
node "$run/checkout-race.mjs"
php "$run/checkout-race-proof.php" http
python "$run/verify-vietqr.py"
```
## Đồng bộ DB chính sau khi được duyệt

Sao lưu dữ liệu và khóa Laravel, kiểm tra `migrate:status`, rồi áp dụng bốn migration pending trong cửa sổ bảo trì. Chạy `npm.cmd run build` và `php artisan sneakershop:index-images`. Mở server Laragon hoặc `php artisan serve --host=127.0.0.1 --port=8000`. Thiết lập scheduler gọi `php artisan schedule:run` mỗi phút hoặc chạy `php artisan schedule:work`. Dùng queue worker cho thông báo. Chỉ mở chuyển khoản khi scheduler, tài khoản nhận, mã BIN và thời hạn giữ hàng đã được đối chiếu. Khi đối chiếu đơn quá hạn có giao dịch đến muộn, chuyển bộ phận hỗ trợ xử lý theo sao kê.