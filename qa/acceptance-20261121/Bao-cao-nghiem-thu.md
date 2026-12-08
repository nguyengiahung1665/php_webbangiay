# Báo cáo nghiệm thu SneakerShop

Lượt kiểm ngày 21/11/2026 (Asia/Saigon). Các mã gốc và kỳ vọng được đọc trực tiếp từ workbook. Kết quả dùng bằng chứng trong thư mục lượt kiểm này.

**186 ca** gồm 159 mã gốc trên 31 sheet và 27 ca bổ sung. 173 Đạt · 10 Không đạt · 3 Bị chặn · 0 Chưa chạy.

Xem [kết quả theo mã ca](Ket-qua-theo-ma-ca.csv), [danh mục nguyên gốc](Danh-muc-ca-goc.csv) và [tổng hợp có cấu trúc](Tong-hop.json).

## Phạm vi và môi trường

- Bản thư mục tại C:/laragon/www/LTMNM_WebBanGiay-main có artisan và không có metadata Git. Định danh bằng SHA-256 của manifest 177 tệp: C64E9D731F9D422A10C84204CFB70423CF9F65E6B2CB8329CBD4BD878F079F69. [Manifest](evidence/source-sha256.txt).
- Workbook gốc tìm thấy trong Downloads. SHA-256 9C63B9469D4DDF37E3E0F0D2B25AEA763AABE4A04B74B7DC1F252C0B6894790F. CSV danh mục giữ tên sheet, số dòng, mã, điều kiện và kỳ vọng.
- Cổng 8000 ban đầu chưa kết nối, sau đó trả 200 cho /, /dang-nhap, /san-pham và asset SVG. Các ca ở cổng này dùng GET công khai. Phiên web ghi dữ liệu ở 8091 và 8093 dùng MySQL 8.4.3 trên 3307, schema sneakershop_qa_acceptance_20261121. Schema trống mở ở 8094. PHPUnit có schema riêng. [HTTP](evidence/http-smoke.json) · [Routes](evidence/routes.json).
- TestSprite MCP nhận đúng một ca smoke. CLI trả Access denied, exit 1, trước khi sinh raw report hoặc ID lượt chạy. Chromium chạy thay thế ở 1440×900, 390×844 và 320×568 theo từng dòng kết quả. [TestSprite](evidence/testsprite.json) · [Smoke Chromium](evidence/smoke.json).
- PHPUnit trên MySQL chạy 53 test, 556 assertion, 0 lỗi và 0 ca bỏ qua. Lượt đầu khởi chạy với APP_ENV local gây 419 trong harness; lần xác minh chạy với APP_ENV testing. [JUnit đã rút gọn](evidence/laravel-mysql.json).
- Ca dùng fixture ghi đã được chạy trên các schema mới, khởi tạo bằng migrate và fixture tổng hợp. Bộ test CLI dùng fixture transaction. Đối chiếu cuối lượt cho thấy 177 tệp nguồn trong manifest và workbook gốc giữ nguyên. [Đối chiếu SHA-256](evidence/provenance-check.json).

## Kết quả theo sheet

| Sheet | Đạt | Không đạt | Bị chặn | Chưa chạy | Tổng |
|---|---:|---:|---:|---:|---:|
| Trang chủ | 5 | 1 | 0 | 0 | 6 |
| Điều hướng và responsive | 5 | 1 | 0 | 0 | 6 |
| Đăng nhập và đăng xuất | 6 | 0 | 0 | 0 | 6 |
| Đăng ký | 4 | 0 | 0 | 0 | 4 |
| Quên và đặt lại mật khẩu | 4 | 0 | 0 | 0 | 4 |
| Tìm kiếm và bộ lọc | 10 | 0 | 0 | 0 | 10 |
| Chi tiết sản phẩm | 5 | 0 | 0 | 0 | 5 |
| Giỏ hàng | 9 | 0 | 0 | 0 | 9 |
| Đặt hàng COD | 10 | 0 | 0 | 0 | 10 |
| Đơn hàng khách | 4 | 0 | 0 | 0 | 4 |
| Yêu thích | 4 | 0 | 0 | 0 | 4 |
| Đánh giá sản phẩm | 4 | 1 | 0 | 0 | 5 |
| Hồ sơ cá nhân | 5 | 0 | 0 | 0 | 5 |
| Đổi mật khẩu | 3 | 0 | 0 | 0 | 3 |
| Chatbot Sneaker AI | 6 | 0 | 1 | 0 | 7 |
| Quyền và giao diện admin | 3 | 0 | 0 | 0 | 3 |
| Dashboard admin | 3 | 0 | 0 | 0 | 3 |
| Sản phẩm admin | 12 | 0 | 0 | 0 | 12 |
| Danh mục admin | 7 | 0 | 0 | 0 | 7 |
| Thương hiệu admin | 7 | 0 | 0 | 0 | 7 |
| Đơn hàng admin | 7 | 0 | 0 | 0 | 7 |
| Người dùng admin | 2 | 0 | 0 | 0 | 2 |
| Thông báo realtime | 4 | 0 | 0 | 0 | 4 |
| Email và hàng đợi | 4 | 0 | 0 | 0 | 4 |
| API xác thực và hồ sơ | 5 | 0 | 0 | 0 | 5 |
| API danh mục sản phẩm | 4 | 0 | 0 | 0 | 4 |
| API giỏ hàng | 2 | 1 | 0 | 0 | 3 |
| API yêu thích | 2 | 0 | 0 | 0 | 2 |
| API đơn hàng | 3 | 0 | 0 | 0 | 3 |
| API đánh giá | 1 | 1 | 0 | 0 | 2 |
| Tiện ích dòng lệnh | 2 | 1 | 0 | 0 | 3 |
| Ca bổ sung | 21 | 4 | 2 | 0 | 27 |
| **Tổng** | 173 | 10 | 3 | 0 | 186 |

