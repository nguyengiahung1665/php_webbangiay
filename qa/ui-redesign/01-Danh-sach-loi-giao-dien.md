# Rà soát giao diện SneakerShop

Đã đọc 53 Blade views và 102 route ngoài vendor. Kiểm tra thủ công hình ảnh kết hợp phép đo Playwright. Các vấn đề định lượng ở baseline nằm trong [nhật ký trước sửa](before.json).

### UI-01 · Điều hướng và bàn phím

/, mọi trang storefront · Guest / Customer · 1440, 1024, 390, 320 px · Mức Cao

- Trước sửa. Tài khoản ẩn dưới 600 px. Drawer chưa giữ Tab trong panel.
- Cách sửa. Dùng chung quản lý drawer, hiển thị icon tài khoản, tăng vùng bấm và đóng bằng Escape.
- File. `layouts/app.blade.php, ui.js, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-MENU-01, UI-MENU-02, UI-MENU-03. [Ảnh trước](before/header-menu-320x568.jpg) · [Ảnh sau](after/header-account-320x568.jpg)

### UI-02 · Form, responsive và khả năng truy cập

/admin/san-pham/{id}/sua · Admin · 1440, 390, 320 px · Mức Cao

- Trước sửa. Ô biến thể và trường ảnh thiếu nhãn. Dòng SKU dày, khó nhập.
- Cách sửa. Gắn nhãn cho ô hiện có và ô động. Chuyển dòng SKU sang lưới co giãn, giữ trường form.
- File. `admin/products/{create,edit}.blade.php, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-ADMIN-02. [Ảnh trước](before/admin-product-edit-320x568.jpg) · [Ảnh sau](after/admin-product-edit-320x568.jpg)

### UI-03 · Bảng và focus

/admin/don-hang, /don-hang, các bảng quản trị · Guest / Customer / Admin · 768, 390, 320 px · Mức Trung bình

- Trước sửa. Bảng cuộn ngang thiếu điểm focus và tên vùng.
- Cách sửa. Đặt tabindex và tên vùng. Giữ hàng và cột để đọc dữ liệu đầy đủ.
- File. `orders/index.blade.php, các Blade bảng admin`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-ORDER-01. [Ảnh trước](before/orders-320x568.jpg) · [Ảnh sau](after/orders-320x568.jpg)

### UI-04 · Trang chủ, hình ảnh và khoảng cách

/ · Guest / Customer · 1440, 390, 320 px · Mức Trung bình

- Trước sửa. Hero cao. Khu vực giới thiệu và thẻ sản phẩm lặp nhiều.
- Cách sửa. Thu gọn hero. Dùng ảnh sản phẩm từ kho lưu trữ nếu tìm được. Giảm lặp giữa các nhóm và giữ đường dẫn thật.
- File. `home.blade.php, product-card.blade.php, ui.js, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-MENU-01. [Ảnh trước](before/home-1440x900.jpg) · [Ảnh sau](after/home-1440x900.jpg)

### UI-05 · Bộ lọc và tương phản

/san-pham · Guest / Customer · 1440, 768, 320 px · Mức Trung bình

- Trước sửa. Các nhóm đã có accordion. Nút áp dụng ở cuối form dài.
- Cách sửa. Tăng phân tách giữa nhóm, hiển thị CTA rõ trong drawer, giữ URL kết hợp và dữ liệu màu hiện có.
- File. `products/index.blade.php, ui.js, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-CATALOG-01. [Ảnh trước](before/catalog-filters-320x568.jpg) · [Ảnh sau](after/catalog-filters-320x568.jpg)

### UI-06 · Ảnh và biến thể

/san-pham/{slug} · Customer · 1440, 390, 320 px · Mức Cao

