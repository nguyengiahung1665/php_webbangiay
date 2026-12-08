# Nghiệm thu SneakerShop

**Thời điểm báo cáo** 2026-11-20T19:45:40+07:00

**Kết luận** Chưa đủ điều kiện nghiệm thu toàn bộ. Lỗi danh mục/thương hiệu tái hiện được. Bundle đang phục vụ thiếu thiết lập Reverb phía trình duyệt. Smoke TestSprite và lượt gọi Gemini thật còn bị chặn.

Workbook có **159 ca** · 134 Đạt, 5 Không đạt, 3 Bị chặn, 17 Chưa chạy. Ca bổ sung có **25 mã** · 20 Đạt, 3 Không đạt, 2 Bị chặn, 0 Chưa chạy. Mỗi mã có một trạng thái tổng hợp. Ca mới chạy một phần giữ **Chưa chạy** nếu kỳ vọng gốc vẫn còn nhánh chưa xác minh.

- [Kết quả theo mã ca](Ket-qua-theo-ma-ca.csv) gồm đủ tám cột yêu cầu và dữ liệu thực quan sát.
- [Danh mục gốc theo sheet và dòng Excel](Danh-muc-ca-goc.csv) lưu điều kiện, bước, dữ liệu, kỳ vọng, điều kiện sau nguyên văn. Kết quả và trạng thái cũ không được nhập vào ma trận lượt mới.
- [Tổng hợp số liệu](Tong-hop.json) và [danh sách 80 route đã nạp, gồm 22 route API](evidence/routes.json).

## Bản và môi trường kiểm

- Có `artisan`; thư mục giải nén không có Git metadata, vì vậy không có commit, branch hay diff Git để ghi. SHA-256 ZIP tham chiếu `a35a02426e76ade6d71812d3bc44583a1646a25e8cb2e202e20930ba485987c6`.
- Mã nguồn và lockfile được lấy dấu vân tay SHA-256 `86198224cbf3aa4615dfda1dbd60166e1b1d4d3defe34c98709e3a86eec4e16c`; manifest frontend `d44c55aeb4e185998f0c5478233e326b2e354c36756345bce8055785563b0dcf`. Cùng dấu vân tay ở đầu và cuối lượt. [Thông tin môi trường](evidence/environment.json).
- PHP 8.3.30, Laravel v13.20.0, MySQL 8.4.3. `8000` dùng cho GET công khai; `/dang-nhap` là trang đăng nhập thật. Fixture `qa-shoe-1` trả 404 trên 8000 và 200 trên hai HTTP QA 8091/8093. MySQL QA là `sneakershop_qa:3307`, datadir `qa/mysql-data`. Hai tiến trình QA dùng cùng instance MySQL. [Bằng chứng môi trường](evidence/environment.json).
- Dùng các phiên khách A, B, admin riêng. Viewport ghi theo từng lượt. Chromium chạy 1440×900, 390×844 và 320×568 ở các ca chính đã ghi, gồm trang chủ, lọc/phân trang, sản phẩm/giỏ/COD, widget và form admin. [Ảnh lọc trên 320×568](evidence/320x568-catalog-page2.png), [ảnh lỗi checkout trên 390×844](evidence/390x844-checkout-errors.png), [ảnh form admin trên 320×568](evidence/320x568-product-edit-before-save.png).
- **Laravel 53 test, 556 assertion**, schema `sneakershop_qa_acceptance_20261120` mới trên MySQL QA. Chạy migrate thông thường và giao dịch kiểm thử. Lượt đầu trên schema có dữ liệu tồn tại gặp ba assertion do token và lựa chọn lọc đã có từ fixture. Lượt schema trống loại được nhiễu đó. [JUnit lượt sạch](evidence/laravel-isolated.xml), [tóm tắt lượt đầu](evidence/laravel-preexisting.json).
- TestSprite bootstrap hết 300 giây. Lệnh chạy do MCP trả về gặp `EPERM` tại thư mục CLI trước khi có trình duyệt/TestSprite run ID. Log cũ có 401; lỗi lượt hiện tại là quyền truy cập. Smoke Playwright trên trang đang chạy xác minh ảnh sản phẩm decode được và CTA/thẻ mở được trang đích ở từng viewport. [TestSprite](evidence/testsprite.json), [smoke Chromium](evidence/smoke.json), [ảnh sản phẩm desktop](evidence/1440x900-product-image.png).
- Nguồn ứng dụng và Excel gốc không đổi. Test CLI có thao tác ghi vào đường dẫn cố định sẵn có `qa/evidence/cli-fixture-before.json`, vì vậy tệp bằng chứng QA cũ đó đã được test ghi lại. Phiên này chưa xác minh được nội dung trước đó để khôi phục. Các deliverable mới nằm riêng dưới thư mục báo cáo này.

