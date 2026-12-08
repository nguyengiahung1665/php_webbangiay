# Kiểm kê chức năng SneakerShop

Phạm vi được chốt bằng Laravel route:list, source đang có và bản ghi môi trường trong [tài liệu môi trường](04-Moi-truong-kiem-thu.md). Xem [ma trận vai trò](02-Ma-tran-vai-tro.csv) và [kế hoạch testcase](03-Ke-hoach-testcase.csv). Đây là ma trận thiết kế. Số liệu dưới đây là coverage dự kiến.

**64 chức năng**, **27 trang Blade từ controller**, **50 màn hình và bề mặt UI có ca kiểm độc lập**, **80 route đăng ký**, **380 testcase dự kiến**.

Trong 50 bề mặt có trang, biến thể danh sách dùng cùng template, các khu tương tác trong trang, trang lỗi framework và 3 mẫu email. Route ứng dụng gồm 30 Web shop, 23 Web admin và 22 API. Có thêm 5 route hạ tầng. Laravel gộp GET/HEAD trong một bản ghi và GET/POST/HEAD của broadcasting/auth trong một bản ghi.

## Phạm vi và nguồn

- Đối chiếu [186 dòng lịch sử](../acceptance-20261121/Ket-qua-theo-ma-ca.csv), [159 dòng ca gốc trên 31 sheet](../acceptance-20261121/Danh-muc-ca-goc.csv), [workbook](../acceptance-20261121/workbook-source.xlsx), [báo cáo nghiệm thu trước](../acceptance-20261121/Bao-cao-nghiem-thu.md) và [báo cáo sửa/kiểm lại](../acceptance-retest-20261121/Bao-cao-kiem-thu-lai.md). Đã so từng mã và kỳ vọng Excel theo tên sheet, số dòng. Mỗi mã cũ được gắn với kế hoạch mới. Trạng thái lịch sử không được chuyển sang lượt này.

- Đọc bằng chứng cũ gồm [PHPUnit trước](../acceptance-20261121/evidence/laravel-mysql.json), [JUnit sau sửa](../acceptance-retest-20261121/evidence/phpunit-after.xml), [Playwright sau sửa](../acceptance-retest-20261121/evidence/browser-after.json) và [TestSprite](../acceptance-20261121/evidence/testsprite.json). Kiểm kê qua source HTML/Blade và đăng ký route, chưa chạy các assertion chức năng của ma trận.

- Giao diện dùng Blade, JS và Vite. Validation nghiệp vụ ở controller/service và ràng buộc DB. Quyền tập trung ở middleware, scope theo user và callback channel. Không thấy Form Request, Policy hay Job/Notification tùy biến đang tham gia luồng chính. Lệnh variant và inspire ở app/Console hoặc routes/console.php. Job database được phát qua ShouldQueue/ShouldBroadcast của mail và event.

- State lưu trong MySQL. User có carts, reviews, wishlists và orders. Order có nhiều OrderItem với snapshot giá, SKU, size, màu. Product thuộc category/brand và có variants/images/reviews. Soft delete product/variant, FK, unique SKU/slug/wishlist và dữ liệu legacy có ca riêng. Các event OrderCreated và TestNotification hiện là định nghĩa chưa có luồng phát trong storefront hoặc admin, khác với NewOrderPlaced và OrderStatusUpdated đang được phát.

- Không áp dụng cho checkout online, giỏ vãng lai, khóa tài khoản, quy trình xác minh email, role phụ, CRUD user, admin API riêng, inbox khách, cập nhật/xóa review, tự hủy đơn, và endpoint chatbot thử. Trường email_verified_at chưa kích hoạt guard xác minh. Admin sử dụng API chung bằng token với giới hạn chủ sở hữu. CTA bản tin là mailto, URL Cloudinary cũ là URL đọc, upload/xóa ảnh hiện dùng disk public local.

## Cách đo coverage

- Truy vết 64/64 chức năng, 50/50 mã màn hình có ca UI riêng, 80/80 route, 81/81 cặp method/path không tính HEAD và 186/186 mã lịch sử. Có 44 alias HEAD trong route GET. Kiểm HEAD trong các dòng hợp đồng tương ứng và ghi kết quả từng method khi thực thi.

- Ưu tiên P0 cho tiền, tồn, auth, phân quyền, quyền sở hữu, dữ liệu/file và tính nguyên tử. Với nhiều mã trong một dòng nhóm, ghi bằng chứng cho từng endpoint và từng vai trò. Bảng vai trò tính mỗi ca ở từng vai trò tham gia. Luồng nhiều vai trò có thể được tính nhiều lần.

- Phân lớp theo active/ẩn/xóa mềm/hết tồn, token thiếu/sai/thu hồi, dữ liệu thuộc A/B và các trạng thái đơn. Dùng giá trị biên cho các ngưỡng giá, quantity, số trang, độ dài, mail, upload và giới hạn chatbot. Giá trị biên phải xác minh cả response và DB nếu có ghi.

- Pairwise áp dụng trên hai tổ hợp UI lớn. Chọn tập ca bao phủ toàn bộ cặp mức giá trị của từng nhóm độc lập. Luồng P0 vẫn kiểm mọi nhánh quan trọng và chạy kịch bản đồng thời bằng hai process.

| Nhóm pairwise | Chiều dữ liệu | Số ca | Số cặp được bao phủ |
| --- | --- | --- | --- |
| Catalog | Vai trò × viewport × dữ liệu × điểm vào | 9 | 45/45 |
| Checkout | Vai trò × viewport × hồ sơ × biên tiền | 9 | 37/37 |

| Vai trò | Dòng ma trận trạng thái | Chức năng có quyền sử dụng | Chức năng được phép có ca | Chức năng có ca kể cả từ chối | Ca có vai trò |
| --- | --- | --- | --- | --- | --- |
| GUEST | 8 | 24 | 24 | 30 | 133 |
| CUSTOMER_A | 10 | 40 | 35 | 40 | 163 |
| CUSTOMER_B | 6 | 40 | 29 | 31 | 77 |
| ADMIN | 7 | 54 | 45 | 46 | 152 |
| OPS_QA | 1 | 6 | 6 | 13 | 19 |
| SYSTEM | 1 | 5 | 4 | 6 | 15 |

| P0 | P1 | P2 | Tổng |
| --- | --- | --- | --- |
| 160 | 218 | 2 | 380 |

| Loại tình huống | Số dòng có nhãn |
| --- | --- |
| Positive | 38 |
| Negative | 54 |
| Boundary | 28 |
| Validation | 19 |
| Authorization | 31 |
| Authentication | 8 |
| Session | 8 |
| UI | 124 |
| Responsive | 70 |
| DB | 40 |
| API | 45 |
| Error | 3 |
| Empty state | 6 |
| Loading | 1 |
| Network | 9 |
| Concurrent | 11 |

- Các quyền chung của A/B hoặc admin ở storefront được đại diện qua ca hợp đồng và các kiểm tra chéo chủ sở hữu. Coverage theo vai trò tính trên tổ hợp đã chọn. Một dòng có thể mang nhiều loại tình huống.

- Tính coverage thực thi ở lượt sau từ ID có bằng chứng mới trên chính runtime, theo vai trò, chức năng và nhánh. Một ca lỗi/blocked còn lại phải có lý do và bằng chứng. Không lấy nhãn cũ, route:list hoặc một HTTP 200 làm kết quả nghiệm thu.

## Phân hệ rủi ro cao

| Phân hệ | Điểm kiểm cần ưu tiên |
| --- | --- |
| Checkout và kho | Biên giá SKU 499999/500000/500001, giỏ stale, trừ tồn nguyên tử, tranh SKU cuối và gửi lại từ web/API. |
| Trạng thái đơn | Hủy/khôi phục nhiều dòng, retry và tranh lock, chênh phạm vi chuyển giữa dialog và POST, snapshot lịch sử và mail sau commit. |
| Quyền và phiên | Tách guest/A/B/admin, bearer và cookie, session cũ, dữ liệu địa chỉ/đơn, channel order và admin. |
| CRUD sản phẩm và ảnh | Slug/SKU/tổ hợp trùng, giá vượt precision, ảnh/biến thể của sản phẩm khác, xóa mềm và rollback DB/File. |
| Dữ liệu công khai và tích hợp | Cache landing/PDP, đánh giá đồng thời, gửi mail/job/realtime, ảnh đã lưu sai model, chatbot upstream và bảo mật nội dung/log. |

## Danh mục chức năng

Mỗi mục ghi quyền sử dụng chức năng. Ca phủ định còn dùng vai trò ngoài quyền này. Các mã route bên dưới trỏ vào bản đăng ký runtime trong cùng tài liệu.

### Cửa hàng

