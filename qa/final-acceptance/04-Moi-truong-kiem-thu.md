# Môi trường kiểm thử SneakerShop

## Định danh bản đang kiểm

- Workspace `C:\laragon\www\LTMNM_WebBanGiay-main`. Git trả về fatal not a git repository khi chạy git status và git rev-parse. Thư mục thiếu metadata branch/commit. Dùng fingerprint nguồn làm mốc và lưu cùng bằng chứng khi bắt đầu chạy.

- SHA-256 nguồn `DFC613F4FEFB7C65F30EB03A5D62C0945A60E16DF2566C00F8A62D631C7637E2` trên 181 tệp. Mỗi dòng đầu vào gồm đường dẫn tương đối và SHA-256 nội dung, sắp xếp theo tên tệp. Phạm vi gồm app, bootstrap (trừ cache sinh), config, database, resources, routes, tests, public/index.php, cấu hình build/test và lockfiles. Bỏ .env, bằng chứng, vendor, node_modules và asset sinh.

- Workbook SHA-256 `9C63B9469D4DDF37E3E0F0D2B25AEA763AABE4A04B74B7DC1F252C0B6894790F`. 159 mã trên 31 sheet khớp CSV gốc. Phạm vi liên kết lịch sử là toàn bộ 186 mã. Thư mục qa/acceptance-after-fix vắng trong workspace.

- PHP 8.3.30, Laravel 13.20.0, MySQL 8.4.3, Node 24.18.0, PHPUnit 12.5.31. Playwright 1.62.1, Chromium 153.0.8010.12, Mailpit 1.22.3. Chromium đã được khởi chạy và đóng để xác nhận công cụ.

## Môi trường đang hoạt động

| Bề mặt | Địa chỉ/cấu hình | Giới hạn sử dụng |
| --- | --- | --- |
| Website đang dùng | http://127.0.0.1:8000 · MySQL 127.0.0.1:3306/webbangiay | Chỉ GET/HEAD công khai cho preflight và quan sát giao diện, không đăng nhập/POST/seed. |
| MySQL website | C:/laragon/data/mysql-8.4 | Đã kiểm phiên bản và thư mục dữ liệu bằng truy vấn chỉ đọc. |
| Server QA chính | http://127.0.0.1:8096 | HTTP, UI, API và ghi dữ liệu chỉ trong schema QA. |
| Server QA thứ hai | http://127.0.0.1:8097 | Cùng schema/session config QA, PHP process khác dành cho các phép thử đồng thời. Dùng 8096 cho trình duyệt chính. |
| MySQL QA | 127.0.0.1:3307/sneakershop_qa_final_acceptance · C:\laragon\www\LTMNM_WebBanGiay-main\qa\mysql-data | Đã migrate schema mới, engine InnoDB và datadir tách 3306. |
| Storage QA | C:\Users\ADMIN\AppData\Local\Temp\sneakershop-final-acceptance-qa\storage | QA router dùng public root và public/storage riêng. Có hai ảnh JPG sao chép làm fixture. |
| Session/cache/queue QA | database trong schema QA, cookie sneakershop_final_acceptance | Bốn tài khoản QA và tập fixture, APP_DEBUG false. Worker đang chạy ở chế độ database. |
| Reverb QA | ws://127.0.0.1:8098 | Tiến trình local đã listen. Bundle QA build riêng với public key QA. Chưa thực thi kết nối WS theo người dùng, ACL hoặc gửi event. |
| Mailpit QA | SMTP 127.0.0.1:1036, inbox http://127.0.0.1:8106 | Mailer QA trỏ SMTP cục bộ. Chưa gửi mail nghiệp vụ. |
| PHPUnit do dự án cấu hình | 127.0.0.1:3307/sneakershop_qa | Guard Tests/TestCase.php cố định schema này. Suite gốc chạy ở đó. Kịch bản trình duyệt/API dùng schema final riêng. |

| Preflight | Phản hồi cuối |
| --- | --- |
| http://127.0.0.1:8000/ | HTTP 200 |
| http://127.0.0.1:8000/up | HTTP 200 |
| http://127.0.0.1:8096/up | HTTP 200 |
| http://127.0.0.1:8097/up | HTTP 200 |
| http://127.0.0.1:8106/api/v1/info | HTTP 200 |
| http://127.0.0.1:8096/storage/products/qa-final-main.jpg | HTTP 200 |

- Một yêu cầu /up ở 8000 ban đầu timeout; lần preflight sau nhận 200 cùng với trang chủ. Kiểm lại nếu tái diễn. Health chỉ xác nhận Laravel phục vụ được request, không kết luận nghiệp vụ hoặc tích hợp.

| Asset entry | Manifest đang dùng ở 8000 | Bundle QA riêng | QA preflight |
| --- | --- | --- | --- |
| CSS | assets/app-21lrUIi5.css | assets/app-21lrUIi5.css | HTTP 200 |
| JS | assets/app-0UhYRX1_.js | assets/app-9pp7S6Um.js | HTTP 200 |

- Runtime QA nằm dưới `C:\Users\ADMIN\AppData\Local\Temp\sneakershop-final-acceptance-qa`. Chứa fixture.php, router.php, runtime-env.json, credentials.json, fixtures.json, baseline.sql, pids.json và log. Dữ liệu bí mật của môi trường chỉ nằm tại runtime QA. Không đưa mật khẩu/APP_KEY/token vào report, trace hay CSV.

## Tài khoản và fixture đã chuẩn bị