## Bằng chứng trọng điểm

| Điểm kiểm | Quan sát thực tế | Bằng chứng |
|---|---|---|
| Giá SKU | Giá cha 500.000đ, đơn giá SKU 650.000đ, SL 2. Giỏ và checkout ghi 1.300.000đ, ship 0đ. Đơn fixture 126, dòng lưu đơn giá 650.000đ, tồn 5 → 3. API trả 200 cùng giá và tổng. Mailpit nhận thư đúng người nhận QA, mã đơn, SKU và tổng tiền. | [Giỏ/checkout/API/MySQL](evidence/price.json), [email](evidence/integrations.json) |
| Mua SKU cuối | Hai HTTP server và hai kết nối request ở trạng thái Execute dưới khóa fixture. Phản hồi 201/422, tồn 1 → 0, đúng một đơn pending. | [Đồng thời trên MySQL](evidence/concurrency.json) |
| Gửi lại checkout | Hai request cùng giỏ trả 201/422 và trừ đúng một SKU. Phát lại POST web hợp lệ trả 302 về cùng đơn 126, vẫn một đơn và tồn 3. | [Đồng thời](evidence/concurrency.json), [phát lại web](evidence/price.json) |
| Hủy đồng thời | Hai POST admin trả 302, một đơn chuyển cancelled, tồn 4 → 5. Ca hủy đơn SL 2 và khôi phục thiếu tồn được kiểm riêng bằng Laravel. | [Đồng thời](evidence/concurrency.json), [JUnit](evidence/laravel-isolated.xml) |
| Rollback khi sửa | Biến thể đúng đứng trước ID sai sản phẩm. Validation báo `variants.1.id`; tên và tồn giữ nguyên, ảnh cũ còn, ảnh tải mới không còn. Có ca inject lỗi insert gallery trên Storage fake. | [JUnit MySQL](evidence/laravel-isolated.xml) |
| Lịch sử và ảnh | Sau đổi SKU/size/màu, API vẫn đọc snapshot. Xóa mềm sản phẩm làm trang công khai trả 404, ảnh đang dùng của sản phẩm vẫn truy cập được và SKU đã mua còn trên API/admin. Chặn xóa danh mục/hãng liên quan ngay cả khi sản phẩm bị xóa mềm. | [CRUD admin](evidence/admin-crud.json), [JUnit](evidence/laravel-isolated.xml) |
| Phân trang thật | Cả ba viewport đã bấm trang 2. `search=QA shoe`, `size=42`, `sort=latest` được giữ, trang 1 có 12 mục, trang 2 không lặp slug, xóa lọc quay về URL sạch. | [Danh mục](evidence/catalog.json) |
| Chatbot HTTP | CSRF hợp lệ. Độ dài 0/501 trả JSON 422, độ dài 500 qua validation và trả 503 vì thiếu cấu hình Gemini QA. Laravel mock 500 trả 200, lần gửi 21 trả 429. Chromium mock kiểm nút gửi mở lại sau lỗi và markup hiển thị thành text. | [HTTP thực](evidence/http-boundaries.json), [UI mock](evidence/shop.json), [JUnit](evidence/laravel-isolated.xml) |
| Email/queue | Trước worker có 22 job; sau worker 0 job chờ, 22 DONE, 0 FAIL. Mailpit từ 65 lên 76 thư và tìm thấy thư đúng đơn giá fixture. | [Job và hộp thư](evidence/integrations.json), [worker](evidence/queue-worker.log) |
| Realtime | HTTP auth kênh đơn A: A/admin 200, B 403. Kênh admin: admin 200, A/B 403. Bundle hiện hành không khởi tạo Echo. Bundle QA nạp riêng đã nhận sự kiện thật không F5, xác minh A đổi badge và B không nhận dữ liệu. Bằng chứng này dành cho bundle QA. | [HTTP và bundle đang phục vụ](evidence/integrations.json), [dấu vân tay bundle QA](evidence/realtime-bundle-identity.json) |

## Lỗi website

### Mức cao · Danh mục hoặc hãng trả sai sản phẩm