## Tiền, tồn và lịch sử đơn

- Cha 500.000đ, SKU 650.000đ, SL 2. Giỏ và checkout hiện 1.300.000đ, phí ship 0đ. MySQL và API trả đơn giá 650.000đ, SL 2 và tổng 1.300.000đ. Tồn 5 xuống 3. Gửi lại checkout đưa về cùng đơn, số đơn và tồn giữ nguyên. Worker xử lý hàng đợi và Mailpit nhận email có SKU và tổng tương ứng. [Giỏ, checkout, DB và API](evidence/price.json) · [Email](evidence/integrations.json).
- Hai tiến trình 8091/8093, InnoDB và khóa điều phối độc lập. Tranh SKU cuối trả một 201, một 422, đúng một đơn, tồn 1 xuống 0. Hủy cùng đơn hai lần trả 302 cả hai, còn một đơn cancelled và tồn 4 lên 5. Ca gửi lặp đồng thời giữ đúng một đơn. [Kết nối, request và số liệu](evidence/concurrency.json).
- Sửa sản phẩm với dòng hợp lệ đứng trước ID của sản phẩm khác trả lỗi variants.1.id. Sản phẩm, SKU và ảnh cũ giữ nguyên, file mới được dọn. Kiểm đường đi rollback của gallery bằng lỗi insert giả lập và Storage fake. [MySQL/PHPUnit](evidence/laravel-mysql.json).
- Sản phẩm QA đã đổi SKU, size, màu rồi xóa mềm. Khách vẫn xem dữ liệu lúc mua trên trang đơn. MySQL và API còn giữ giá, SKU, size và màu. Ảnh sản phẩm mới còn truy cập được sau xóa mềm. Trang admin cũng được đối chiếu đúng người nhận tổng hợp và snapshot của cùng đơn. [CRUD](evidence/admin-crud.json) · [Lịch sử khách](evidence/dashboard-orders.json) · [Lịch sử admin](evidence/last-targeted.json).

## Lỗi website

| Mức độ | Ca | Bước tái hiện và bằng chứng | Vị trí nghi vấn và đề xuất |
|---|---|---|---|
| Cao | TC_HOME_003, TC_UI_001, AUDIT_CATALOG_PATH_CACHE | Làm nóng trang danh sách rồi bấm danh mục hoặc hãng ở trang chủ hoặc menu. Landing có slug đúng nhưng trả nhiều sản phẩm ngoài tập fixture. [Hai lần đối chiếu](evidence/catalog-followup.json) · [Menu](evidence/final-ui.json) | routes/web.php và ProductController::index. Đưa slug lọc hiệu lực và tham số chuẩn hóa vào cache key; kiểm cách ly danh mục, hãng và danh sách mặc định. |
| Cao | TC_REV_002, TC_AR_001, AUDIT_REVIEW_CACHE | Mở PDP trước để cache; khách đủ điều kiện gửi review qua web hoặc API. Web 302, API 201 và MySQL có một review, PDP vẫn hiện 0. Xóa đúng cache key fixture rồi tải lại thấy review. [Trước](evidence/review-gallery.json) · [Sau](evidence/final-db-check.json) | ReviewController web/API và ProductController::show. Invalidate cache PDP sau khi lưu hoặc truy vấn đánh giá theo dữ liệu mới. |
| Trung bình | AUDIT_ORDER_MODAL_A11Y | Mở cập nhật trạng thái ở 1440, 390 và 320. Hộp nổi nhìn thấy, aria-hidden vẫn true, cây accessibility không có dialog, Escape không đóng. [Ba viewport](evidence/supplement.json) | resources/views/admin/orders/show.blade.php. Đồng bộ aria-hidden, xử lý Escape, quản lý focus và trả focus về nút mở. |
| Trung bình | AUDIT_HOME_IMAGE_CLICK_QA | Ở 1440×900, ảnh giải mã nhưng lần click mặc định vào link ảnh bị nút yêu thích chặn; 390 và 320 mở được. [Smoke](evidence/smoke.json) | Kiểm vùng bấm chồng nhau trong thẻ sản phẩm và khai báo CSS của nút yêu thích. |