#### F-HOME · Trang chủ và nhóm sản phẩm

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-001 · `GET /`.
- **Màn hình** S-001. **File** `app/Http/Controllers/HomeController.php`, `resources/views/home.blade.php`, `app/Models/Product.php`, `app/Services/CacheService.php`.
- **Đầu vào** Sản phẩm active/featured, có sale, lịch sử mua và bộ lọc.
- **Nhánh hợp lệ và nghiệp vụ** Hiển thị hero, sản phẩm nổi bật/mới/Sale/bán chạy theo truy vấn cha, CTA và liên kết danh mục/hãng.
- **Nhánh lỗi và biên** Không có sản phẩm active, giới hạn số thẻ, cùng cache guest và customer. **Rủi ro** Ảnh che vùng bấm, cache trộn nhóm, sản phẩm ẩn.
- **Liên quan** F-NAV, F-CATALOG, F-FACET, F-PDP, F-CACHE. **Ca kiểm** 7 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-NAV · Header, footer và điều hướng desktop/mobile

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-001, R-068 · `GET /`, `GET /san-pham`.
- **Màn hình** S-011. **File** `resources/views/layouts/app.blade.php`, `resources/js/ui.js`, `resources/css/app.css`, `app/Providers/AppServiceProvider.php`.
- **Đầu vào** Khách, phiên A/B/admin, viewport, link menu, header search.
- **Nhánh hợp lệ và nghiệp vụ** Logo về trang chủ, menu/thương hiệu điều khiển được, badge dùng phiên hiện tại, menu tài khoản theo quyền.
- **Nhánh lỗi và biên** Tab/Escape, tổng bằng 0 hoặc >99, resize, tìm kiếm rỗng, mailto/tel. **Rủi ro** Lộ liên kết hoặc bộ đếm của phiên khác, điều hướng sai.
- **Liên quan** F-HOME, F-FACET, F-SEARCH, F-CARTVIEW, F-WISH, F-ADMINACC. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-HELP · Liên hệ và CTA nhận tin qua email

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-001 · `GET /`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `resources/views/home.blade.php`, `resources/views/layouts/app.blade.php`.
- **Đầu vào** Liên kết mailto/tel cố định.
- **Nhánh hợp lệ và nghiệp vụ** CTA mở trình soạn email qua mailto, footer hỗ trợ email và điện thoại.
- **Nhánh lỗi và biên** Máy không có mail client, hủy mở trình soạn. **Rủi ro** Đưa email sai đích, hiểu nhầm đã đăng ký vào DB.
- **Liên quan** F-HOME, F-NAV. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CATALOG · Danh sách, Sale và nổi bật

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-068 · `GET /san-pham`.
- **Màn hình** S-002, S-003, S-004. **File** `app/Http/Controllers/ProductController.php`, `resources/views/products/index.blade.php`, `resources/views/components/product-card.blade.php`, `app/Models/Product.php`.
- **Đầu vào** sale, featured, fixture active/hidden/deleted, ảnh và giá cha.
- **Nhánh hợp lệ và nghiệp vụ** Sale khi sale_price khác null và thấp hơn giá cha, featured theo cờ, phân trang 12.
- **Nhánh lỗi và biên** Hết hàng khác sản phẩm ngừng bán, giá 0, lưới rỗng, ảnh dự phòng. **Rủi ro** Lộ sản phẩm ẩn hoặc sai giá hiển thị.
- **Liên quan** F-FACET, F-SEARCH, F-SORTPAGE, F-PDP, F-CACHE. **Ca kiểm** 10 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-FACET · Danh mục, hãng, size, màu và giá

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-054, R-077, R-068 · `GET /danh-muc/{slug}`, `GET /thuong-hieu/{slug}`, `GET /san-pham`.
- **Màn hình** S-006, S-007, S-008. **File** `routes/web.php`, `app/Http/Controllers/ProductController.php`, `app/Services/CacheService.php`, `app/Models/ProductVariant.php`, `resources/views/products/index.blade.php`.
- **Đầu vào** Slug đường dẫn hoặc query, size, color, min_price, max_price.
- **Nhánh hợp lệ và nghiệp vụ** Slug đường dẫn có ưu tiên ở filter tương ứng, size/màu khớp cùng SKU sellable, giá cha hiệu lực so cả hai biên.
- **Nhánh lỗi và biên** Slug ẩn/lạ, SKU tắt/hết hàng, giá đảo, xóa riêng filter, giữ điều kiện khi đổi giá. **Rủi ro** Cache dùng nhầm landing, facet sai tồn, dữ liệu chéo.
- **Liên quan** F-CATALOG, F-SORTPAGE, F-APVAR, F-ACAT, F-ABRAND, F-CACHE. **Ca kiểm** 15 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-SEARCH · Tìm kiếm trên desktop và mobile

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-068 · `GET /san-pham`.
- **Màn hình** S-005. **File** `app/Http/Controllers/ProductController.php`, `resources/views/layouts/app.blade.php`, `resources/views/products/index.blade.php`, `resources/js/ui.js`.
- **Đầu vào** search, từ khóa tên/mô tả/hãng/danh mục.
- **Nhánh hợp lệ và nghiệp vụ** Trả kết quả active theo điều kiện search cùng filter đang áp dụng, phản hồi rỗng rõ.
- **Nhánh lỗi và biên** Khoảng trắng, chữ hoa/thường, Unicode tiếng Việt, tên dài, không khớp. **Rủi ro** Dữ liệu hiển thị không escape, lệch ngữ cảnh filter.
- **Liên quan** F-NAV, F-CATALOG, F-FACET. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-SORTPAGE · Sắp xếp và phân trang catalog

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-068, R-054, R-077 · `GET /san-pham`, `GET /danh-muc/{slug}`, `GET /thuong-hieu/{slug}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/ProductController.php`, `resources/views/products/index.blade.php`, `resources/views/partials/pagination.blade.php`, `app/Services/CacheService.php`.
- **Đầu vào** sort, page, bộ lọc đang áp dụng.
- **Nhánh hợp lệ và nghiệp vụ** Latest, giá hiệu lực tăng/giảm, tên, bán chạy theo số dòng orderItems. Chuyển trang giữ filter.
- **Nhánh lỗi và biên** 12/13 kết quả, trang 0/âm/vượt cuối, sort lạ, giá bằng nhau. **Rủi ro** Trùng/mất item giữa trang, cache sai query.
- **Liên quan** F-CATALOG, F-FACET, F-CACHE. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-PDP · Chi tiết sản phẩm, liên quan và giá công khai

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-069 · `GET /san-pham/{slug}`.
- **Màn hình** S-009. **File** `app/Http/Controllers/ProductController.php`, `app/Models/Product.php`, `resources/views/products/show.blade.php`.
- **Đầu vào** Slug, mô tả, bộ ảnh, đánh giá, biến thể và sản phẩm cùng danh mục.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ PDP active, tối đa 4 sản phẩm liên quan active, đánh giá hiện tại.
- **Nhánh lỗi và biên** Slug lạ/ẩn/xóa mềm 404, không có liên quan/biến thể. **Rủi ro** Lộ hàng ẩn, ảnh sai mẫu, snapshot giá bị diễn giải sai.
- **Liên quan** F-GALLERY, F-SELECTSKU, F-REVIEW, F-CARTADD. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-GALLERY · Ảnh, gallery và ảnh dự phòng

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-069, R-001 · `GET /san-pham/{slug}`, `GET /`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Models/Product.php`, `app/Models/ProductImage.php`, `resources/views/products/show.blade.php`, `resources/views/components/product-card.blade.php`, `resources/js/product-detail.js`, `resources/js/ui.js`, `database/seeders/ProductSeeder.php`.
- **Đầu vào** Thumbnail local/URL đã lưu, gallery hợp lệ, ảnh thiếu/lỗi.
- **Nhánh hợp lệ và nghiệp vụ** Ảnh theo ưu tiên thumbnail → gallery hợp lệ → placeholder, bấm thumbnail đổi ảnh, bấm thẻ mở đúng PDP.
- **Nhánh lỗi và biên** Ảnh tải lỗi, ảnh fixture thiếu, guest/customer, desktop/390/320. **Rủi ro** Ảnh sai sản phẩm, fallback lặp, overlay che ảnh, URL ngoài không sẵn sàng.
- **Liên quan** F-PDP, F-APIMAGE, F-STORAGE. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-SELECTSKU · Chọn size/màu, SKU, tồn và số lượng

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-069 · `GET /san-pham/{slug}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `resources/views/products/show.blade.php`, `resources/js/product-detail.js`, `app/Models/ProductVariant.php`, `app/Services/CartService.php`.
- **Đầu vào** Nhiều tổ hợp, SKU sale, tồn 0/1/99, số lượng nhập trực tiếp.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ tổ hợp còn tồn chọn được, đổi giá/tồn theo biến thể, nút thêm phụ thuộc lựa chọn.
- **Nhánh lỗi và biên** Đổi một chiều làm tổ hợp mất hiệu lực, chưa chọn, 0/vượt tồn, guest được dẫn đăng nhập. **Rủi ro** Thêm nhầm SKU hoặc giá cha thay SKU.
- **Liên quan** F-PDP, F-CARTADD, F-CHECKPLACE. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-BOT · Chatbot Sneaker AI

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-048 · `POST /chatbot/message`.
- **Màn hình** S-012. **File** `app/Http/Controllers/ChatbotController.php`, `app/Services/SneakerAIService.php`, `resources/views/components/chatbot.blade.php`, `config/services.php`.
- **Đầu vào** message, catalog active tối đa 100, SKU sellable, khóa QA.
- **Nhánh hợp lệ và nghiệp vụ** Widget tải/gửi lại, phản hồi JSON, tư vấn dựa catalog và giá, 503 thân thiện nếu upstream lỗi.
- **Nhánh lỗi và biên** 0/1/500/501 ký tự, 20/21 request/phút, timeout/malformed, response rỗng, không tiến hành khi thiếu khóa QA. **Rủi ro** Chi phí Gemini, lộ khóa/dữ liệu, hiển thị nội dung ngoài dạng văn bản.
- **Liên quan** F-HOME, F-CATALOG, F-SELECTSKU, F-ERRORS. **Ca kiểm** 11 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Tài khoản web

#### F-WLOGIN · Đăng nhập, nhớ phiên và intended URL

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-051, R-052 · `GET /dang-nhap`, `POST /dang-nhap`.
- **Màn hình** S-013. **File** `app/Http/Controllers/AuthController.php`, `resources/views/auth/login.blade.php`, `config/session.php`, `app/Models/User.php`.
- **Đầu vào** Email, password, remember, intended path.
- **Nhánh hợp lệ và nghiệp vụ** Chuẩn hóa email khi đăng nhập, regenerate session, trả đúng đích. Driver DB loại phiên web trước cùng user.
- **Nhánh lỗi và biên** Sai mật khẩu/email, trống, login A hai trình duyệt, session hết hạn. **Rủi ro** Session fixation, lỗi kiểm tra quyền, xung đột phiên.
- **Liên quan** F-WLOGOUT, F-ADMINACC, F-SANCTUM, F-APIACC. **Ca kiểm** 12 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WREG · Đăng ký và tự đăng nhập

- **Vai trò** GUEST. **Route** R-049, R-050 · `GET /dang-ky`, `POST /dang-ky`.
- **Màn hình** S-014. **File** `app/Http/Controllers/AuthController.php`, `resources/views/auth/register.blade.php`, `app/Models/User.php`, `database/factories/UserFactory.php`.
- **Đầu vào** Tên, email, phone/address tùy chọn, password và xác nhận.
- **Nhánh hợp lệ và nghiệp vụ** Tạo user thường và đăng nhập, email unique, password hash.
- **Nhánh lỗi và biên** Tên 255/256, email trùng, mật khẩu 5/6, phone 20/21, address 500/501. **Rủi ro** Nâng quyền qua trường ngoài whitelist, lộ mật khẩu.
- **Liên quan** F-WLOGIN, F-WPROFILE, F-APIACC. **Ca kiểm** 8 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WRESETREQ · Yêu cầu đặt lại mật khẩu

- **Vai trò** GUEST. **Route** R-066, R-067 · `GET /quen-mat-khau`, `POST /quen-mat-khau`.
- **Màn hình** S-015. **File** `app/Http/Controllers/AuthController.php`, `resources/views/auth/forgot-password.blade.php`, `app/Models/User.php`, `config/auth.php`.
- **Đầu vào** Email đã biết, chưa tồn tại, trống/sai.
- **Nhánh hợp lệ và nghiệp vụ** Broker tạo link cho user tồn tại, thông báo form theo nhánh.
- **Nhánh lỗi và biên** Yêu cầu lặp trong throttle của broker, email sai, mailer lỗi. **Rủi ro** Phân biệt email đã đăng ký, token xuất hiện trong log/bằng chứng.
- **Liên quan** F-WRESET, F-MAILRESET. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WRESET · Đặt mật khẩu từ link