Mã `TC_HOME_003` và `AUDIT_CATALOG_PATH_CACHE`. Mở danh sách chung, rồi bấm category/brand trên trang chủ với cache đã có. Trang hiện nhóm được chọn nhưng thẻ sản phẩm có thể thuộc nhóm khác. Thử độc lập lại trên QA với cùng query ở danh sách chung và landing theo slug.

- `/danh-muc/cat6b003b0cae00b` hiển thị 12 thẻ sau khi làm nóng danh sách chung. Có 11 slug ngoài tập tham chiếu (1 mục). Truy vấn lọc tường minh trả 1 thẻ.
- `/thuong-hieu/qa-brand-14` hiển thị 12 thẻ sau khi làm nóng danh sách chung. Có 12 slug ngoài tập tham chiếu (1 mục). Truy vấn lọc tường minh trả 1 thẻ.

Điểm nghi vấn là `routes/web.php:49` và `:53` merge slug vào request, trong khi `app/Http/Controllers/ProductController.php:20` tạo cache key từ query string. Đề xuất đưa route và các bộ lọc đã chuẩn hóa vào khóa cache, rồi kiểm hồi quy cold/warm cho category, brand và danh sách chung. [Bằng chứng so slug và HTTP API](evidence/catalog-followup.json).

## Khác biệt giữa kỳ vọng Excel và hành vi đã chạy

- **Trung bình · `TC_ACART_003`**. Excel nêu 404 khi B yêu cầu cart item của A. API trả PUT 422 và DELETE 404, dòng A nguyên trạng. Kiểm hợp đồng của `PUT /api/cart/{id}` tại `app/Http/Controllers/Api/CartController.php` và `app/Services/CartService.php`. Nếu 404 là hợp đồng đã duyệt, làm cho hai phương thức nhất quán. [HTTP giỏ bằng phiên A/B](evidence/cart-flows.json).
- **Trung bình · `TC_CLI_003`**. Excel kỳ vọng sinh lại từ legacy. Chạy hai lần trên fixture cô lập cho thấy lệnh giữ ID, giá, tồn, dòng đã xóa mềm và khóa ngoại. Cần chốt ngữ nghĩa `--force` với bên nghiệm thu trước khi sửa lệnh hoặc cập nhật workbook. Điểm đối chiếu `app/Console/Commands/GenerateProductVariants.php`. [JUnit](evidence/laravel-isolated.xml).
- **Ghi chú phạm vi**. `TC_BOT_007` còn nhắc view thiếu trong ZIP. Ứng dụng hiện trả 404 vì route thử đã gỡ. `TC_CART_009` mô tả giá web lấy theo sản phẩm cha, nhưng lượt fixture 500.000đ/650.000đ đã quan sát dùng giá SKU. Chưa thay các kỳ vọng gốc. Đơn cancelled vẫn cho phép viết đánh giá trong test MySQL, cần diễn giải cụm “đã mua” nếu trạng thái này cần bị loại. [Routes](evidence/routes.json), [ca giá](evidence/price.json), [JUnit](evidence/laravel-isolated.xml).

## Trở ngại môi trường

- **Cao · TestSprite smoke**. MCP khởi tạo và trả lệnh CLI, nhưng Node bị từ chối đọc thư mục cài đặt đã nêu. Cần cho runner chạy được CLI TestSprite trong môi trường workspace. Ca chưa có run ID và kết quả browser TestSprite. [Bằng chứng](evidence/testsprite.json).
- **Cao · Realtime của bundle đang phục vụ**. Tải dashboard bằng phiên admin và trang shop của khách. `window.Echo` không được khởi tạo, không mở WebSocket. `resources/js/app.js:16` yêu cầu `VITE_REVERB_APP_KEY` lúc build. Cần cấu hình biến Vite theo môi trường và phát hành bundle tương ứng, sau đó chạy lại hai luồng giao nhận sự kiện trên bundle nghiệm thu. [Quan sát lúc tải](evidence/integrations.json), [bundle QA riêng](evidence/realtime-bundle-identity.json).
- **Trung bình · Gemini thật**. Không có credential QA được chỉ định. Endpoint đã kiểm trực tiếp với khóa trống và mock. Ca gợi ý sản phẩm thật cần credential QA hợp lệ được cấu hình tại môi trường. [HTTP](evidence/http-boundaries.json).

## Tổng hợp theo sheet