- Trước sửa. Trạng thái chọn và nhãn cho công nghệ hỗ trợ thiếu. Cảnh báo chọn SKU chỉ hiện toast.
- Cách sửa. Thêm aria-pressed, thông báo tại cụm lựa chọn, giới hạn ảnh phù hợp và dùng fallback khi lỗi tải.
- File. `products/show.blade.php, product-detail.js, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-PDP-01. [Ảnh trước](before/product-390x844.jpg) · [Ảnh sau](after/product-gallery-390x844.jpg)

### UI-07 · Giỏ, checkout và validation

/gio-hang, /dat-hang · Customer · 390, 320 px · Mức Cao

- Trước sửa. Điều chỉnh số lượng nhỏ và nút đặt hàng thiếu phản hồi khi gửi.
- Cách sửa. Tăng vùng bấm, cải thiện tổng đơn và lỗi tại ô. Khóa gửi lặp trên UI khi đang xử lý.
- File. `checkout/index.blade.php, form-validation.js, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-CART-01, UI-CHECKOUT-01, UI-CHECKOUT-02. [Ảnh trước](before/checkout-validation-320x568.jpg) · [Ảnh sau](after/checkout-validation-320x568.jpg)

### UI-08 · Modal hủy đơn và trạng thái

/don-hang/{id}, /admin/don-hang/{id} · Customer · 1440, 390, 320 px · Mức Cao

- Trước sửa. Trạng thái cần dấu hiệu hiện hành và modal hủy thiếu nút đóng riêng.
- Cách sửa. Dùng tiến trình có aria-current, thêm nút đóng và nhấn mạnh thao tác hủy. Đơn cuối luồng chỉ hiện hành động đã có phép.
- File. `orders/{show,cancel}.blade.php, admin/orders/show.blade.php`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-ORDER-01. [Ảnh trước](before/order-cancel-modal-320x568.jpg) · [Ảnh sau](after/order-cancel-modal-320x568.jpg)

### UI-09 · Điều hướng, thông báo và dashboard

/admin · Admin · 1440, 1024, 390, 320 px · Mức Cao

- Trước sửa. Thanh dọc dưới 900 px còn icon và chiếm ngang.
- Cách sửa. Dùng drawer có nhãn trên mobile, thống nhất nhóm KPI và đảm bảo hộp thông báo vừa màn hình.
- File. `admin/layouts/admin.blade.php, dashboard.blade.php, admin-notifications.js`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-ADMIN-01. [Ảnh trước](before/admin-navigation-320x568.jpg) · [Ảnh sau](after/admin-navigation-320x568.jpg)

### UI-10 · Hỗ trợ và chat

/ho-tro, /ho-tro/chat, /admin/ho-tro · Guest / Customer / Admin · 1440, 390, 320 px · Mức Cao

- Trước sửa. Widget cố định nổi lên trên nút khác. Hội thoại thiếu phân biệt rõ người gửi.
- Cách sửa. Tách rõ hai lựa chọn, đưa nút AI vào khu vực hỗ trợ và footer, mở bằng dialog. Có trạng thái gửi và lỗi.
- File. `components/chatbot.blade.php, support/*.blade.php, app.css`
- Sau sửa. Đạt trên phép kiểm liên quan. Ca UI-CHAT-01, UI-CHAT-02, UI-CHAT-03. [Ảnh trước](before/assistant-320x568.jpg) · [Ảnh sau](after/assistant-320x568.jpg)

## Màn hình và trạng thái đã kiểm