- **Vai trò** GUEST. **Route** R-059, R-058 · `GET /dat-lai-mat-khau/{token}`, `POST /dat-lai-mat-khau`.
- **Màn hình** S-016. **File** `app/Http/Controllers/AuthController.php`, `resources/views/auth/reset-password.blade.php`, `config/auth.php`.
- **Đầu vào** Email, token, password xác nhận.
- **Nhánh hợp lệ và nghiệp vụ** Link đúng email/token đổi hash và đăng nhập, token hết hiệu lực sau thành công.
- **Nhánh lỗi và biên** Token sai/hết hạn/đã dùng, email sai, 5/6 ký tự. **Rủi ro** Tái sử dụng token, hồi phục nhầm user.
- **Liên quan** F-WRESETREQ, F-WLOGIN, F-MAILRESET. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WLOGOUT · Đăng xuất và hết phiên

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-053 · `POST /dang-xuat`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/AuthController.php`, `config/session.php`, `resources/views/layouts/app.blade.php`, `resources/views/admin/layouts/admin.blade.php`.
- **Đầu vào** Session đăng nhập, CSRF, tab mở sẵn, cookie remember.
- **Nhánh hợp lệ và nghiệp vụ** Logout hủy session, tạo CSRF mới, trang riêng buộc đăng nhập lại.
- **Nhánh lỗi và biên** CSRF thiếu, hết phiên có/không có remember, back/reload, phiên A và B độc lập. **Rủi ro** Tiếp tục thao tác riêng với session cũ.
- **Liên quan** F-WLOGIN, F-NAV, F-ADMINACC, F-ERRORS. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WPROFILE · Xem và sửa hồ sơ có địa chỉ cấu trúc

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-074, R-075 · `GET /thong-tin`, `POST /thong-tin`.
- **Màn hình** S-020. **File** `app/Http/Controllers/ProfileController.php`, `resources/views/profile/index.blade.php`, `resources/js/profile-address.js`, `resources/data/vietnam-addresses.json`.
- **Đầu vào** Tên, phone, gender, province_code/ward_code, address_detail.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ cập nhật user hiện tại, ghép tên phường/tỉnh từ danh mục nội bộ.
- **Nhánh lỗi và biên** Sai định dạng số, phường khác tỉnh, không có tỉnh, 255/256, dữ liệu legacy. **Rủi ro** Ghi nhầm hồ sơ, email/is_admin ngoài trường được phép.
- **Liên quan** F-CHECKVIEW, F-APIPROFILE, F-WPASSWORD. **Ca kiểm** 9 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WPASSWORD · Đổi mật khẩu từ hồ sơ

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-076 · `POST /thong-tin/doi-mat-khau`.
- **Màn hình** S-021. **File** `app/Http/Controllers/ProfileController.php`, `resources/views/profile/index.blade.php`, `app/Models/User.php`.
- **Đầu vào** Mật khẩu hiện tại, mật khẩu mới và xác nhận.
- **Nhánh hợp lệ và nghiệp vụ** Hash mới khi mật khẩu hiện tại đúng, đăng nhập lại đúng thông tin.
- **Nhánh lỗi và biên** Sai mật khẩu cũ, 5/6 ký tự, xác nhận sai, thiếu CSRF. **Rủi ro** Đổi nhầm tài khoản, mật khẩu rõ trong HTML/log.
- **Liên quan** F-WPROFILE, F-WLOGIN, F-APIPROFILE. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Mua hàng

#### F-CARTVIEW · Xem giỏ và tính tiền dòng hàng

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-062 · `GET /gio-hang`.
- **Màn hình** S-023. **File** `app/Http/Controllers/CartController.php`, `resources/views/cart/index.blade.php`, `app/Models/CartItem.php`, `app/Models/ProductVariant.php`.
- **Đầu vào** Cart A/B, SKU sale, SKU không còn bán, giỏ rỗng.
- **Nhánh hợp lệ và nghiệp vụ** Mỗi user thấy giỏ của mình, số lượng × giá hiệu lực SKU, có đường xóa dòng lỗi.
- **Nhánh lỗi và biên** Dòng legacy thiếu SKU, SKU tắt/hết hàng, cha ẩn/xóa mềm. **Rủi ro** Lộ giỏ A, hiển thị tiền sai.
- **Liên quan** F-CARTADD, F-CARTEDIT, F-CARTREMOVE, F-CHECKVIEW, F-APICART. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CARTADD · Thêm SKU và gộp dòng

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-064 · `POST /gio-hang/them`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/CartController.php`, `app/Services/CartService.php`, `app/Models/CartItem.php`.
- **Đầu vào** product_id, product_variant_id, quantity.
- **Nhánh hợp lệ và nghiệp vụ** SKU thuộc cha và sellable, cùng SKU gộp, SKU khác tách, khóa khi ghi.
- **Nhánh lỗi và biên** 1/99 theo request, zero, thiếu SKU, SKU khác cha, tổng vượt tồn, hai request cùng user. **Rủi ro** Dòng trùng, cart sai giá/SKU.
- **Liên quan** F-SELECTSKU, F-CARTVIEW, F-CHECKPLACE, F-APICART. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CARTEDIT · Đổi lượng dòng giỏ

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-063 · `POST /gio-hang/cap-nhat/{id}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/CartController.php`, `app/Services/CartService.php`, `resources/views/cart/index.blade.php`.
- **Đầu vào** ID dòng, quantity, chủ B không sở hữu.
- **Nhánh hợp lệ và nghiệp vụ** Scope user trước khi sửa, validate số lượng, tính lại từ SKU.
- **Nhánh lỗi và biên** 0/1/99/100, vượt tồn, dòng thuộc A khi B gửi, dòng mất giữa hai thao tác. **Rủi ro** Chỉnh dòng người khác, vượt tồn.
- **Liên quan** F-CARTVIEW, F-CARTREMOVE, F-APICART. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CARTREMOVE · Xóa dòng giỏ

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-065 · `POST /gio-hang/xoa/{id}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/CartController.php`, `resources/views/cart/index.blade.php`, `app/Models/CartItem.php`.
- **Đầu vào** ID dòng của mình hoặc người khác.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ xóa dòng đúng chủ, total và badge cập nhật.
- **Nhánh lỗi và biên** 404 khi dòng lạ/khác chủ/đã xóa, giỏ hết dòng, CSRF. **Rủi ro** Xóa sai người, thay đổi tồn trước checkout.
- **Liên quan** F-CARTVIEW, F-NAV, F-APICART. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CHECKVIEW · Checkout, địa chỉ và tổng dự kiến

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-055 · `GET /dat-hang`.
- **Màn hình** S-024. **File** `app/Http/Controllers/CheckoutController.php`, `resources/views/checkout/index.blade.php`, `app/Models/CartItem.php`, `resources/data/vietnam-addresses.json`.
- **Đầu vào** Cart, hồ sơ legacy hoặc cấu trúc, SKU price, địa chỉ.
- **Nhánh hợp lệ và nghiệp vụ** Tóm tắt COD, subtotal theo SKU, dưới 500000 ship 30000, từ 500000 miễn phí, tỉnh/phường phụ thuộc.
- **Nhánh lỗi và biên** Empty điều hướng về giỏ, SKU tắt/cha ẩn, note dài, layout mobile. **Rủi ro** Tính phí sai, hai kênh nhập địa chỉ khác nhau.
- **Liên quan** F-WPROFILE, F-CARTVIEW, F-CHECKPLACE. **Ca kiểm** 13 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CHECKPLACE · Tạo đơn COD, trừ tồn và lưu snapshot

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-056 · `POST /dat-hang`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/CheckoutController.php`, `app/Services/OrderService.php`, `app/Models/Order.php`, `app/Models/OrderItem.php`, `app/Models/ProductVariant.php`.
- **Đầu vào** Người nhận/email/phone, province_code, ward_code, address_detail, note, cart.
- **Nhánh hợp lệ và nghiệp vụ** Transaction khóa user/giỏ/SKU, lưu giá/SKU/size/màu, trừ tồn và xóa giỏ. Mail/event chạy sau ghi.
- **Nhánh lỗi và biên** Cart rỗng/sai, 499999/500000/500001, thiếu tồn, gửi lặp, tranh SKU cuối, lỗi giữa hai dòng. **Rủi ro** Mất tiền/tồn, đơn trùng, forge giá/user_id/status ngoài form.
- **Liên quan** F-CHECKVIEW, F-CHECKSUCCESS, F-APIORDERS, F-MAILORDER, F-QUEUE. **Ca kiểm** 13 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CHECKSUCCESS · Xác nhận đặt hàng và quyền chủ đơn

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-057 · `GET /dat-hang/thanh-cong/{id}`.
- **Màn hình** S-025. **File** `app/Http/Controllers/CheckoutController.php`, `resources/views/checkout/success.blade.php`, `app/Models/Order.php`.
- **Đầu vào** ID đơn vừa đặt/đơn A/ID lạ.
- **Nhánh hợp lệ và nghiệp vụ** Owner xem mã đơn, tổng và CTA lịch sử hoặc tiếp tục mua.
- **Nhánh lỗi và biên** B hoặc admin dùng đường customer của A nhận 404, khi guest hết phiên chuyển đăng nhập. **Rủi ro** Lộ trạng thái và thông tin giao hàng.
- **Liên quan** F-CHECKPLACE, F-ORDERDETAIL. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-ORDERHIST · Danh sách và phân trang lịch sử đơn

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-060 · `GET /don-hang`.
- **Màn hình** S-026. **File** `app/Http/Controllers/OrderController.php`, `resources/views/orders/index.blade.php`, `app/Models/Order.php`.
- **Đầu vào** Phiên, 0 đơn, >1 trang, 4 trạng thái.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ đơn của user, mới nhất trước, thông tin trạng thái/giá.
- **Nhánh lỗi và biên** Giỏ rỗng không ảnh hưởng lịch sử, trang sau và trang vượt cuối. **Rủi ro** Lộ lịch sử A, dữ liệu mất sau xóa mềm sản phẩm.
- **Liên quan** F-ORDERDETAIL, F-CHECKSUCCESS, F-APIORDERS. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-ORDERDETAIL · Chi tiết đơn và lịch sử tại thời điểm mua

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-061 · `GET /don-hang/{id}`.
- **Màn hình** S-027. **File** `app/Http/Controllers/OrderController.php`, `resources/views/orders/show.blade.php`, `app/Models/OrderItem.php`, `app/Models/Product.php`.
- **Đầu vào** ID đơn, đơn đã hủy, SKU đổi giá hoặc sản phẩm xóa mềm.
- **Nhánh hợp lệ và nghiệp vụ** Owner thấy snapshot và tổng gốc, trạng thái đúng, có listener realtime.
- **Nhánh lỗi và biên** 404 cho khác chủ/ID lạ, legacy snapshot null, cả bốn trạng thái. **Rủi ro** Đọc PII đơn người khác, giá/SKU lịch sử bị sửa.
- **Liên quan** F-ORDERHIST, F-AORDERDETAIL, F-USERRT, F-APIORDERS. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-WISH · Yêu thích và badge web

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-079, R-080 · `GET /yeu-thich`, `POST /yeu-thich/toggle/{product}`.
- **Màn hình** S-022. **File** `app/Http/Controllers/WishlistController.php`, `app/Models/Wishlist.php`, `resources/views/wishlist/index.blade.php`, `resources/views/components/product-card.blade.php`, `resources/js/ui.js`.
- **Đầu vào** ID sản phẩm, wishlist riêng, trình duyệt offline/đăng xuất.
- **Nhánh hợp lệ và nghiệp vụ** Toggle trong scope user, JSON khi UI AJAX yêu cầu, nút và badge khớp.
- **Nhánh lỗi và biên** Lặp/đồng thời, sản phẩm ẩn/xóa, giỏ khác wishlist, lỗi tải/xử lý. **Rủi ro** Lộ sản phẩm ẩn qua quan hệ hoặc yêu thích của A.
- **Liên quan** F-NAV, F-PDP, F-APIWISH. **Ca kiểm** 8 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-REVIEW · Đọc và gửi đánh giá web

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-069, R-070 · `GET /san-pham/{slug}`, `POST /san-pham/{slug}/danh-gia`.
- **Màn hình** S-010. **File** `app/Http/Controllers/ReviewController.php`, `app/Models/Review.php`, `app/Models/Product.php`, `resources/views/products/show.blade.php`, `app/Services/CacheService.php`.
- **Đầu vào** Sao 1–5, nhận xét tối đa 500, đơn chứa sản phẩm.
- **Nhánh hợp lệ và nghiệp vụ** Scope user đặt mua, hiện tại đơn cancelled có dòng vẫn được xem là đã mua. Sau ghi PDP và điểm trung bình cập nhật.
- **Nhánh lỗi và biên** Chưa mua, trùng, 0/1/5/6, 500/501, 2 request cùng user, nội dung hiển thị dạng chữ. **Rủi ro** Đánh giá trùng, logic đủ điều kiện, cache cũ và lộ thông tin người viết.
- **Liên quan** F-PDP, F-ORDERDETAIL, F-APIREV, F-CACHE. **Ca kiểm** 9 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Hạ tầng hiển thị

#### F-ERRORS · Lỗi HTTP và phản hồi đúng định dạng

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** Xử lý nội bộ hoặc giao diện dùng route của chức năng liên quan.
- **Màn hình** S-017, S-018, S-019. **File** `bootstrap/app.php`, `resources/views/components/toast-container.blade.php`, `resources/js/ui.js`, `resources/views/layouts/app.blade.php`.
- **Đầu vào** 404/405/419, lỗi giả lập 500, Accept JSON/HTML.
- **Nhánh hợp lệ và nghiệp vụ** Web hiển thị lỗi framework hoặc feedback của app, API trả JSON, UI lỗi không tiết lộ bí mật ở QA debug false.
- **Nhánh lỗi và biên** Route/ID không tồn tại, URL sai method, phiên mất CSRF, upstream/asset không tải. **Rủi ro** Stack trace ở APP_DEBUG, dữ liệu trong thông báo.
- **Liên quan** F-NAV, F-ADMINACC, F-APIACC, F-BOT. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Quản trị

#### F-ADMINACC · Phân quyền và điều hướng admin

- **Vai trò** ADMIN. **Route** R-002 · `GET /admin`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `bootstrap/app.php`, `app/Http/Middleware/AdminMiddleware.php`, `resources/views/admin/layouts/admin.blade.php`.
- **Đầu vào** Session guest/A/B/admin và route admin.
- **Nhánh hợp lệ và nghiệp vụ** Guest được chuyển đăng nhập, customer bị 404, admin dùng sidebar và về shop.
- **Nhánh lỗi và biên** Session hết hạn, CSRF thiếu, token API riêng, mọi route admin áp middleware. **Rủi ro** Lộ UI/dữ liệu quản trị.
- **Liên quan** F-WLOGIN, F-DASH, F-DIALOGS. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-DASH · Dashboard KPI và biểu đồ

- **Vai trò** ADMIN. **Route** R-002 · `GET /admin`.
- **Màn hình** S-028. **File** `app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`, `resources/js/app.js`.
- **Đầu vào** Đơn theo trạng thái/ngày, sản phẩm và users.
- **Nhánh hợp lệ và nghiệp vụ** Doanh thu chỉ đơn completed, biểu đồ 7 ngày, 5 đơn gần nhất.
- **Nhánh lỗi và biên** Đơn 6/7/8 ngày trước, ít/không dữ liệu, canvas lỗi, 320 px. **Rủi ro** Sai doanh thu/mốc ngày, lộ KPI.
- **Liên quan** F-ADMINACC, F-AORDERS. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APLIST · Danh sách sản phẩm và lọc admin

- **Vai trò** ADMIN. **Route** R-013 · `GET /admin/san-pham`.
- **Màn hình** S-029. **File** `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/products/index.blade.php`.
- **Đầu vào** search, category_id, page, active/hidden/deleted.
- **Nhánh hợp lệ và nghiệp vụ** Lọc theo tên/danh mục, 10/trang, giữ query, kèm cha status false chưa xóa.
- **Nhánh lỗi và biên** Danh mục lạ, bảng rỗng, 10/11 dòng, nhãn trạng thái. **Rủi ro** Lọc sai dẫn đến sửa/xóa nhầm.
- **Liên quan** F-APPERSIST, F-APDELETE, F-ACAT. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APPERSIST · Form tạo/sửa sản phẩm

- **Vai trò** ADMIN. **Route** R-015, R-014, R-016, R-017 · `GET /admin/san-pham/tao`, `POST /admin/san-pham`, `GET /admin/san-pham/{id}/sua`, `POST /admin/san-pham/{id}/sua`.
- **Màn hình** S-030, S-031. **File** `app/Http/Controllers/Admin/ProductController.php`, `resources/views/admin/products/create.blade.php`, `resources/views/admin/products/edit.blade.php`, `app/Models/Product.php`.
- **Đầu vào** Tên, danh mục, hãng, mô tả, status, featured, giá gốc/sale.
- **Nhánh hợp lệ và nghiệp vụ** Tạo slug, sửa giữ slug, lưu hợp lệ và cập nhật cache.
- **Nhánh lỗi và biên** Thiếu FK, tên 255/256, giá âm/vượt precision DB, sale bằng/lớn hơn giá, status 0, ID lạ. **Rủi ro** HTTP 500 hoặc ghi dở sản phẩm/SKU/ảnh.
- **Liên quan** F-APLIST, F-APVAR, F-APIMAGE, F-APDELETE, F-CACHE, F-DIALOGS. **Ca kiểm** 11 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APVAR · Đồng bộ và quản lý biến thể

- **Vai trò** ADMIN. **Route** R-014, R-017 · `POST /admin/san-pham`, `POST /admin/san-pham/{id}/sua`.
- **Màn hình** S-032. **File** `app/Services/ProductService.php`, `app/Http/Controllers/Admin/ProductController.php`, `app/Models/ProductVariant.php`, `database/migrations/2026_09_22_000001_standardize_product_variants.php`.
- **Đầu vào** SKU, size/màu, tồn, giá/sale, flags, variants_present.
- **Nhánh hợp lệ và nghiệp vụ** SKU unique kể cả dòng xóa mềm, sửa giữ ID, bỏ dòng tắt SKU.
- **Nhánh lỗi và biên** SKU 100/101, case-insensitive, ID khác cha, tổ hợp trùng, tồn âm/lẻ, sale SKU bằng giá, bỏ key so với xóa hết. **Rủi ro** Ghi nhầm SKU, mất FK lịch sử.
- **Liên quan** F-APPERSIST, F-SELECTSKU, F-CHECKPLACE, F-CLI. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIMAGE · Upload, đổi và xóa ảnh sản phẩm

- **Vai trò** ADMIN. **Route** R-014, R-017 · `POST /admin/san-pham`, `POST /admin/san-pham/{id}/sua`.
- **Màn hình** S-033. **File** `app/Http/Controllers/Admin/ProductController.php`, `app/Models/ProductImage.php`, `config/filesystems.php`, `resources/views/admin/products/edit.blade.php`.
- **Đầu vào** Multipart thumbnail/gallery, delete_images[], JPG/PNG/GIF/WebP.
- **Nhánh hợp lệ và nghiệp vụ** Lưu public disk, gallery có thứ tự, dọn ảnh cũ sau commit, lỗi DB dọn ảnh mới.
- **Nhánh lỗi và biên** 2048/2049 KiB, MIME sai, ảnh khác sản phẩm, storage lỗi. **Rủi ro** File rác, xóa nhầm ảnh đã bán hoặc ảnh sản phẩm khác.
- **Liên quan** F-APPERSIST, F-GALLERY, F-STORAGE. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APDELETE · Xóa mềm hoặc ẩn sản phẩm

- **Vai trò** ADMIN. **Route** R-018 · `POST /admin/san-pham/{id}/xoa`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Admin/ProductController.php`, `app/Services/ProductService.php`, `app/Models/Product.php`, `app/Models/OrderItem.php`.
- **Đầu vào** ID sản phẩm, status, lịch sử đơn/giỏ.
- **Nhánh hợp lệ và nghiệp vụ** Xóa mềm cha, tắt SKU, PDP 404 và giữ lịch sử, invalidation sau ghi.
- **Nhánh lỗi và biên** Hủy confirm, ID lạ/xóa lặp, giỏ đang mở. **Rủi ro** Mất lịch sử/ảnh, bán sản phẩm đã ẩn.
- **Liên quan** F-APPERSIST, F-ORDERDETAIL, F-APVAR, F-CACHE, F-DIALOGS. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-ACAT · CRUD danh mục