| Sheet | Đạt | Không đạt | Bị chặn | Chưa chạy | Tổng |
|---|---:|---:|---:|---:|---:|
| Hướng dẫn | 0 | 0 | 0 | 0 | 0 |
| Tổng hợp | 0 | 0 | 0 | 0 | 0 |
| Trang chủ | 3 | 1 | 0 | 2 | 6 |
| Điều hướng và responsive | 3 | 0 | 0 | 3 | 6 |
| Đăng nhập và đăng xuất | 6 | 0 | 0 | 0 | 6 |
| Đăng ký | 4 | 0 | 0 | 0 | 4 |
| Quên và đặt lại mật khẩu | 4 | 0 | 0 | 0 | 4 |
| Tìm kiếm và bộ lọc | 8 | 0 | 0 | 2 | 10 |
| Chi tiết sản phẩm | 5 | 0 | 0 | 0 | 5 |
| Giỏ hàng | 9 | 0 | 0 | 0 | 9 |
| Đặt hàng COD | 10 | 0 | 0 | 0 | 10 |
| Đơn hàng khách | 4 | 0 | 0 | 0 | 4 |
| Yêu thích | 4 | 0 | 0 | 0 | 4 |
| Đánh giá sản phẩm | 3 | 1 | 0 | 1 | 5 |
| Hồ sơ cá nhân | 4 | 0 | 0 | 1 | 5 |
| Đổi mật khẩu | 3 | 0 | 0 | 0 | 3 |
| Chatbot Sneaker AI | 6 | 0 | 1 | 0 | 7 |
| Quyền và giao diện admin | 2 | 0 | 0 | 1 | 3 |
| Dashboard admin | 3 | 0 | 0 | 0 | 3 |
| Sản phẩm admin | 11 | 0 | 0 | 1 | 12 |
| Danh mục admin | 5 | 0 | 0 | 2 | 7 |
| Thương hiệu admin | 5 | 0 | 0 | 2 | 7 |
| Đơn hàng admin | 6 | 0 | 0 | 1 | 7 |
| Người dùng admin | 2 | 0 | 0 | 0 | 2 |
| Thông báo realtime | 2 | 0 | 2 | 0 | 4 |
| Email và hàng đợi | 4 | 0 | 0 | 0 | 4 |
| API xác thực và hồ sơ | 5 | 0 | 0 | 0 | 5 |
| API danh mục sản phẩm | 3 | 0 | 0 | 1 | 4 |
| API giỏ hàng | 2 | 1 | 0 | 0 | 3 |
| API yêu thích | 2 | 0 | 0 | 0 | 2 |
| API đơn hàng | 3 | 0 | 0 | 0 | 3 |
| API đánh giá | 1 | 1 | 0 | 0 | 2 |
| Tiện ích dòng lệnh | 2 | 1 | 0 | 0 | 3 |
| Ca bổ sung | 20 | 3 | 2 | 0 | 25 |

## Các mã còn chờ

- **Trang chủ · Chưa chạy** — TC_HOME_005, TC_HOME_006.
- **Điều hướng và responsive · Chưa chạy** — TC_UI_001, TC_UI_004, TC_UI_006.
- **Tìm kiếm và bộ lọc · Chưa chạy** — TC_CAT_008, TC_CAT_009.
- **Đánh giá sản phẩm · Chưa chạy** — TC_REV_001.
- **Hồ sơ cá nhân · Chưa chạy** — TC_PRO_003.
- **Chatbot Sneaker AI · Bị chặn** — TC_BOT_002.
- **Quyền và giao diện admin · Chưa chạy** — TC_ACL_003.
- **Sản phẩm admin · Chưa chạy** — TC_AP_010.
- **Danh mục admin · Chưa chạy** — TC_AC_002, TC_AC_003.
- **Thương hiệu admin · Chưa chạy** — TC_AB_002, TC_AB_003.
- **Đơn hàng admin · Chưa chạy** — TC_AO_002.
- **Thông báo realtime · Bị chặn** — TC_RT_002, TC_RT_003.
- **API danh mục sản phẩm · Chưa chạy** — TC_ACAT_001.
- **Ca bổ sung · Bị chặn** — AUDIT_TS_SMOKE, AUDIT_RT_TRANSPORT.

**Không áp dụng theo route hiện hành**. Thanh toán online, chỉnh sửa/xóa người dùng qua trang quản trị, và route demo chatbot đã gỡ. Trang người dùng admin có chức năng danh sách. Kiểm tra liên kết mailto có trong phạm vi, thao tác đăng ký newsletter vào DB không thuộc nghiệp vụ hiện hành. [Danh sách route](evidence/routes.json).
