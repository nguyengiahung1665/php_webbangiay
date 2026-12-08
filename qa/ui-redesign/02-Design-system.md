# Design system SneakerShop

SneakerShop dùng nền trắng, chữ đen than, màu nhấn đỏ hồng và các bề mặt xám nhẹ. Storefront ưu tiên sản phẩm và thao tác mua. Quản trị dùng thanh điều hướng đen, thẻ số liệu và bảng có thể cuộn khi cần.

| Token | Giá trị | Dùng cho |
| --- | --- | --- |
| `--color-primary` | `#171717` | Chữ chính, CTA, điều hướng quản trị |
| `--color-background` | `#FFFFFF` | Nền và vùng nhập |
| `--color-surface` | `#F7F7F7` | Panel, ảnh, thông tin bổ trợ |
| `--color-secondary` | `#62626A` | Nhãn phụ và nội dung trợ giúp |
| `--color-border` | `#E5E5E5` | Viền, ngăn cách danh sách |
| `--color-accent` | `#E94B69` | Logo, chi tiết nhận diện |
| `--color-accent-dark` | `#B42B48` | Nhấn trên nền sáng và nền badge Sale |
| `--focus-ring` | `#A62542` | Viền focus 2 px |
| Khoảng cách | 4, 8, 12, 16, 24, 32, 48 px | Lề, gap và khoảng cách trong thẻ |
| Radius | 8, 14, 24 px | Ô chọn nhỏ, bảng và panel lớn |
| Shadow | `--shadow-xs`, `--shadow-sm`, `--shadow-lg` | Thẻ, menu, drawer và modal |

Dùng Instrument Sans với font hệ điều hành dự phòng. H1 của trang chính dùng kích thước linh hoạt với `clamp()`. Heading form, dashboard và panel có trọng lượng chữ cao hơn nhãn phụ. Validation dùng chữ và viền, có mô tả liên kết với ô nhập ở form dùng JavaScript. Badge đơn hàng có nhãn chữ và dùng chung bảng màu vàng, xanh dương, xanh lá, đỏ giữa hai khu vực.

- Điều hướng chính gập ở 1120 px. Dưới 900 px, mở drawer cho bộ lọc và quản trị. Dưới 600 px, form chính một cột và thẻ sản phẩm dùng khoảng cách nhỏ hơn.
- Tái sử dụng `.btn`, `.form-control`, `.status-badge`, `.table-wrap`, toast, pagination và modal xác nhận hiện có.
- Drawer quản lý Tab, Escape và phục hồi focus. Hộp thoại dùng `dialog` hoặc component xác nhận hiện có. Bảng ngang nằm trong vùng cuộn có tên.
- Ảnh thẻ tỷ lệ 5:4 và dùng `object-fit: contain`. Trang đầu và chi tiết ưu tiên tải ảnh chính. Ảnh dưới màn hình tải lười khi sử dụng thực tế.
- Hỗ trợ `prefers-reduced-motion` trong CSS và biểu đồ Chart.js. Phép kiểm trong đợt này gồm DOM, bàn phím và hình ảnh Chromium.