- **Vai trò** ADMIN. **Route** R-003, R-004, R-005, R-006, R-007, R-008 · `GET /admin/danh-muc`, `POST /admin/danh-muc`, `GET /admin/danh-muc/tao`, `GET /admin/danh-muc/{id}/sua`, `POST /admin/danh-muc/{id}/sua`, `POST /admin/danh-muc/{id}/xoa`.
- **Màn hình** S-034, S-035, S-036. **File** `app/Http/Controllers/Admin/CategoryController.php`, `app/Models/Category.php`, `resources/views/admin/categories/`, `app/Services/CacheService.php`.
- **Đầu vào** Tên, mô tả, status, ID, sản phẩm liên quan.
- **Nhánh hợp lệ và nghiệp vụ** Tên sinh slug, sửa/cập nhật cache, xóa mục không có liên kết.
- **Nhánh lỗi và biên** Tên 255/256, tên khác sinh cùng slug, có sản phẩm active hoặc xóa mềm. **Rủi ro** FK cascade, duplicate slug 500, cache sai.
- **Liên quan** F-FACET, F-APLIST, F-APIREF, F-CACHE, F-DIALOGS. **Ca kiểm** 17 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-ABRAND · CRUD thương hiệu

- **Vai trò** ADMIN. **Route** R-019, R-020, R-021, R-022, R-023, R-024 · `GET /admin/thuong-hieu`, `POST /admin/thuong-hieu`, `GET /admin/thuong-hieu/tao`, `GET /admin/thuong-hieu/{id}/sua`, `POST /admin/thuong-hieu/{id}/sua`, `POST /admin/thuong-hieu/{id}/xoa`.
- **Màn hình** S-037, S-038, S-039. **File** `app/Http/Controllers/Admin/BrandController.php`, `app/Models/Brand.php`, `resources/views/admin/brands/`, `app/Services/CacheService.php`.
- **Đầu vào** Tên, status, ID và sản phẩm liên quan.
- **Nhánh hợp lệ và nghiệp vụ** Tên sinh slug, sửa/xóa mục trống và cập nhật cache.
- **Nhánh lỗi và biên** Tên 255/256, slug trùng, ID lạ, có sản phẩm xóa mềm. **Rủi ro** FK cascade, duplicate slug 500, điều hướng sai.
- **Liên quan** F-FACET, F-APLIST, F-APIREF, F-CACHE, F-DIALOGS. **Ca kiểm** 17 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-AORDERS · Danh sách, lọc và phân trang đơn admin

