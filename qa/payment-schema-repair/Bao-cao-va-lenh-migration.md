# Sửa lỗi schema thanh toán SneakerShop

Ngày 30/11/2026. Kết nối website đã được xác minh là `webbangiay` tại `127.0.0.1:3306`, MySQL 8.4.3.

## Nguyên nhân

Log ghi truy vấn `order_payments.order_id` từ `checkout/success.blade.php` và MySQL trả 1146. Controller cũ bỏ eager load khi bảng thiếu, nhưng Blade vẫn truy cập quan hệ và Eloquent truy vấn khi render. Toán tử `?->` xử lý kết quả quan hệ `null` sau truy vấn. Vấn đề schema được xử lý bằng migration. Vấn đề đơn cũ không có bản ghi đã được xử lý ở controller và view. [Trạng thái migration chính](evidence/main-migration-status.txt)

## Năm migration Pending

| Migration | Thay đổi khi chạy `up` |
| --- | --- |
| `2026_11_23_000001_add_membership_profile_options` | Thêm `users.avatar_path` nullable, `loyalty_tiers.is_vip` mặc định `false`. |
| `2026_11_23_000002_create_product_visual_index` | Thêm `product_visual_index` và khóa ngoại sản phẩm/ảnh. |
| `2026_11_23_000003_create_order_payment_tables` | Tạo `order_payments` và `bank_transfer_settings`. Tạo một dòng cấu hình ngân hàng mới mặc định tắt. |
| `2026_11_26_000001_add_vietqr_bin_to_bank_transfer_settings` | Thêm `bank_transfer_settings.vietqr_bin`. |
| `2026_11_30_000001_create_order_payment_receipts_table` | Tạo `order_payment_receipts` với đường dẫn ảnh riêng, hash, kết quả OCR, thời điểm upload và dữ liệu từ chối. |

`order_payments` chứa `order_id`, `status`, `expected_amount`, `reference` duy nhất khi có giá trị, snapshot ngân hàng, hạn và thời điểm báo chuyển, hash giao dịch duy nhất khi có giá trị, `verified_at` và `verified_by`. `order_id` là khóa chính và tham chiếu `orders.id`. `verified_by` tham chiếu `users.id`. Hai cột khóa chính hiện là `bigint unsigned` trên InnoDB. `orders.payment_method`, `checkout_key`, dữ liệu tính giá, mốc giao nhận, `users.last_login_at`, `users.locked_at` và `audit_logs` đã hiện diện. [Cột và kiểu dữ liệu](evidence/main-relevant-fields.tsv) · [Khóa chính](evidence/main-primary.tsv)

So với QA trước đây `sneakershop_qa_payment_qr`, schema thật thiếu đúng bốn bảng mới và hai cột của bảng cũ được liệt kê ở trên. Schema thật còn các bảng `permissions`, `permission_user`, `pending_media_deletions`, cột `users.is_super_admin` và các cột media Cloudinary. Ledger thật có hai migration tháng 10 liên quan quyền và media hiện đã chạy, với file tương ứng vắng mặt trong workspace. Chúng đã được giữ trong bản sao cấu trúc QA. [Đối chiếu bảng](evidence/table-differences.txt) · [Đối chiếu cột](evidence/column-differences.txt)

## Thay đổi source

- Controller và service truy vấn schema payment bắt buộc trực tiếp. Bỏ kiểm tra tồn tại bảng/cột dùng làm cờ triển khai cho module payment, bank setting và receipt. Quan hệ `Order::payment()` được giữ.
- Success của COD cũ hiển thị phương thức COD và nhãn `Đơn cũ chưa có dữ liệu thanh toán`. Đơn chuyển khoản cũ thiếu payment chuyển đến chi tiết đơn với hướng dẫn liên hệ cửa hàng. Chi tiết khách và admin chấp nhận quan hệ `null`.
- Các file trong `app/Models` gồm `Order.php`, `OrderPayment.php`, `OrderPaymentReceipt.php`, `BankTransferSetting.php`. Các file trong `app/Services` gồm `OrderPaymentService.php`, `OrderStatusService.php`, `PaymentReceiptVerificationService.php`.
- Các controller sửa gồm `CheckoutController.php`, `BankTransferController.php`, `OrderController.php`, `Admin/OrderController.php`, `Admin/PaymentController.php` và `Api/OrderController.php`.
- Các Blade sửa gồm `checkout/success.blade.php`, `orders/payment.blade.php`, `orders/bank-transfer.blade.php`, `admin/orders/index.blade.php`, `admin/orders/payment.blade.php`, `admin/orders/payment-settings.blade.php`. Cập nhật `routes/web.php`, `routes/console.php`, thêm hồi quy trong `tests/Feature/OrderPaymentsTest.php`. Không sửa các file migration hiện có.

## QA sử dụng schema thật đã sao chép cấu trúc

Bản sao `sneakershop_qa_payment_repair` trên cổng 3307 dùng cấu trúc và ledger của `webbangiay`. Hai đơn COD/chuyển khoản mô phỏng được tạo trước migration. Đã áp dụng đúng 5 migration, chạy rollback theo thứ tự ngược, rồi áp dụng lại. Fingerprint hai đơn giữ nguyên qua các bước và số bản ghi payment của chúng vẫn là 0. [Áp dụng](evidence/replay-migrate.log) · [Rollback QA](evidence/replay-rollback.log) · [Áp dụng lại](evidence/replay-remigrate.log) · [Snapshot cuối](evidence/legacy-after-reapply.json)

