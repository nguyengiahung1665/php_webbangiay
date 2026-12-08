# Bằng chứng kiểm thử SneakerShop

Bản thực thi chỉ tổng hợp lượt chạy hiện tại. Các lần chạy lại giữ được log theo thời gian. Kết quả từng mã và từng viewport nằm trong [CSV thực thi](05-Ket-qua-thuc-thi.csv).

## Nhật ký mới ghi theo ca

| Nhật ký | Lượt ghi | Đạt | Không đạt | Bị chặn | Chưa chạy | Đầu UTC | Cuối UTC |
| --- | --- | --- | --- | --- | --- | --- | --- |
| [account.ndjson](evidence/account.ndjson) | 22 | 21 | 1 | 0 | 0 | 2026-11-21T02:57:14.701Z | 2026-11-21T03:03:45.201Z |
| [admin.ndjson](evidence/admin.ndjson) | 12 | 7 | 5 | 0 | 0 | 2026-11-21T03:05:04.964Z | 2026-11-21T03:06:09.862Z |
| [bot.ndjson](evidence/bot.ndjson) | 13 | 11 | 0 | 2 | 0 | 2026-11-21T02:48:19.933Z | 2026-11-21T02:48:32.888Z |
| [browser-tail.ndjson](evidence/browser-tail.ndjson) | 21 | 18 | 1 | 0 | 2 | 2026-11-21T03:15:11.194Z | 2026-11-21T03:18:25.809Z |
| [catalog.ndjson](evidence/catalog.ndjson) | 22 | 20 | 2 | 0 | 0 | 2026-11-21T02:50:04.028Z | 2026-11-21T02:50:30.075Z |
| [checkout-views.ndjson](evidence/checkout-views.ndjson) | 9 | 9 | 0 | 0 | 0 | 2026-11-21T03:05:29.898Z | 2026-11-21T03:06:28.878Z |
| [commerce-tail.ndjson](evidence/commerce-tail.ndjson) | 10 | 8 | 1 | 0 | 1 | 2026-11-21T03:16:49.822Z | 2026-11-21T03:18:26.799Z |
| [commerce.ndjson](evidence/commerce.ndjson) | 7 | 4 | 3 | 0 | 0 | 2026-11-21T03:03:23.400Z | 2026-11-21T03:05:18.590Z |
| [contracts.ndjson](evidence/contracts.ndjson) | 173 | 171 | 2 | 0 | 0 | 2026-11-21T02:45:20.503Z | 2026-11-21T02:46:47.729Z |
| [delivery.ndjson](evidence/delivery.ndjson) | 2 | 0 | 1 | 1 | 0 | 2026-11-21T03:23:46.582Z | 2026-11-21T03:23:46.585Z |
| [history.ndjson](evidence/history.ndjson) | 2 | 1 | 1 | 0 | 0 | 2026-11-21T03:06:15.079Z | 2026-11-21T03:06:17.130Z |
| [http-tail.ndjson](evidence/http-tail.ndjson) | 10 | 10 | 0 | 0 | 0 | 2026-11-21T03:19:02.221Z | 2026-11-21T03:19:44.251Z |
| [mail.ndjson](evidence/mail.ndjson) | 3 | 3 | 0 | 0 | 0 | 2026-11-21T02:53:18.424Z | 2026-11-21T02:53:18.600Z |
| [ops.ndjson](evidence/ops.ndjson) | 3 | 3 | 0 | 0 | 0 | 2026-11-21T03:07:43.172Z | 2026-11-21T03:08:00.550Z |
| [queue.ndjson](evidence/queue.ndjson) | 4 | 3 | 1 | 0 | 0 | 2026-11-21T03:08:02.437Z | 2026-11-21T03:10:14.861Z |
| [realtime.ndjson](evidence/realtime.ndjson) | 8 | 8 | 0 | 0 | 0 | 2026-11-21T02:53:05.516Z | 2026-11-21T03:21:07.571Z |
| [security.ndjson](evidence/security.ndjson) | 8 | 8 | 0 | 0 | 0 | 2026-11-21T02:46:54.164Z | 2026-11-21T02:47:35.699Z |
| [storage.ndjson](evidence/storage.ndjson) | 3 | 3 | 0 | 0 | 0 | 2026-11-21T02:53:25.841Z | 2026-11-21T02:53:28.708Z |
| [ui-images.ndjson](evidence/ui-images.ndjson) | 70 | 68 | 2 | 0 | 0 | 2026-11-21T02:54:44.519Z | 2026-11-21T03:04:04.491Z |
| [ui-recheck.ndjson](evidence/ui-recheck.ndjson) | 90 | 81 | 9 | 0 | 0 | 2026-11-21T02:47:19.179Z | 2026-11-21T02:54:36.217Z |
| [ui.ndjson](evidence/ui.ndjson) | 335 | 301 | 34 | 0 | 0 | 2026-11-21T02:41:54.926Z | 2026-11-21T02:56:15.819Z |