- **Vai trò** ADMIN. **Route** R-009 · `GET /admin/don-hang`.
- **Màn hình** S-040. **File** `app/Http/Controllers/Admin/OrderController.php`, `resources/views/admin/orders/index.blade.php`, `app/Models/Order.php`.
- **Đầu vào** Status và page, đơn A/B.
- **Nhánh hợp lệ và nghiệp vụ** 15/trang, mới nhất, lọc trạng thái giữ query.
- **Nhánh lỗi và biên** Status lạ, rỗng, 15/16 đơn. **Rủi ro** Sai tập đơn, lộ người nhận.
- **Liên quan** F-DASH, F-AORDERDETAIL. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-AORDERDETAIL · Chi tiết đơn admin và địa chỉ giao hàng

- **Vai trò** ADMIN. **Route** R-010 · `GET /admin/don-hang/{id}`.
- **Màn hình** S-041. **File** `app/Http/Controllers/Admin/OrderController.php`, `resources/views/admin/orders/show.blade.php`, `app/Models/OrderItem.php`.
- **Đầu vào** ID đơn, SKU snapshot, người nhận, tổng và phí.
- **Nhánh hợp lệ và nghiệp vụ** Đối chiếu người nhận và snapshot sau khi sản phẩm đổi/xóa.
- **Nhánh lỗi và biên** ID lạ, SKU legacy null, đơn cuối ẩn nút chuyển. **Rủi ro** Lộ PII, sai tổng hoặc snapshot.
- **Liên quan** F-ORDERDETAIL, F-AORDERS, F-AORDERSTATUS. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-AORDERSTATUS · Cập nhật, hủy và khôi phục tồn theo trạng thái

- **Vai trò** ADMIN. **Route** R-011 · `POST /admin/don-hang/{id}/cap-nhat`.
- **Màn hình** S-042. **File** `app/Http/Controllers/Admin/OrderController.php`, `app/Services/OrderStatusService.php`, `resources/views/admin/orders/show.blade.php`.
- **Đầu vào** ID, pending/processing/completed/cancelled.
- **Nhánh hợp lệ và nghiệp vụ** UI có bước cho phép. POST admin kiểm enum, khôi phục cancelled trừ lại tồn. Hủy hoàn đúng một lần.
- **Nhánh lỗi và biên** Thiếu tồn rollback, nhiều dòng, lặp/đồng thời, giá trị lạ, legacy mất variant. **Rủi ro** Hoàn 2 lần, tồn âm, lệch quy tắc UI và POST.
- **Liên quan** F-AORDERDETAIL, F-DIALOGS, F-MAILSTATUS, F-QUEUE, F-USERRT. **Ca kiểm** 11 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-AUSERS · Danh sách người dùng và nhãn quyền

- **Vai trò** ADMIN. **Route** R-012 · `GET /admin/nguoi-dung`.
- **Màn hình** S-043. **File** `app/Http/Controllers/Admin/UserController.php`, `resources/views/admin/users/index.blade.php`, `app/Models/User.php`.
- **Đầu vào** User admin/customer, page.
- **Nhánh hợp lệ và nghiệp vụ** 15/trang mới nhất, nhãn is_admin, chỉ đọc.
- **Nhánh lỗi và biên** Tên/email dài, 15/16, scope customer 404. **Rủi ro** Lộ dữ liệu cá nhân, nhầm với CRUD user.
- **Liên quan** F-ADMINACC, F-WREG. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Giao diện chung

#### F-DIALOGS · Confirm, cảnh báo chưa lưu và toast

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** Xử lý nội bộ hoặc giao diện dùng route của chức năng liên quan.
- **Màn hình** S-045, S-046, S-047. **File** `resources/views/components/confirm-modal.blade.php`, `resources/views/components/toast-container.blade.php`, `resources/js/ui.js`, `resources/js/unsaved-form.js`, `resources/css/app.css`.
- **Đầu vào** Form dirty/saved, xác nhận/hủy, Tab/Escape, flash.
- **Nhánh hợp lệ và nghiệp vụ** Hủy không ghi, confirm ghi một lần, focus trong dialog, toast đọc được.
- **Nhánh lỗi và biên** Rời form dirty, 320 px, hai modal liên tiếp, Escape/focus restore. **Rủi ro** Xóa nhầm, mất nhập liệu, kẹt focus.
- **Liên quan** F-APPERSIST, F-APDELETE, F-ACAT, F-ABRAND, F-AORDERSTATUS, F-ERRORS. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Tích hợp

#### F-ADMINRT · Kênh admin và chuông đơn mới

- **Vai trò** ADMIN. **Route** R-047 · `POST /broadcasting/auth`, `GET /broadcasting/auth`.
- **Màn hình** S-044. **File** `routes/channels.php`, `app/Events/NewOrderPlaced.php`, `resources/js/admin-notifications.js`, `resources/js/app.js`, `resources/views/components/admin-notifications.blade.php`.
- **Đầu vào** Admin, order, localStorage, queue, Reverb/Echo.
- **Nhánh hợp lệ và nghiệp vụ** Chỉ admin đăng ký admin.orders, cập nhật chuông/link và đánh dấu đọc.
- **Nhánh lỗi và biên** Mất socket, event lặp, localStorage lỗi, hết phiên, nhiều context. **Rủi ro** Lộ tên người nhận/tổng, dữ liệu cũ sau logout.
- **Liên quan** F-ADMINACC, F-DASH, F-QUEUE, F-USERRT. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-USERRT · Realtime cho khách ở chi tiết đơn

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-047 · `POST /broadcasting/auth`, `GET /broadcasting/auth`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `routes/channels.php`, `app/Events/OrderStatusUpdated.php`, `resources/views/orders/show.blade.php`, `resources/js/app.js`, `config/reverb.php`.
- **Đầu vào** Owner A, khách B, admin, ID đơn, sự kiện.
- **Nhánh hợp lệ và nghiệp vụ** Owner/admin được auth order.{id}, khách B 403, nhãn cập nhật không F5.
- **Nhánh lỗi và biên** Guest/hết phiên, ID lạ, mất kết nối, tải lại để đối chiếu. **Rủi ro** Rò rỉ kênh riêng, gửi sai đối tượng.
- **Liên quan** F-ORDERDETAIL, F-AORDERSTATUS, F-ADMINRT, F-QUEUE. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-MAILRESET · Email đặt lại mật khẩu

- **Vai trò** GUEST, SYSTEM. **Route** R-067 · `POST /quen-mat-khau`.
- **Màn hình** S-048. **File** `app/Mail/ResetPasswordMail.php`, `resources/views/emails/reset-password.blade.php`, `app/Models/User.php`, `config/mail.php`.
- **Đầu vào** Email QA, link reset, APP_URL.
- **Nhánh hợp lệ và nghiệp vụ** SMTP QA gửi đồng bộ, đúng user và host QA.
- **Nhánh lỗi và biên** SMTP dừng, token hết hạn, che token khỏi evidence. **Rủi ro** Lộ link reset, gửi sai hostname/email.
- **Liên quan** F-WRESETREQ, F-WRESET. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-MAILORDER · Email xác nhận COD

- **Vai trò** SYSTEM. **Route** R-056, R-036 · `POST /dat-hang`, `POST /api/orders`.
- **Màn hình** S-049. **File** `app/Mail/OrderPlacedMail.php`, `resources/views/emails/order-placed.blade.php`, `app/Services/OrderNotifications.php`.
- **Đầu vào** Đơn commit, người nhận QA, SKU và tổng.
- **Nhánh hợp lệ và nghiệp vụ** Mailable queue gửi đúng người và snapshot.
- **Nhánh lỗi và biên** Worker dừng, SMTP lỗi, gửi lặp. **Rủi ro** Lộ PII, chênh giá, gửi trùng.
- **Liên quan** F-CHECKPLACE, F-APIORDERS, F-QUEUE. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-MAILSTATUS · Email thay đổi trạng thái

- **Vai trò** SYSTEM. **Route** R-011 · `POST /admin/don-hang/{id}/cap-nhat`.
- **Màn hình** S-050. **File** `app/Mail/OrderStatusUpdatedMail.php`, `resources/views/emails/order-status-updated.blade.php`, `app/Services/OrderNotifications.php`.
- **Đầu vào** Đơn, trạng thái và email QA.
- **Nhánh hợp lệ và nghiệp vụ** Email sau trạng thái commit, không tạo email khi không đổi.
- **Nhánh lỗi và biên** Hủy/khôi phục, SMTP lỗi, retry. **Rủi ro** Email sai trạng thái/PII, gửi lặp.
- **Liên quan** F-AORDERSTATUS, F-QUEUE. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-QUEUE · Hàng đợi, worker và hậu commit

- **Vai trò** OPS_QA, SYSTEM. **Route** Xử lý nội bộ hoặc giao diện dùng route của chức năng liên quan.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `config/queue.php`, `app/Services/OrderNotifications.php`, `database/migrations/0001_01_01_000002_create_jobs_table.php`, `app/Mail/`, `app/Events/`.
- **Đầu vào** Jobs/failed_jobs, queue DB, broadcast/mail, worker.
- **Nhánh hợp lệ và nghiệp vụ** Đơn commit trước enqueue, worker xử lý, lỗi delivery được báo.
- **Nhánh lỗi và biên** SMTP/Reverb dừng, lỗi enqueue, tắt worker và phục hồi, retry QA. **Rủi ro** Mất/trùng job, báo checkout lỗi sau khi đã commit.
- **Liên quan** F-CHECKPLACE, F-AORDERSTATUS, F-MAILORDER, F-MAILSTATUS, F-ADMINRT, F-USERRT. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-CACHE · Cache catalog và invalidation