Trình duyệt QA tại `127.0.0.1:8226` kiểm tra 9 nhóm. Có success COD mới/cũ, chi tiết chuyển khoản cũ, lịch sử khách, chi tiết admin, QR đơn mới, upload ảnh, trạng thái chờ xác minh rồi paid và chuyển sang success. Đã kiểm tra CSRF 419 khi thiếu token và 404 với tài khoản QA khác. [Kết quả trình duyệt](evidence/browser-qa.json) · [Routes payment](evidence/payment-routes.txt)

PHPUnit trên MySQL QA riêng qua 122/122 ca với 1.535 assertions. `npm run build` thành công và HTML QA dùng CSS/JS từ manifest mới. TestSprite CLI vẫn báo EPERM ở hồ sơ nên không có Run ID mới. [JUnit](evidence/phpunit-junit.xml) · [Build](evidence/vite-build.log) · [Source route](evidence/success-route.txt) · [Trạng thái trên QA](evidence/payment-data-check.txt)

Đã đối chiếu lại `webbangiay` vào cuối lượt. Năm migration vẫn Pending và `order_payments` vẫn chưa tồn tại trên cổng 3306. [Trạng thái cuối](evidence/main-status-final.txt)

## Rủi ro và sao lưu trước khi được phép áp dụng

Cả 5 migration có `up` bổ sung cấu trúc. Chúng không xóa dữ liệu hiện có. `ALTER TABLE` có thể giữ khóa, và MySQL DDL có implicit commit. Nếu dừng giữa chừng, cần kiểm tra schema và migration ledger trước khi thử lại. `down` xóa các bảng/cột mới cùng dữ liệu đã phát sinh trong chúng. Rollback trong báo cáo chỉ diễn ra trên QA. [MySQL DDL](https://dev.mysql.com/doc/refman/8.4/en/implicit-commit.html)

Cần bản sao lưu **đủ cả dữ liệu và cấu trúc** của `webbangiay` trước khi áp dụng. Bản QA chỉ chứa cấu trúc và fixture nên không thay được backup. Sao lưu riêng `.env` và `APP_KEY` để giữ khả năng giải mã khi khôi phục, cùng các tệp người dùng và ảnh sản phẩm trong `storage/app`. Giữ bản sao trong thư mục riêng và kiểm khả năng khôi phục trên một schema tách biệt. Đã xác minh database chính có 37 bảng InnoDB. [MySQL mysqldump](https://dev.mysql.com/doc/refman/8.4/en/mysqldump.html)

### Lệnh chuẩn bị, chờ xác nhận

Chạy từ workspace bằng PowerShell. Khối dưới đây cung cấp lệnh, chưa được chạy trên database chính. Dùng thư mục backup riêng ngoài webroot và kiểm mã thoát/mở được bản sao trước khi tiếp tục.

```powershell
$paymentBackupDir = Join-Path $env:USERPROFILE 'SneakerShop-backups'
New-Item -ItemType Directory -Force -Path $paymentBackupDir | Out-Null
$paymentBackup = Join-Path $paymentBackupDir ('webbangiay-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '.sql')
if (Test-Path -LiteralPath $paymentBackup) { throw 'Backup file already exists' }
& 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysqldump.exe' --no-defaults --no-login-paths --host=127.0.0.1 --port=3306 --protocol=TCP --user=root --single-transaction --quick --no-tablespaces --skip-add-drop-table --set-gtid-purged=OFF "--result-file=$paymentBackup" webbangiay
if ($LASTEXITCODE -ne 0 -or -not (Test-Path -LiteralPath $paymentBackup) -or (Get-Item -LiteralPath $paymentBackup).Length -eq 0) { throw 'Backup failed' }
Get-Item -LiteralPath $paymentBackup | Select-Object FullName, Length
```

Sau khi xác nhận backup riêng và quyền áp dụng, kiểm Laravel đang dùng đúng database và kiểm lại 5 Pending trước khi chạy lệnh `migrate`.

```powershell
$paymentMigrationTarget = php --% -r "require 'vendor/autoload.php'; $app = require 'bootstrap/app.php'; $app->make('Illuminate\Contracts\Console\Kernel')->bootstrap(); echo $app['db']->connection('mysql')->selectOne('SELECT CONCAT(DATABASE(), CHAR(58), @@port) AS target')->target;"
if ($LASTEXITCODE -ne 0 -or ($paymentMigrationTarget -join '').Trim() -ne 'webbangiay:3306') { throw 'Unexpected Laravel migration target' }
php artisan migrate:status --database=mysql
php artisan migrate --database=mysql `
  --path=database/migrations/2026_11_23_000001_add_membership_profile_options.php `
  --path=database/migrations/2026_11_23_000002_create_product_visual_index.php `
  --path=database/migrations/2026_11_23_000003_create_order_payment_tables.php `
  --path=database/migrations/2026_11_26_000001_add_vietqr_bin_to_bank_transfer_settings.php `
  --path=database/migrations/2026_11_30_000001_create_order_payment_receipts_table.php
php artisan migrate:status --database=mysql
```

Sau migration, mở lại đơn COD cũ bằng phiên đăng nhập của chủ đơn. Cấu hình ngân hàng mới mặc định tắt, được bật riêng từ admin khi có thông tin thích hợp.