| Màn hình | Route | Vai trò | Nhóm |
| --- | --- | --- | --- |
| home | `/` | Guest | Cửa hàng và thanh toán |
| catalog | `/san-pham` | Guest | Cửa hàng và thanh toán |
| catalog-sale | `/san-pham?sale=1` | Guest | Cửa hàng và thanh toán |
| catalog-category | `/danh-muc/giay-chay-bo` | Guest | Cửa hàng và thanh toán |
| catalog-brand | `/thuong-hieu/nike` | Guest | Cửa hàng và thanh toán |
| catalog-empty | `/san-pham?search=khong-co-ket-qua-ui-2026` | Guest | Cửa hàng và thanh toán |
| catalog-filters | `/san-pham` | Guest | Điều hướng, form và đơn hàng |
| product | `/san-pham/nike-air-zoom-pegasus-40` | Guest | Cửa hàng và thanh toán |
| product-gallery | `/san-pham/nike-air-zoom-pegasus-40` | Guest | Cửa hàng và thanh toán |
| header-menu | `/` | Customer | Điều hướng, form và đơn hàng |
| header-account | `/` | Customer | Điều hướng, form và đơn hàng |
| header-search | `/` | Guest | Điều hướng, form và đơn hàng |
| wishlist-guest | `/yeu-thich` | Guest | Cửa hàng và thanh toán |
| login | `/dang-nhap` | Guest | Điều hướng, form và đơn hàng |
| register | `/dang-ky` | Guest | Điều hướng, form và đơn hàng |
| login-validation | `/dang-nhap` | Guest | Điều hướng, form và đơn hàng |
| forgot | `/quen-mat-khau` | Guest | Điều hướng, form và đơn hàng |
| reset | `/dat-lai-mat-khau/ui-audit-form?email=ui-audit-customer%40example.test` | Guest | Điều hướng, form và đơn hàng |
| privacy | `/quyen-rieng-tu` | Guest | Chat và hỗ trợ |
| support | `/ho-tro` | Guest | Chat và hỗ trợ |
| support-inbox | `/ho-tro/chat` | Guest | Chat và hỗ trợ |
| assistant | `/ho-tro?mode=ai` | Guest | Chat và hỗ trợ |
| wishlist | `/yeu-thich` | Customer | Cửa hàng và thanh toán |
| cart | `/gio-hang` | Customer | Cửa hàng và thanh toán |
| cart-modal | `/gio-hang` | Customer | Điều hướng, form và đơn hàng |
| cart-empty | `/gio-hang` | Customer trống | Cửa hàng và thanh toán |
| checkout | `/dat-hang` | Customer | Cửa hàng và thanh toán |
| checkout-validation | `/dat-hang` | Customer | Điều hướng, form và đơn hàng |
| checkout-success | `/dat-hang/thanh-cong/27` | Customer | Cửa hàng và thanh toán |
| profile | `/thong-tin` | Customer | Điều hướng, form và đơn hàng |
| profile-password | `/thong-tin` | Customer | Điều hướng, form và đơn hàng |
| orders | `/don-hang` | Customer | Điều hướng, form và đơn hàng |
| orders-delivered | `/don-hang?tab=delivered` | Customer | Điều hướng, form và đơn hàng |
| orders-cancelled | `/don-hang?tab=cancelled` | Customer | Điều hướng, form và đơn hàng |
| order-pending | `/don-hang/27` | Customer | Điều hướng, form và đơn hàng |
| order-confirmed | `/don-hang/28` | Customer | Điều hướng, form và đơn hàng |
| order-processing | `/don-hang/29` | Customer | Điều hướng, form và đơn hàng |
| order-shipping | `/don-hang/30` | Customer | Điều hướng, form và đơn hàng |
| order-delivered | `/don-hang/31` | Customer | Điều hướng, form và đơn hàng |
| order-completed | `/don-hang/32` | Customer | Điều hướng, form và đơn hàng |
| order-cancelled | `/don-hang/33` | Customer | Điều hướng, form và đơn hàng |
| order-cancel-modal | `/don-hang/27` | Customer | Điều hướng, form và đơn hàng |
| loyalty | `/khach-hang-than-thiet` | Customer | Cửa hàng và thanh toán |
| chat-customer | `/ho-tro/chat/f2f82c8e-db4a-4d22-93c1-5266ffbca61a` | Customer | Chat và hỗ trợ |
| dashboard | `/admin` | Admin | Quản trị |
| admin-navigation | `/admin` | Admin | Quản trị |
| admin-notifications | `/admin` | Admin | Quản trị |
| admin-products | `/admin/san-pham` | Admin | Quản trị |
| admin-product-create | `/admin/san-pham/tao` | Admin | Quản trị |
| admin-product-variant | `/admin/san-pham/tao` | Admin | Quản trị |
| admin-product-edit | `/admin/san-pham/1/sua` | Admin | Quản trị |
| admin-categories | `/admin/danh-muc` | Admin | Quản trị |
| admin-category-create | `/admin/danh-muc/tao` | Admin | Quản trị |
| admin-category-edit | `/admin/danh-muc/1/sua` | Admin | Quản trị |
| admin-brands | `/admin/thuong-hieu` | Admin | Quản trị |
| admin-brand-create | `/admin/thuong-hieu/tao` | Admin | Quản trị |
| admin-brand-edit | `/admin/thuong-hieu/1/sua` | Admin | Quản trị |
| admin-orders | `/admin/don-hang` | Admin | Quản trị |
| admin-order-filter | `/admin/don-hang?status=cancelled` | Admin | Quản trị |
| admin-order-pending | `/admin/don-hang/27` | Admin | Quản trị |
| admin-order-cancelled | `/admin/don-hang/33` | Admin | Quản trị |
| admin-order-modal | `/admin/don-hang/27` | Admin | Điều hướng, form và đơn hàng |
| admin-users | `/admin/nguoi-dung` | Admin | Quản trị |
| admin-user | `/admin/nguoi-dung/38` | Admin | Quản trị |
| admin-promotions | `/admin/khuyen-mai` | Admin | Quản trị |
| admin-loyalty | `/admin/than-thiet` | Admin | Quản trị |
| admin-journal | `/admin/nhat-ky` | Admin | Quản trị |
| admin-journal-customer | `/admin/nhat-ky?tab=customer` | Admin | Quản trị |
| admin-support | `/admin/ho-tro` | Admin | Chat và hỗ trợ |
| chat-admin | `/admin/ho-tro/f2f82c8e-db4a-4d22-93c1-5266ffbca61a` | Admin | Chat và hỗ trợ |
| admin-promotion-edit | `/admin/khuyen-mai?edit=5` | Admin | Quản trị |
| admin-tier-edit | `/admin/than-thiet?edit=1` | Admin | Quản trị |