- **Vai trò** OPS_QA, SYSTEM. **Route** R-001, R-068, R-069, R-054, R-077 · `GET /`, `GET /san-pham`, `GET /san-pham/{slug}`, `GET /danh-muc/{slug}`, `GET /thuong-hieu/{slug}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Services/CacheService.php`, `app/Http/Controllers/HomeController.php`, `app/Http/Controllers/ProductController.php`, `app/Models/Review.php`, `config/cache.php`.
- **Đầu vào** Cache cold/warm, filter/query/page, review hoặc CRUD.
- **Nhánh hợp lệ và nghiệp vụ** Key chứa filter hiệu lực/page/version, review PDP đọc mới, list/home chuyển version sau ghi.
- **Nhánh lỗi và biên** Cache DB, TTL 300/1800/3600, hai thao tác liên tiếp, product/brand/category tắt. **Rủi ro** Lộ hàng đã ẩn, nhầm landing, điểm cũ.
- **Liên quan** F-CATALOG, F-FACET, F-REVIEW, F-APPERSIST, F-ACAT, F-ABRAND. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### API

#### F-APIACC · Đăng ký, đăng nhập và thu hồi token

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-044, R-033, R-034 · `POST /api/register`, `POST /api/login`, `POST /api/logout`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/AuthController.php`, `app/Http/Resources/UserResource.php`, `app/Models/User.php`, `config/sanctum.php`.
- **Đầu vào** Credentials, Bearer token, trường ngoài whitelist.
- **Nhánh hợp lệ và nghiệp vụ** Register 201, login 200, revoke token hiện tại và dữ liệu user an toàn. Admin dùng API chung.
- **Nhánh lỗi và biên** 422 credentials sai, 401 token mất/sai/revoked, hai token độc lập. **Rủi ro** Lộ token, nâng quyền, gán nhầm session.
- **Liên quan** F-WLOGIN, F-WREG, F-APIPROFILE, F-SANCTUM. **Ca kiểm** 8 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIPROFILE · Đọc/sửa hồ sơ và đổi mật khẩu API

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-041, R-042, R-043 · `GET /api/profile`, `PUT /api/profile`, `PUT /api/profile/password`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/ProfileController.php`, `app/Http/Resources/UserResource.php`, `app/Models/User.php`.
- **Đầu vào** Token, tên, phone/address chuỗi, mật khẩu cũ/mới.
- **Nhánh hợp lệ và nghiệp vụ** Cập nhật user từ token, đọc lại, không sửa quyền qua API.
- **Nhánh lỗi và biên** 401, 422, 20/21, 500/501, user_id/email/is_admin ngoài whitelist. **Rủi ro** Hồ sơ chéo, lộ password, web và API lệch địa chỉ.
- **Liên quan** F-WPROFILE, F-WPASSWORD, F-APIACC. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APICATALOG · Danh sách và chi tiết sản phẩm công khai

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-038, R-039 · `GET /api/products`, `GET /api/products/{slug}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/ProductController.php`, `app/Http/Resources/ProductResource.php`, `app/Http/Resources/ProductDetailResource.php`, `app/Http/Resources/ReviewResource.php`.
- **Đầu vào** Query filter hỗ trợ, slug, biến thể, related.
- **Nhánh hợp lệ và nghiệp vụ** 12/trang thỏa filter, JSON links/meta ở danh sách, PDP trả related và biến thể active.
- **Nhánh lỗi và biên** Hidden/lạ 404, sale, featured là filter riêng web, query malformed, stock 0. **Rủi ro** Lộ hàng ẩn/thuộc tính nội bộ, sort lỗi.
- **Liên quan** F-CATALOG, F-PDP, F-APIREF, F-APIREV. **Ca kiểm** 5 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIREF · Danh mục và thương hiệu công khai

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-031, R-032, R-025, R-026 · `GET /api/categories`, `GET /api/categories/{slug}`, `GET /api/brands`, `GET /api/brands/{slug}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/CategoryController.php`, `app/Http/Controllers/Api/BrandController.php`, `app/Http/Resources/CategoryResource.php`, `app/Http/Resources/BrandResource.php`.
- **Đầu vào** Slug, active/inactive/empty.
- **Nhánh hợp lệ và nghiệp vụ** List/detail active kể cả mục active rỗng. Facet web có thêm điều kiện sellable.
- **Nhánh lỗi và biên** Ẩn/lạ 404, danh sách rỗng, slug đổi. **Rủi ro** Lộ danh mục không public, lệch bộ lọc web.
- **Liên quan** F-FACET, F-ACAT, F-ABRAND. **Ca kiểm** 6 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APICART · Giỏ API và quyền chủ dòng

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-027, R-028, R-029, R-030 · `GET /api/cart`, `POST /api/cart`, `PUT /api/cart/{id}`, `DELETE /api/cart/{id}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/CartController.php`, `app/Http/Resources/CartItemResource.php`, `app/Services/CartService.php`.
- **Đầu vào** Token, product_id, product_variant_id, quantity, line id.
- **Nhánh hợp lệ và nghiệp vụ** 200 đọc/sửa/xóa, 201 thêm, subtotal theo SKU, khác chủ 404.
- **Nhánh lỗi và biên** 401 token, 422 validate của owner, B gửi quantity 0 vào dòng A vẫn 404. **Rủi ro** Truy cập chéo, race gộp/xóa, tiền/số lượng sai.
- **Liên quan** F-CARTVIEW, F-CARTADD, F-CARTEDIT, F-CARTREMOVE, F-APIORDERS. **Ca kiểm** 7 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIWISH · Wishlist riêng và toggle API

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-045, R-046 · `GET /api/wishlist`, `POST /api/wishlist/{product}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/WishlistController.php`, `app/Http/Resources/ProductResource.php`, `app/Models/Wishlist.php`.
- **Đầu vào** Token A/B, ID sản phẩm và trạng thái.
- **Nhánh hợp lệ và nghiệp vụ** List/toggle theo token, boolean wished.
- **Nhánh lỗi và biên** 401, 404 ID lạ, sản phẩm đã ẩn/xóa, toggle song song. **Rủi ro** Lộ wishlist hoặc DTO hàng đã xóa.
- **Liên quan** F-WISH, F-APIACC, F-APICATALOG. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIORDERS · Tạo và đọc đơn COD API

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-035, R-036, R-037 · `GET /api/orders`, `POST /api/orders`, `GET /api/orders/{id}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/OrderController.php`, `app/Http/Resources/OrderResource.php`, `app/Services/OrderService.php`, `app/Models/OrderItem.php`.
- **Đầu vào** Token, người nhận, phone, địa chỉ chuỗi, note, cart.
- **Nhánh hợp lệ và nghiệp vụ** 201 sau commit, GET owner, 10/trang, snapshot và giá giống web.
- **Nhánh lỗi và biên** 401, 404 khác chủ, 422 dữ liệu/giỏ rỗng/hết tồn, tranh SKU. **Rủi ro** Lộ địa chỉ/đơn, trùng đơn, xóa nhầm giỏ.
- **Liên quan** F-CHECKPLACE, F-ORDERHIST, F-ORDERDETAIL, F-APICART, F-QUEUE. **Ca kiểm** 8 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-APIREV · Đánh giá bằng token

