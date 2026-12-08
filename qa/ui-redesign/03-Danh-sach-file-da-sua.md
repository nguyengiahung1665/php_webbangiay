# Danh sách file đã sửa

| Nhóm | File | Nội dung |
| --- | --- | --- |
| CSS | `resources/css/app.css` | Token, bố cục, responsive, drawer, form, trạng thái, storefront và hỗ trợ |
| JavaScript | `resources/js/ui.js`, `admin-notifications.js`, `form-validation.js`, `product-detail.js` | Focus, tương tác menu, nhãn validation, chống gửi lặp, trạng thái đang chọn, ảnh dự phòng |
| Layout | `resources/views/layouts/app.blade.php`, `admin/layouts/admin.blade.php` | Điều hướng, hỗ trợ, footer, điểm chuyển đến nội dung |
| Cửa hàng | `resources/views/home.blade.php`, `products/index.blade.php`, `products/show.blade.php`, `components/product-card.blade.php`, `checkout/index.blade.php` | Hero và danh mục, thẻ ảnh, bộ lọc, biến thể và form đặt hàng |
| Đơn hàng khách | `resources/views/orders/index.blade.php`, `show.blade.php`, `cancel.blade.php` | Bảng cuộn, trạng thái hiện tại, modal và lý do hủy |
| Hỗ trợ | `resources/views/support/index.blade.php`, `inbox.blade.php`, `show.blade.php`, `admin.blade.php`, `components/chatbot.blade.php` | Hai kênh hỗ trợ, hiển thị lịch sử, trạng thái đang gửi và hộp thoại AI |
| Quản trị | `resources/views/admin/dashboard.blade.php`, `journal.blade.php`, `users/index.blade.php`, `users/show.blade.php`, `components/admin-notifications.blade.php` | Dashboard, bảng có tên, vùng thông báo |
| Quản trị danh mục | `resources/views/admin/products/{index,create,edit}.blade.php`, `admin/categories/{index,create,edit}.blade.php`, `admin/brands/{index,create,edit}.blade.php` | Nhãn trường, các ô biến thể, bộ lọc, bàn phím, lỗi dưới trường |
| Quản trị đơn và ưu đãi | `resources/views/admin/orders/{index,show}.blade.php`, `admin/benefits/{promotions,loyalty}.blade.php` | Các bộ lọc và bảng cuộn được bằng bàn phím |
| Bằng chứng | `qa/ui-redesign/` | Bộ chạy Chromium, fixture MySQL QA, báo cáo, ảnh và workbook bản sao |

Các thay đổi ứng dụng nằm trong Blade, CSS và JavaScript. Có 0 migration mới. Snapshot có các file workspace nhưng Git không nhận diện lịch sử repository tại thư mục này.
