# Ảnh trước và sau

Mỗi dòng CSV chỉ đến ảnh của đúng route, vai trò và viewport. Ảnh trạng thái lưu phần đang thao tác, trang bình thường lưu toàn trang. Các vai trò dùng phiên trình duyệt độc lập.

| Viewport | Ảnh trước | Vấn đề trước | Ảnh sau | Đạt sau | Không đạt sau |
| --- | ---: | ---: | ---: | ---: | ---: |
| 1440×900 | 69 | 11 | 72 | 72 | 0 |
| 1280×800 | 69 | 11 | 72 | 72 | 0 |
| 1024×768 | 69 | 15 | 72 | 72 | 0 |
| 768×1024 | 69 | 15 | 72 | 72 | 0 |
| 390×844 | 69 | 30 | 72 | 72 | 0 |
| 320×568 | 69 | 30 | 72 | 72 | 0 |

- [So sánh trang chủ 1440 px trước](before/home-1440x900.jpg) và [sau](after/home-1440x900.jpg).
- [So sánh bộ lọc 320 px trước](before/catalog-filters-320x568.jpg) và [sau](after/catalog-filters-320x568.jpg).
- [So sánh SKU 390 px trước](before/admin-product-edit-390x844.jpg) và [sau](after/admin-product-edit-390x844.jpg).
- [So sánh trợ lý 320 px trước](before/assistant-320x568.jpg) và [sau](after/assistant-320x568.jpg).

Baseline dùng QA cổng 8191. Router QA cũ trả HTML cho đường dẫn ảnh trong junction, làm xuất hiện ảnh dự phòng ở một số ảnh trước. QA cổng 8195 trả đúng nội dung ảnh và có xác nhận ảnh mẫu trên cổng 8000. Sau baseline bổ sung ba trạng thái có dữ liệu QA là dropdown tài khoản, gallery của sản phẩm hiện có và chỉnh một cấp thân thiết QA. Gallery QA dùng tệp ảnh đã có của cùng sản phẩm để kiểm nút chọn thumbnail.

Admin vẫn dùng bộ lọc trạng thái sẵn có ở danh sách đơn hàng. Không thiết lập ô tìm kiếm riêng vì route hiện tại chỉ xử lý trạng thái. Một số ảnh sản phẩm dùng hình dự phòng do dữ liệu nguồn thiếu file. Axe chưa có trong môi trường, kiểm tra hỗ trợ bàn phím và nhãn thực hiện bằng Chromium.