- **Vai trò** CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-040 · `POST /api/products/{slug}/reviews`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Http/Controllers/Api/ReviewController.php`, `app/Http/Resources/ReviewResource.php`, `app/Models/Review.php`.
- **Đầu vào** Token, slug, rating, comment, order item.
- **Nhánh hợp lệ và nghiệp vụ** 201 chứa review đã lưu và PDP web cập nhật.
- **Nhánh lỗi và biên** 403 chưa mua, 422 trùng/sai dải, 401 guest, slug lạ 404, concurrent. **Rủi ro** Đánh giá trùng, điểm/cache web lệch.
- **Liên quan** F-REVIEW, F-APICATALOG, F-CACHE. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Vận hành

#### F-CLI · Sinh biến thể legacy bằng Artisan

- **Vai trò** OPS_QA. **Route** Xử lý nội bộ hoặc giao diện dùng route của chức năng liên quan.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `app/Console/Commands/GenerateProductVariants.php`, `app/Models/ProductSize.php`, `app/Models/ProductColor.php`, `app/Models/ProductVariant.php`.
- **Đầu vào** products:generate-variants, --product, --force và tham chiếu.
- **Nhánh hợp lệ và nghiệp vụ** Bổ sung tổ hợp, một sản phẩm chưa có giỏ/đơn có thể cập nhật từ legacy, giữ ID/SKU/dòng nghỉ.
- **Nhánh lỗi và biên** Size-only/color-only, thiếu legacy, ID không hợp lệ, chạy lặp/đồng thời, rollback và report. **Rủi ro** Khai tăng tồn, động tới lịch sử, chạy nhầm DB chính.
- **Liên quan** F-APVAR, F-CHECKPLACE, F-CACHE. **Ca kiểm** 4 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-INSPIRE · Tiện ích Artisan inspire

- **Vai trò** OPS_QA. **Route** Xử lý nội bộ hoặc giao diện dùng route của chức năng liên quan.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `routes/console.php`.
- **Đầu vào** php artisan inspire.
- **Nhánh hợp lệ và nghiệp vụ** In một câu và exit thành công.
- **Nhánh lỗi và biên** CLI offline, không ghi nghiệp vụ. **Rủi ro** Nhầm với tác vụ thay đổi dữ liệu.
- **Liên quan** F-CLI. **Ca kiểm** 1 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

### Hạ tầng

#### F-HEALTH · Health endpoint Laravel

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN, OPS_QA. **Route** R-078 · `GET /up`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `bootstrap/app.php`.
- **Đầu vào** Request HTTP public.
- **Nhánh hợp lệ và nghiệp vụ** Kiểm boot HTTP.
- **Nhánh lỗi và biên** HEAD, timeout, DB xác nhận riêng. **Rủi ro** Nhầm liveness với trạng thái mọi tích hợp.
- **Liên quan** F-STORAGE, F-QUEUE. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-SANCTUM · CSRF cookie và guard API

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN. **Route** R-071 · `GET /sanctum/csrf-cookie`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `config/sanctum.php`, `bootstrap/app.php`, `Laravel Sanctum`.
- **Đầu vào** Request cookie, CSRF/Bearer, Origin QA.
- **Nhánh hợp lệ và nghiệp vụ** Cookie CSRF được tạo, API riêng vẫn cần token theo wiring hiện tại.
- **Nhánh lỗi và biên** Cookie-only API, token sai, CSRF mất. **Rủi ro** Đánh đồng CSRF cookie với API login.
- **Liên quan** F-APIACC, F-WLOGOUT, F-ERRORS. **Ca kiểm** 2 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

#### F-STORAGE · Media public, local disk và URL có chữ ký

- **Vai trò** GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN, OPS_QA. **Route** R-072, R-073 · `GET /storage/{path}`, `PUT /storage/{path}`.
- **Màn hình** Qua màn hình chức năng liên quan, CLI hoặc dịch vụ. **File** `config/filesystems.php`, `app/Models/ProductImage.php`, `app/Http/Controllers/Admin/ProductController.php`, `public/storage`.
- **Đầu vào** Ảnh public và file riêng QA, URL ký/unsigned/hết hạn.
- **Nhánh hợp lệ và nghiệp vụ** Ảnh upload ở public disk. Route local có chữ ký. Legacy Cloudinary được đọc như URL ngoài.
- **Nhánh lỗi và biên** Ảnh thiếu, chữ ký hết hạn, storage lỗi, private/local/public không lẫn. **Rủi ro** Đọc/ghi file riêng sai quyền hoặc xóa ảnh thật.
- **Liên quan** F-GALLERY, F-APIMAGE, F-HEALTH. **Ca kiểm** 3 dòng trong [kế hoạch CSV](03-Ke-hoach-testcase.csv).

## Danh sách màn hình và ca UI độc lập

| Mã màn hình | Màn hình | Đường dẫn hoặc vị trí | Template | Vai trò | Ca riêng |
| --- | --- | --- | --- | --- | --- |
| S-001 | Trang chủ | / | home.blade.php | GUEST | FA-224 |
| S-002 | Tất cả sản phẩm | /san-pham | products/index.blade.php | GUEST, CUSTOMER_A | FA-225 |
| S-003 | Sale | /san-pham?sale=1 | products/index.blade.php | GUEST | FA-226 |
| S-004 | Nổi bật | /san-pham?featured=1 | products/index.blade.php | GUEST | FA-227 |
| S-005 | Kết quả tìm kiếm và trạng thái rỗng | /san-pham?search={từ_khóa} | products/index.blade.php | GUEST, CUSTOMER_A | FA-228 |
| S-006 | Landing danh mục | /danh-muc/{slug} | products/index.blade.php | GUEST | FA-229 |
| S-007 | Landing thương hiệu | /thuong-hieu/{slug} | products/index.blade.php | GUEST | FA-230 |
| S-008 | Ngăn bộ lọc mobile | /san-pham | products/index.blade.php | GUEST | FA-231 |
| S-009 | Chi tiết sản phẩm | /san-pham/{slug} | products/show.blade.php | GUEST, CUSTOMER_A | FA-232 |
| S-010 | Khu xem/gửi đánh giá | /san-pham/{slug}#reviews | products/show.blade.php | GUEST, CUSTOMER_A, CUSTOMER_B | FA-233 |
| S-011 | Header, menu mobile, tìm kiếm và footer | / | layouts/app.blade.php | GUEST, CUSTOMER_A, ADMIN | FA-234 |
| S-012 | Widget chatbot | / và các trang shop có layout | components/chatbot.blade.php | GUEST | FA-235 |
| S-013 | Đăng nhập | /dang-nhap | auth/login.blade.php | GUEST | FA-236 |
| S-014 | Đăng ký | /dang-ky | auth/register.blade.php | GUEST | FA-237 |
| S-015 | Quên mật khẩu | /quen-mat-khau | auth/forgot-password.blade.php | GUEST | FA-238 |
| S-016 | Đặt lại mật khẩu | /dat-lai-mat-khau/{token} | auth/reset-password.blade.php | GUEST | FA-239 |
| S-017 | 404 không tìm thấy | URL không tồn tại hoặc sản phẩm ẩn | Laravel exception renderer | GUEST, CUSTOMER_A | FA-240 |
| S-018 | 419 phiên/CSRF hết hạn | POST QA với session cũ | Laravel exception renderer | CUSTOMER_A | FA-241 |
| S-019 | 500 có kiểm soát | Lỗi được giả lập trong harness QA | Laravel exception renderer | OPS_QA | FA-242 |
| S-020 | Hồ sơ và chỉnh thông tin | /thong-tin | profile/index.blade.php | CUSTOMER_A, CUSTOMER_B | FA-243 |
| S-021 | Đổi mật khẩu | /thong-tin (khu mật khẩu) | profile/index.blade.php | CUSTOMER_A | FA-244 |
| S-022 | Yêu thích | /yeu-thich | wishlist/index.blade.php | CUSTOMER_A, CUSTOMER_B | FA-245 |
| S-023 | Giỏ hàng | /gio-hang | cart/index.blade.php | CUSTOMER_A, CUSTOMER_B | FA-246 |
| S-024 | Checkout COD | /dat-hang | checkout/index.blade.php | CUSTOMER_A, CUSTOMER_B | FA-247 |
| S-025 | Đặt hàng thành công | /dat-hang/thanh-cong/{id} | checkout/success.blade.php | CUSTOMER_A | FA-248 |
| S-026 | Lịch sử đơn | /don-hang | orders/index.blade.php | CUSTOMER_A, CUSTOMER_B | FA-249 |
| S-027 | Chi tiết đơn của khách | /don-hang/{id} | orders/show.blade.php | CUSTOMER_A, CUSTOMER_B | FA-250 |
| S-028 | Dashboard admin | /admin | admin/dashboard.blade.php | ADMIN | FA-251 |
| S-029 | Danh sách sản phẩm admin | /admin/san-pham | admin/products/index.blade.php | ADMIN | FA-252 |
| S-030 | Tạo sản phẩm | /admin/san-pham/tao | admin/products/create.blade.php | ADMIN | FA-253 |
| S-031 | Sửa sản phẩm | /admin/san-pham/{id}/sua | admin/products/edit.blade.php | ADMIN | FA-254 |
| S-032 | Vùng quản lý SKU | /admin/san-pham/{id}/sua (vùng SKU) | admin/products/edit.blade.php, admin/products/create.blade.php | ADMIN | FA-255 |
| S-033 | Vùng quản lý ảnh | /admin/san-pham/{id}/sua (vùng ảnh) | admin/products/edit.blade.php, admin/products/create.blade.php | ADMIN | FA-256 |
| S-034 | Danh sách danh mục | /admin/danh-muc | admin/categories/index.blade.php | ADMIN | FA-257 |
| S-035 | Tạo danh mục | /admin/danh-muc/tao | admin/categories/create.blade.php | ADMIN | FA-258 |
| S-036 | Sửa danh mục | /admin/danh-muc/{id}/sua | admin/categories/edit.blade.php | ADMIN | FA-259 |
| S-037 | Danh sách thương hiệu | /admin/thuong-hieu | admin/brands/index.blade.php | ADMIN | FA-260 |
| S-038 | Tạo thương hiệu | /admin/thuong-hieu/tao | admin/brands/create.blade.php | ADMIN | FA-261 |
| S-039 | Sửa thương hiệu | /admin/thuong-hieu/{id}/sua | admin/brands/edit.blade.php | ADMIN | FA-262 |
| S-040 | Danh sách đơn admin | /admin/don-hang | admin/orders/index.blade.php | ADMIN | FA-263 |
| S-041 | Chi tiết đơn admin | /admin/don-hang/{id} | admin/orders/show.blade.php | ADMIN | FA-264 |
| S-042 | Hộp cập nhật trạng thái | /admin/don-hang/{id} (dialog) | admin/orders/show.blade.php | ADMIN | FA-265 |
| S-043 | Danh sách người dùng | /admin/nguoi-dung | admin/users/index.blade.php | ADMIN | FA-266 |
| S-044 | Chuông và bảng thông báo | /admin | components/admin-notifications.blade.php | ADMIN | FA-267 |
| S-045 | Hộp xác nhận thao tác | Admin sản phẩm/danh mục/hãng/đơn | components/confirm-modal.blade.php | ADMIN | FA-268 |
| S-046 | Cảnh báo dữ liệu chưa lưu | Admin form tạo/sửa | components/confirm-modal.blade.php, ../js/unsaved-form.js | ADMIN | FA-269 |
| S-047 | Toast và lỗi thao tác | Shop và admin | components/toast-container.blade.php | GUEST, CUSTOMER_A, CUSTOMER_B, ADMIN | FA-270 |
| S-048 | Mẫu email reset | Mailpit QA | emails/reset-password.blade.php | GUEST, SYSTEM | FA-271 |
| S-049 | Mẫu email xác nhận đơn | Mailpit QA | emails/order-placed.blade.php | SYSTEM | FA-272 |
| S-050 | Mẫu email trạng thái đơn | Mailpit QA | emails/order-status-updated.blade.php | SYSTEM | FA-273 |

## Bảng route của phiên bản đang kiểm

GET và HEAD dùng chung route đăng ký. Các route framework có trong danh sách thực tế ở dưới. File khai báo và middleware tương ứng là cơ sở cho các ca ranh giới.

| Mã route | Nhóm | Method | Đường dẫn | Middleware runtime | Action hoặc khai báo | Chức năng |
| --- | --- | --- | --- | --- | --- | --- |
| R-001 | Web shop | GET\|HEAD | `/` | web | HomeController@index | F-HOME, F-NAV, F-HELP, F-GALLERY, F-CACHE |
| R-002 | Web admin | GET\|HEAD | `/admin` | web, Authenticate, AdminMiddleware | Admin\DashboardController@index | F-ADMINACC, F-DASH |
| R-003 | Web admin | GET\|HEAD | `/admin/danh-muc` | web, Authenticate, AdminMiddleware | Admin\CategoryController@index | F-ACAT |
| R-004 | Web admin | POST | `/admin/danh-muc` | web, Authenticate, AdminMiddleware | Admin\CategoryController@store | F-ACAT |
| R-005 | Web admin | GET\|HEAD | `/admin/danh-muc/tao` | web, Authenticate, AdminMiddleware | Admin\CategoryController@create | F-ACAT |
| R-006 | Web admin | GET\|HEAD | `/admin/danh-muc/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\CategoryController@edit | F-ACAT |
| R-007 | Web admin | POST | `/admin/danh-muc/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\CategoryController@update | F-ACAT |
| R-008 | Web admin | POST | `/admin/danh-muc/{id}/xoa` | web, Authenticate, AdminMiddleware | Admin\CategoryController@destroy | F-ACAT |
| R-009 | Web admin | GET\|HEAD | `/admin/don-hang` | web, Authenticate, AdminMiddleware | Admin\OrderController@index | F-AORDERS |
| R-010 | Web admin | GET\|HEAD | `/admin/don-hang/{id}` | web, Authenticate, AdminMiddleware | Admin\OrderController@show | F-AORDERDETAIL |
| R-011 | Web admin | POST | `/admin/don-hang/{id}/cap-nhat` | web, Authenticate, AdminMiddleware | Admin\OrderController@updateStatus | F-AORDERSTATUS, F-MAILSTATUS |
| R-012 | Web admin | GET\|HEAD | `/admin/nguoi-dung` | web, Authenticate, AdminMiddleware | Admin\UserController@index | F-AUSERS |
| R-013 | Web admin | GET\|HEAD | `/admin/san-pham` | web, Authenticate, AdminMiddleware | Admin\ProductController@index | F-APLIST |
| R-014 | Web admin | POST | `/admin/san-pham` | web, Authenticate, AdminMiddleware | Admin\ProductController@store | F-APPERSIST, F-APVAR, F-APIMAGE |
| R-015 | Web admin | GET\|HEAD | `/admin/san-pham/tao` | web, Authenticate, AdminMiddleware | Admin\ProductController@create | F-APPERSIST |
| R-016 | Web admin | GET\|HEAD | `/admin/san-pham/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\ProductController@edit | F-APPERSIST |
| R-017 | Web admin | POST | `/admin/san-pham/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\ProductController@update | F-APPERSIST, F-APVAR, F-APIMAGE |
| R-018 | Web admin | POST | `/admin/san-pham/{id}/xoa` | web, Authenticate, AdminMiddleware | Admin\ProductController@destroy | F-APDELETE |
| R-019 | Web admin | GET\|HEAD | `/admin/thuong-hieu` | web, Authenticate, AdminMiddleware | Admin\BrandController@index | F-ABRAND |
| R-020 | Web admin | POST | `/admin/thuong-hieu` | web, Authenticate, AdminMiddleware | Admin\BrandController@store | F-ABRAND |
| R-021 | Web admin | GET\|HEAD | `/admin/thuong-hieu/tao` | web, Authenticate, AdminMiddleware | Admin\BrandController@create | F-ABRAND |
| R-022 | Web admin | GET\|HEAD | `/admin/thuong-hieu/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\BrandController@edit | F-ABRAND |
| R-023 | Web admin | POST | `/admin/thuong-hieu/{id}/sua` | web, Authenticate, AdminMiddleware | Admin\BrandController@update | F-ABRAND |
| R-024 | Web admin | POST | `/admin/thuong-hieu/{id}/xoa` | web, Authenticate, AdminMiddleware | Admin\BrandController@destroy | F-ABRAND |
| R-025 | API | GET\|HEAD | `/api/brands` | api | Api\BrandController@index | F-APIREF |
| R-026 | API | GET\|HEAD | `/api/brands/{slug}` | api | Api\BrandController@show | F-APIREF |
| R-027 | API | GET\|HEAD | `/api/cart` | api, Authenticate:sanctum | Api\CartController@index | F-APICART |
| R-028 | API | POST | `/api/cart` | api, Authenticate:sanctum | Api\CartController@store | F-APICART |
| R-029 | API | PUT | `/api/cart/{id}` | api, Authenticate:sanctum | Api\CartController@update | F-APICART |
| R-030 | API | DELETE | `/api/cart/{id}` | api, Authenticate:sanctum | Api\CartController@destroy | F-APICART |
| R-031 | API | GET\|HEAD | `/api/categories` | api | Api\CategoryController@index | F-APIREF |
| R-032 | API | GET\|HEAD | `/api/categories/{slug}` | api | Api\CategoryController@show | F-APIREF |
| R-033 | API | POST | `/api/login` | api | Api\AuthController@login | F-APIACC |
| R-034 | API | POST | `/api/logout` | api, Authenticate:sanctum | Api\AuthController@logout | F-APIACC |
| R-035 | API | GET\|HEAD | `/api/orders` | api, Authenticate:sanctum | Api\OrderController@index | F-APIORDERS |
| R-036 | API | POST | `/api/orders` | api, Authenticate:sanctum | Api\OrderController@store | F-APIORDERS, F-MAILORDER |
| R-037 | API | GET\|HEAD | `/api/orders/{id}` | api, Authenticate:sanctum | Api\OrderController@show | F-APIORDERS |
| R-038 | API | GET\|HEAD | `/api/products` | api | Api\ProductController@index | F-APICATALOG |
| R-039 | API | GET\|HEAD | `/api/products/{slug}` | api | Api\ProductController@show | F-APICATALOG |
| R-040 | API | POST | `/api/products/{slug}/reviews` | api, Authenticate:sanctum | Api\ReviewController@store | F-APIREV |
| R-041 | API | GET\|HEAD | `/api/profile` | api, Authenticate:sanctum | Api\ProfileController@show | F-APIPROFILE |
| R-042 | API | PUT | `/api/profile` | api, Authenticate:sanctum | Api\ProfileController@update | F-APIPROFILE |
| R-043 | API | PUT | `/api/profile/password` | api, Authenticate:sanctum | Api\ProfileController@updatePassword | F-APIPROFILE |
| R-044 | API | POST | `/api/register` | api | Api\AuthController@register | F-APIACC |
| R-045 | API | GET\|HEAD | `/api/wishlist` | api, Authenticate:sanctum | Api\WishlistController@index | F-APIWISH |
| R-046 | API | POST | `/api/wishlist/{product}` | api, Authenticate:sanctum | Api\WishlistController@toggle | F-APIWISH |
| R-047 | Hạ tầng | GET\|POST\|HEAD | `/broadcasting/auth` | web, Authenticate | Illuminate\Broadcasting\BroadcastController@authenticate | F-ADMINRT, F-USERRT |
| R-048 | Web shop | POST | `/chatbot/message` | web, ThrottleRequests:20,1 | ChatbotController@chat | F-BOT |
| R-049 | Web shop | GET\|HEAD | `/dang-ky` | web, RedirectIfAuthenticated | AuthController@showRegisterForm | F-WREG |
| R-050 | Web shop | POST | `/dang-ky` | web, RedirectIfAuthenticated | AuthController@register | F-WREG |
| R-051 | Web shop | GET\|HEAD | `/dang-nhap` | web, RedirectIfAuthenticated | AuthController@showLoginForm | F-WLOGIN |
| R-052 | Web shop | POST | `/dang-nhap` | web, RedirectIfAuthenticated | AuthController@login | F-WLOGIN |
| R-053 | Web shop | POST | `/dang-xuat` | web, Authenticate | AuthController@logout | F-WLOGOUT |
| R-054 | Web shop | GET\|HEAD | `/danh-muc/{slug}` | web | routes/web.php:49 | F-FACET, F-SORTPAGE, F-CACHE |
| R-055 | Web shop | GET\|HEAD | `/dat-hang` | web, Authenticate | CheckoutController@index | F-CHECKVIEW |
| R-056 | Web shop | POST | `/dat-hang` | web, Authenticate | CheckoutController@placeOrder | F-CHECKPLACE, F-MAILORDER |
| R-057 | Web shop | GET\|HEAD | `/dat-hang/thanh-cong/{id}` | web, Authenticate | CheckoutController@success | F-CHECKSUCCESS |
| R-058 | Web shop | POST | `/dat-lai-mat-khau` | web, RedirectIfAuthenticated | AuthController@reset | F-WRESET |
| R-059 | Web shop | GET\|HEAD | `/dat-lai-mat-khau/{token}` | web, RedirectIfAuthenticated | AuthController@showResetForm | F-WRESET |
| R-060 | Web shop | GET\|HEAD | `/don-hang` | web, Authenticate | OrderController@index | F-ORDERHIST |
| R-061 | Web shop | GET\|HEAD | `/don-hang/{id}` | web, Authenticate | OrderController@show | F-ORDERDETAIL |
| R-062 | Web shop | GET\|HEAD | `/gio-hang` | web, Authenticate | CartController@index | F-CARTVIEW |
| R-063 | Web shop | POST | `/gio-hang/cap-nhat/{id}` | web, Authenticate | CartController@update | F-CARTEDIT |
| R-064 | Web shop | POST | `/gio-hang/them` | web, Authenticate | CartController@add | F-CARTADD |
| R-065 | Web shop | POST | `/gio-hang/xoa/{id}` | web, Authenticate | CartController@remove | F-CARTREMOVE |
| R-066 | Web shop | GET\|HEAD | `/quen-mat-khau` | web, RedirectIfAuthenticated | AuthController@showForgotForm | F-WRESETREQ |
| R-067 | Web shop | POST | `/quen-mat-khau` | web, RedirectIfAuthenticated | AuthController@sendResetLink | F-WRESETREQ, F-MAILRESET |
| R-068 | Web shop | GET\|HEAD | `/san-pham` | web | ProductController@index | F-NAV, F-CATALOG, F-FACET, F-SEARCH, F-SORTPAGE, F-CACHE |
| R-069 | Web shop | GET\|HEAD | `/san-pham/{slug}` | web | ProductController@show | F-PDP, F-GALLERY, F-SELECTSKU, F-REVIEW, F-CACHE |
| R-070 | Web shop | POST | `/san-pham/{slug}/danh-gia` | web, Authenticate | ReviewController@store | F-REVIEW |
| R-071 | Hạ tầng | GET\|HEAD | `/sanctum/csrf-cookie` | web | Laravel\Sanctum\Http\Controllers\CsrfCookieController@show | F-SANCTUM |
| R-072 | Hạ tầng | GET\|HEAD | `/storage/{path}` | — | vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:111 | F-STORAGE |
| R-073 | Hạ tầng | PUT | `/storage/{path}` | — | vendor/laravel/framework/src/Illuminate/Filesystem/FilesystemServiceProvider.php:119 | F-STORAGE |
| R-074 | Web shop | GET\|HEAD | `/thong-tin` | web, Authenticate | ProfileController@index | F-WPROFILE |
| R-075 | Web shop | POST | `/thong-tin` | web, Authenticate | ProfileController@update | F-WPROFILE |
| R-076 | Web shop | POST | `/thong-tin/doi-mat-khau` | web, Authenticate | ProfileController@updatePassword | F-WPASSWORD |
| R-077 | Web shop | GET\|HEAD | `/thuong-hieu/{slug}` | web | routes/web.php:53 | F-FACET, F-SORTPAGE, F-CACHE |
| R-078 | Hạ tầng | GET\|HEAD | `/up` | — | vendor/laravel/framework/src/Illuminate/Foundation/Configuration/ApplicationBuilder.php:224 | F-HEALTH |
| R-079 | Web shop | GET\|HEAD | `/yeu-thich` | web, Authenticate | WishlistController@index | F-WISH |
| R-080 | Web shop | POST | `/yeu-thich/toggle/{product}` | web, Authenticate | WishlistController@toggle | F-WISH |

## Điểm phải đối chiếu khi thực thi

- Đơn cancelled vẫn thỏa điều kiện đã mua theo truy vấn OrderItem. UI admin chỉ đưa các bước theo luồng và ẩn thao tác ở trạng thái cuối, còn POST nhận bốn giá trị enum. Kỳ vọng cũ về khôi phục được chuyển sang đúng thao tác POST; sai khác giữa UI và backend có ca riêng để ghi quyết định nghiệm thu.

- Gửi lại checkout phải giữ một đơn và một lần trừ tồn. Source không có response contract trả cùng order ID cho replay khi giỏ đã rỗng. Không suy kết quả từ lượt trước.

- Ba ca tích hợp cũ được giữ lại. QA đã có Reverb/Mailpit riêng nhưng chưa kiểm luồng thật. Cổng 8000 dùng cấu hình realtime khác. Gemini thật và TestSprite phụ thuộc điều kiện nêu trong tài liệu môi trường.