## Kiểm kê view

- `resources/views/admin/benefits/loyalty.blade.php`
- `resources/views/admin/benefits/promotions.blade.php`
- `resources/views/admin/benefits/value.blade.php`
- `resources/views/admin/brands/create.blade.php`
- `resources/views/admin/brands/edit.blade.php`
- `resources/views/admin/brands/index.blade.php`
- `resources/views/admin/categories/create.blade.php`
- `resources/views/admin/categories/edit.blade.php`
- `resources/views/admin/categories/index.blade.php`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/admin/journal.blade.php`
- `resources/views/admin/layouts/admin.blade.php`
- `resources/views/admin/orders/index.blade.php`
- `resources/views/admin/orders/show.blade.php`
- `resources/views/admin/products/create.blade.php`
- `resources/views/admin/products/edit.blade.php`
- `resources/views/admin/products/index.blade.php`
- `resources/views/admin/users/index.blade.php`
- `resources/views/admin/users/show.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `resources/views/cart/index.blade.php`
- `resources/views/checkout/index.blade.php`
- `resources/views/checkout/success.blade.php`
- `resources/views/components/admin-notifications.blade.php`
- `resources/views/components/chatbot.blade.php`
- `resources/views/components/confirm-modal.blade.php`
- `resources/views/components/icon.blade.php`
- `resources/views/components/product-card.blade.php`
- `resources/views/components/toast-container.blade.php`
- `resources/views/emails/order-placed.blade.php`
- `resources/views/emails/order-status-updated.blade.php`
- `resources/views/emails/reset-password.blade.php`
- `resources/views/home.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/orders/cancel.blade.php`
- `resources/views/orders/index.blade.php`
- `resources/views/orders/reorder.blade.php`
- `resources/views/orders/show.blade.php`
- `resources/views/partials/pagination.blade.php`
- `resources/views/products/index.blade.php`
- `resources/views/products/show.blade.php`
- `resources/views/profile/index.blade.php`
- `resources/views/profile/loyalty.blade.php`
- `resources/views/support/admin.blade.php`
- `resources/views/support/inbox.blade.php`
- `resources/views/support/index.blade.php`
- `resources/views/support/privacy.blade.php`
- `resources/views/support/show.blade.php`
- `resources/views/welcome.blade.php`
- `resources/views/wishlist/index.blade.php`

CSS tự viết trong `resources/css/app.css` chạy qua Tailwind CSS v4. Vite đóng gói JavaScript ứng dụng, Chart.js và Laravel Echo. Entry point cung cấp từ `vite.config.js` và manifest trong `public/build/`. Bộ lọc, giá SKU và tồn kho dùng controllers hiện có. Đơn, support, khuyến mãi, khách thân thiết, người dùng và nhật ký đều có route thật. [Route list](routes.json)