## Kiểm tra backend, nguồn và tích hợp

- [PHPUnit mới](evidence/phpunit-junit.json), [Vite build](evidence/build.log), [danh sách tiến trình chạy lại harness](evidence/replay/processes.json). Nhật ký PHPUnit công bố tên phương thức, thời gian, assertion và kết quả. Các tệp JUnit/log quá chi tiết ở vùng runtime QA riêng.

- [Tranh chấp thật ở hai tiến trình](evidence/replay/concurrency.json). Bằng chứng gồm cổng HTTP, connection ID MySQL đã chồng lấn, tình trạng khóa và before/after.

- [Điều chỉnh cách ly kho ảnh](evidence/qa-storage-correction.json). Tệp do QA sinh được đối chiếu với MySQL chính ở chế độ đọc, chuyển về kho QA. Các ca storage được chạy lại với cùng kỳ vọng.

- [Hash HTTP của bundle](evidence/bundle-check.json). QA dùng cùng CSS đang phục vụ tại 8000 và bundle JS cấu hình Reverb QA. Vite tạo bản mới trong thư mục tạm. JS bản build mới trùng byte với JS ở 8000, CSS có hash khác.

- [Seeder QA hai lần](evidence/seeder-run.json). Tệp ghi bộ đếm, SKU, kho và hash định danh biến thể.

- [realtime-admin-bell.png](evidence/realtime-admin-bell.png)

- [realtime-customer-order.png](evidence/realtime-customer-order.png)

- [ui-FA-234-1024-GUEST.png](evidence/ui-FA-234-1024-GUEST.png)

- [ui-FA-232-1440-GUEST.png](evidence/ui-FA-232-1440-GUEST.png)

- [ui-live-1024-hamburger.png](evidence/ui-live-1024-hamburger.png)

## Ca Không đạt có bằng chứng

| Mã | Phân hệ | Tiêu đề | Testcase | Nhật ký |
| --- | --- | --- | --- | --- |
| BUG-001 | Header và responsive | Menu mobile mở bằng JavaScript nhưng drawer vẫn bị CSS ẩn ở 1024×768 | FA-234 | [ui-recheck.ndjson](evidence/ui-recheck.ndjson), [ui-FA-234-1024-GUEST.png](evidence/ui-FA-234-1024-GUEST.png), [ui-FA-234-1024-CUSTOMER_A.png](evidence/ui-FA-234-1024-CUSTOMER_A.png), [ui-FA-234-1024-ADMIN.png](evidence/ui-FA-234-1024-ADMIN.png), [delivery.ndjson](evidence/delivery.ndjson), [ui-live-1024-hamburger.png](evidence/ui-live-1024-hamburger.png) |
| BUG-002 | API danh sách sản phẩm | Query filter không đúng kiểu dẫn tới HTTP 500 | FA-196 | [catalog.ndjson](evidence/catalog.ndjson) |
| BUG-003 | Dữ liệu ảnh ở cổng 8000 | Một mẫu giày đang trỏ tới thumbnail của mẫu khác | FA-195 | [catalog.ndjson](evidence/catalog.ndjson) |
| BUG-004 | Quản trị danh mục | Slug trùng chưa được phản hồi theo validation | FA-210 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-005 | Quản trị thương hiệu | Slug trùng chưa được phản hồi theo validation | FA-211 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-006 | Tạo sản phẩm admin | Giá vượt giới hạn lưu trữ trả HTTP 500 thay vì lỗi validation | FA-207 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-007 | Checkout COD | Dữ liệu điện thoại sai vẫn được chấp nhận | FA-382 | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-008 | Đánh giá đồng thời | Hai yêu cầu đồng thời lưu trùng đánh giá cho cùng khách và sản phẩm | FA-203 | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-009 | Yêu thích | Hai lần toggle song song của cùng khách có thể trả HTTP 500 | FA-202 | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-010 | Yêu thích | Danh sách yêu thích trả HTTP 500 sau khi sản phẩm đã lưu bị xóa mềm | FA-202 | [commerce.ndjson](evidence/commerce.ndjson) |
| BUG-011 | Quản trị biến thể | Tổ hợp size và màu trùng trả HTTP 500 | FA-208 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-012 | Quản trị đơn hàng | POST cho đổi completed sang pending dù giao diện khóa thao tác | FA-212 | [admin.ndjson](evidence/admin.ndjson) |
| BUG-013 | Quản trị sản phẩm | Hai yêu cầu tạo cùng tên gây HTTP 500 ở một yêu cầu | FA-207 | [admin.ndjson](evidence/admin.ndjson) |

Khi chạy lại, lựa đúng mã và viewport, giữ context và fixture theo CSV. Không đưa password, token, key, cookie hoặc URL ký vào log chia sẻ.