## Sai lệch hợp đồng hoặc kỳ vọng Excel

- TC_ACART_003. Excel ghi 404 cho thao tác khác chủ sở hữu. PUT trả 422, DELETE trả 404. Dòng A còn nguyên. Chuẩn hóa mã HTTP theo hợp đồng đã thống nhất. [HTTP hai phiên](evidence/cart-flows.json).
- TC_CLI_003. Excel mô tả --force sẽ sinh lại biến thể legacy. Hai lượt trên fixture cho cùng snapshot gồm ID, giá, tồn, dòng đã nghỉ và tham chiếu. Xác nhận lại ý nghĩa --force trong lệnh artisan và tài liệu nghiệm thu. [PHPUnit/MySQL](evidence/laravel-mysql.json).
- TC_AO_002. Màn hình đơn pending đưa ra processing và cancelled theo luồng chuyển trạng thái. Workbook ghi có bốn trạng thái hợp lệ. Xác định rõ bốn trạng thái của vòng đời và các lựa chọn được phép ở mỗi trạng thái. [Form](evidence/supplement.json).

## Lỗi môi trường và mục không áp dụng

- **Chặn TestSprite**. CLI báo từ chối truy cập trong môi trường chạy hiện tại. Xác minh quyền thực thi và quyền đọc cấu hình của TestSprite trong phiên, sau đó chạy lại duy nhất ca trang chủ. Lượt này chưa nhận được lỗi 401 hay ID từ dịch vụ. [Kết quả](evidence/testsprite.json).
- **Chặn Gemini thật**. Thiếu credential QA. POST /chatbot/message đã được kiểm trực tiếp bằng CSRF thật, gồm 422 khi trống/quá 500 và 503 không cấu hình. Widget được kiểm thêm bằng mock có tải, gửi lại và hiển thị HTML dưới dạng chữ. [HTTP](evidence/http-boundaries.json) · [Chromium](evidence/chatbot-ui.json).
- **Chặn realtime ở bundle đang phục vụ**. Không có window.Echo hay socket dưới cấu hình hiện tại của asset, dù auth kênh trả đúng. Bundle build riêng của QA dùng Reverb thật và có lượt kiểm bổ sung với admin/A/B, hàng đợi và hộp thư Mailpit. Cần triển khai bundle có cấu hình realtime theo môi trường rồi chạy lại trên asset phục vụ chính thức. [Asset hiện hành](evidence/integrations.json) · [Build QA](evidence/realtime-bundle-identity.json) · [Sự kiện](evidence/realtime-final.json).
- Không áp dụng cho thanh toán online, CRUD người dùng quản trị, PUT/DELETE đơn qua API và route thử /chatbot-test. Routes hiện hành hỗ trợ COD, danh sách người dùng admin, API xem/tạo đơn và widget chat. [Routes hiện hành](evidence/routes.json).

## Ca còn thiếu bằng chứng

| Sheet | Mã TC | Trạng thái | Phần còn lại |
|---|---|---|---|
| Chatbot Sneaker AI | TC_BOT_002 | Bị chặn | Gọi Gemini với khóa QA và đối chiếu gợi ý với sản phẩm có hàng. |
| Ca bổ sung | AUDIT_TS_SMOKE | Bị chặn | Thực thi smoke TestSprite đến trình duyệt, lấy ID và bằng chứng. |
| Ca bổ sung | AUDIT_RT_TRANSPORT | Bị chặn | Chạy realtime trên bundle thực sự được phục vụ. |

Các chẩn đoán timeout hoặc xung đột phiên trong harness được giữ trong bằng chứng từng ca. Bản tổng hợp chỉ coi là sai lệch khi có quan sát tái hiện hoặc hợp đồng HTTP cụ thể.