| Vai trò | Tài khoản / trạng thái | Dữ liệu |
| --- | --- | --- |
| GUEST | Context mới, xóa cookie và localStorage khi cần | Không có giỏ anonymous. Laravel có thể cấp cookie guest sau GET. |
| CUSTOMER_A | final-a@qa.test | Hồ sơ mã tỉnh/phường, cart có SKU qty 2, wishlist, review đã ghi ở SKU khác, nhiều đơn và cả 4 trạng thái. |
| CUSTOMER_A ở trạng thái rỗng | final-empty@qa.test | User thường đại diện cho nhánh A chưa có đơn, chưa có giỏ, chưa thích/chưa đánh giá. |
| CUSTOMER_B | final-b@qa.test | Hồ sơ địa chỉ legacy, một đơn riêng, quyền độc lập với A. |
| ADMIN | final-admin@qa.test | Một tài khoản is_admin cho admin web. Khi kiểm API, lấy token bằng login API chung. |

- DB QA có 17 users (4 tài khoản có mật khẩu lưu cho QA), 30 sản phẩm, 29 SKU, 18 đơn, 1 review. Phân trang admin có thêm 13 user synthetic. Hiện có 0 job sau chuẩn bị. Lấy ID và slug từ fixtures.json.

- SKU cho tiền 499999, 500000, 500001; cha 500000 và SKU 650000; biến thể tắt, tồn 0/1, cha ẩn, sản phẩm xóa mềm có lịch sử, sản phẩm không biến thể và dữ liệu legacy chưa chuyển. Có category/brand active, empty và inactive, nhóm trên 12 dòng, 2 tổ hợp size/màu loại trừ lẫn nhau, ảnh đúng/thiếu/gallery và case không ảnh.

- Fixture đơn có pending, processing, completed, cancelled, dữ liệu lịch sử khi xóa mềm và >15 đơn. Để kiểm tranh SKU cuối, tạo cart riêng cho cả A và B với last-sku trước khi bắn đồng thời. Các ca thiên về rollback, giới hạn 2048 KiB và app 500 chủ động sinh thêm dữ liệu trong từng fixture QA như CSV chỉ ra.

- Token Sanctum dùng riêng cho test HTTP, tạo lúc thực thi qua API login. Cookie guest/A/B/admin chạy ở context độc lập. Ca login hai nơi của A chủ động vô hiệu phiên QA cũ nên phải chạy nối tiếp, không dùng token hoặc kho phiên chung với ca khác.

## Cách sử dụng cho lượt chạy tiếp theo

- Trước mọi lần ghi, đọc DATABASE(), @@port và storage_path từ app QA. Chỉ chấp nhận schema QA trên cổng 3307 và thư mục storage QA. Dùng snapshot baseline.sql để dựng schema phụ độc lập nếu cần chạy song song. Ca stock/job nên chụp trước/sau và dùng id/slug được đặt tên theo ca.

- PHPUnit chạy bằng `php vendor/bin/phpunit` theo config hiện có. Với kiểm auth/CSRF, mail hoặc socket thật, dùng HTTP trên 8096 với web middleware bật và process 8097 khi cần cạnh tranh. Feature tests tiện cho fault injection và rollback. Ca CSS/UI chụp Chromium tại 1440×900, 390×844, 320×568. Kiểm browser DevTools/console và lưu screenshot, trace hoặc log rồi che dữ liệu QA nhạy cảm.

- Khi cần dùng Artisan từ một terminal mới, nạp profile QA từ runtime trước và so guard DB. Profile chứa giá trị nội bộ, tránh in ra console.

~~~powershell
$qaRun = Join-Path $env:TEMP "sneakershop-final-acceptance-qa"
$qaSettings = Get-Content -Raw (Join-Path $qaRun "runtime-env.json") | ConvertFrom-Json
foreach ($setting in $qaSettings.PSObject.Properties) {
    [Environment]::SetEnvironmentVariable($setting.Name, [string]$setting.Value)
}
if ($env:DB_PORT -ne "3307" -or $env:DB_DATABASE -ne "sneakershop_qa_final_acceptance") {
    throw "Sai schema QA"
}
~~~

## Điều kiện còn thiếu hoặc phải xác nhận

| Điều kiện | Trạng thái chuẩn bị | Ca ảnh hưởng |
| --- | --- | --- |
| Gemini thật | QA chưa có API key riêng. Mock có thể dùng cho công thức phản hồi/lỗi. Chờ khóa QA để đối chiếu gợi ý và catalog thực. | TC_BOT_002 và nhánh upstream thật. |
| TestSprite runner | Cấu hình runner cục bộ access denied. Lịch sử không có raw run ID. Dùng Playwright cho smoke song song, giữ ca TestSprite riêng. | AUDIT_TS_SMOKE. |
| Realtime bản 8000 | Bản local đang cấu hình broadcast log và không có cấu hình Reverb cho bundle ở 8000. QA có bundle Reverb và listener riêng, cần chạy socket, ACL và event nghiệp vụ trong lượt sau. | AUDIT_RT_TRANSPORT, AUDIT_RT_QA_BUILD, TC_RT_002–004. |
| Lịch sử Git | Thiếu metadata. Có fingerprint nguồn và route inventory làm mốc. | Định danh commit khi bàn giao bản nghiệm thu. |
| Ảnh mẫu đã lưu trên website | Lượt cũ có dữ liệu demo dùng ảnh sai model. Chỉ quan sát ở 8000. Fixture QA và ảnh đúng mẫu cho phép tách lỗi dữ liệu khỏi lỗi giao diện. | Kiểm kê ảnh và visual regression. |

Trong Prompt 1 chỉ dựng môi trường, kiểm liveness và đối chiếu cấu hình. Các testcase đều để Chưa chạy.
